<?php

/*
 * One-shot deploy installer.
 *
 * GitHub Actions uploads this file to public/deploy.php together with
 * release.zip (in the project root), calls it once over HTTPS, and the file
 * deletes itself when it finishes. It only runs for a POST request that
 * carries the deploy token; anything else gets a plain 404.
 *
 * Steps: verify release.zip checksum -> maintenance mode -> extract ->
 * swap vendor/ and public/build/ -> copy the rest over -> clear caches ->
 * migrate -> maintenance off.
 */

declare(strict_types=1);

// Replaced at build time with sha256(DEPLOY_TOKEN); the token itself never lands on the server.
const TOKEN_SHA256 = '__DEPLOY_TOKEN_SHA256__';

$token = (string) ($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ! hash_equals(TOKEN_SHA256, hash('sha256', $token))) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
set_time_limit(0);
ignore_user_abort(true);

while (ob_get_level() > 0) {
    ob_end_flush();
}

$base = dirname(__DIR__);
$zipPath = $base.'/release.zip';
$staging = $base.'/.deploy-staging';
$old = $base.'/.deploy-old';
$maintenance = $base.'/storage/framework/maintenance.php';
$state = ['maintenance' => false, 'ok' => false, 'lock' => null];

function say(string $message): void
{
    echo $message, "\n";
    flush();
}

function fail(string $message): never
{
    say('FAILED: '.$message);
    exit(1);
}

function removeTree(string $path): void
{
    if (is_link($path) || is_file($path)) {
        @unlink($path);

        return;
    }

    if (! is_dir($path)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($items as $item) {
        $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }

    @rmdir($path);
}

function copyTree(string $from, string $to): int
{
    $count = 0;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($items as $item) {
        $target = $to.substr($item->getPathname(), strlen($from));

        if ($item->isDir()) {
            if (! is_dir($target) && ! @mkdir($target, 0755, true)) {
                fail("cannot create directory {$target}");
            }

            continue;
        }

        if (! @copy($item->getPathname(), $target)) {
            fail("cannot write {$target}");
        }

        $count++;
    }

    return $count;
}

// Always: leave maintenance mode, drop the upload and this script, release the lock.
register_shutdown_function(function () use (&$state, $maintenance, $zipPath, $base): void {
    $error = error_get_last();

    if (! $state['ok'] && $error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        say("FAILED: {$error['message']} in {$error['file']}:{$error['line']}");
    }

    if ($state['maintenance']) {
        @unlink($maintenance);
        say('Maintenance mode off');
    }

    @unlink($zipPath);
    @unlink(__FILE__);

    if (is_resource($state['lock'])) {
        flock($state['lock'], LOCK_UN);
        fclose($state['lock']);
        @unlink($base.'/.deploy.lock');
    }

    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(__FILE__, true);
    }
});

// --- Pre-flight: nothing on the live site changes until these pass. ---

$state['lock'] = fopen($base.'/.deploy.lock', 'c');

if ($state['lock'] === false || ! flock($state['lock'], LOCK_EX | LOCK_NB)) {
    fail('another deploy is running');
}

if (PHP_VERSION_ID < 80400) {
    fail('PHP 8.4 or newer is required; this server runs PHP '.PHP_VERSION);
}

if (! class_exists(ZipArchive::class)) {
    fail('the PHP zip extension (ZipArchive) is not enabled on this server');
}

if (! is_file($zipPath)) {
    fail('release.zip was not found in '.$base);
}

$expected = strtolower(trim((string) ($_SERVER['HTTP_X_RELEASE_SHA256'] ?? '')));

if (! hash_equals(hash_file('sha256', $zipPath), $expected)) {
    fail('release.zip checksum does not match (incomplete upload?)');
}

say('PHP '.PHP_VERSION.', release checksum OK');

removeTree($staging);
$zip = new ZipArchive;

if ($zip->open($zipPath) !== true || ! $zip->extractTo($staging)) {
    fail('could not extract release.zip');
}

say("Extracted {$zip->numFiles} entries");
$zip->close();

// --- Install: the site shows a 503 "updating" page from here on. ---

if (! is_file($maintenance)) {
    @mkdir(dirname($maintenance), 0775, true);
    file_put_contents($maintenance, "<?php\nhttp_response_code(503);\nheader('Retry-After: 60');\necho 'We are updating the site. Please check back in a minute.';\nexit;\n");
    $state['maintenance'] = true;
    say('Maintenance mode on');
}

// Swap whole folders that must not mix old and new files.
removeTree($old);
@mkdir($old, 0755, true);

foreach (['vendor', 'public/build'] as $dir) {
    if (! is_dir("{$staging}/{$dir}")) {
        continue;
    }

    if (is_dir("{$base}/{$dir}") && ! @rename("{$base}/{$dir}", $old.'/'.str_replace('/', '_', $dir))) {
        fail("cannot move old {$dir} aside");
    }

    @mkdir(dirname("{$base}/{$dir}"), 0755, true);

    if (! @rename("{$staging}/{$dir}", "{$base}/{$dir}")) {
        fail("cannot move new {$dir} into place");
    }

    say("Replaced {$dir}/");
}

say('Copied '.copyTree($staging, $base).' files');
removeTree($staging);
removeTree($old);

// Stale caches would point at the old code; packages.php and services.php come from the release.
foreach (glob($base.'/bootstrap/cache/*.php') ?: [] as $file) {
    if (! in_array(basename($file), ['packages.php', 'services.php'], true)) {
        @unlink($file);
    }
}

if (function_exists('opcache_reset')) {
    @opcache_reset();
}

// --- Laravel tasks, on the new code. ---

try {
    require $base.'/vendor/autoload.php';
    $app = require $base.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    $commands = [
        ['migrate', ['--force' => true]],
        ['view:clear', []],
        ['event:clear', []],
    ];

    if (! file_exists($base.'/public/storage')) {
        $commands[] = ['storage:link', []];
    }

    foreach ($commands as [$command, $arguments]) {
        $code = $kernel->call($command, $arguments);
        $output = trim($kernel->output());
        say("> php artisan {$command}".($output !== '' ? "\n{$output}" : ''));

        if ($code !== 0 && $command !== 'storage:link') {
            fail("{$command} exited with code {$code}");
        }
    }
} catch (Throwable $e) {
    fail(get_class($e).': '.$e->getMessage());
}

$state['ok'] = true;
say('DEPLOY OK');
