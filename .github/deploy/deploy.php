<?php

/*
 * One-shot deploy installer.
 *
 * GitHub Actions uploads this file to public/deploy.php together with
 * release.zip (in the project root), calls it once over HTTPS, and the file
 * deletes itself when it finishes. It only runs for a POST request that
 * carries the deploy token; anything else gets a plain 404.
 *
 * While the site is live: verify release.zip checksum -> extract -> compare
 * with the live files and back up the ones that change.
 * In maintenance mode: swap vendor/ and public/build/ -> move changed files
 * into place -> clear caches -> migrate.
 * Live again: delete the old files.
 *
 * If anything fails in maintenance mode, the previous code is put back before
 * the site goes live again. Database migrations are NOT undone, so migrations
 * should keep working with the previous code. If the code cannot be put back
 * completely, the site stays in maintenance mode until a deploy succeeds.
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
$swapDirs = ['vendor', 'public/build']; // replaced as a whole, never mixing old and new files
$state = [
    'maintenance' => false, // this script put the site in maintenance mode
    'broken' => false,      // an earlier deploy left the site incomplete
    'ok' => false,
    'lock' => null,
    'swapped' => [],        // [live folder, its backup or null, where to put the new one], in order
    'installed' => [],      // [live file, its backup or null], in order
];

// Marks a maintenance file as ours, as opposed to one from `php artisan down`.
const MAINTENANCE_MARK = '/* written by deploy.php */';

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

/**
 * Files in the staging folder that are new or differ from the live site, as
 * relative paths. Creates missing live folders on the way.
 *
 * @param  list<string>  $skip
 * @return list<string>
 */
function changedFiles(string $staging, string $base, array $skip): array
{
    $relative = fn (SplFileInfo $item): string => substr($item->getPathname(), strlen($staging) + 1);
    $items = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($staging, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $item): bool => ! in_array($relative($item), $skip, true),
        ),
        RecursiveIteratorIterator::SELF_FIRST,
    );
    $changed = [];

    foreach ($items as $item) {
        $path = $relative($item);
        $target = "{$base}/{$path}";

        if ($item->isDir()) {
            if (! is_dir($target) && ! @mkdir($target, 0755, true)) {
                fail("cannot create directory {$target}");
            }

            continue;
        }

        if (is_dir($target)) {
            fail("{$target} is a directory but the release has a file there");
        }

        if (! is_file($target)
            || filesize($target) !== $item->getSize()
            || hash_file('sha256', $target) !== hash_file('sha256', $item->getPathname())) {
            $changed[] = $path;
        }
    }

    return $changed;
}

/** Put the previous code back, newest change first. Returns false if anything could not be restored. */
function rollBack(array $state): bool
{
    $ok = true;

    foreach (array_reverse($state['installed']) as [$target, $backup]) {
        // copy() gives the file a fresh modification time, so compiled views and OPcache notice it.
        $restored = $backup !== null ? @copy($backup, $target) : (! file_exists($target) || @unlink($target));

        if (! $restored) {
            say("Could not restore {$target}");
            $ok = false;
        }
    }

    foreach (array_reverse($state['swapped']) as [$live, $backup, $aside]) {
        $restored = (! is_dir($live) || @rename($live, $aside)) && ($backup === null || @rename($backup, $live));

        if (! $restored) {
            say("Could not restore {$live}");
            $ok = false;
        }
    }

    return $ok;
}

function clearCodeCaches(string $base): void
{
    // Stale caches would point at the wrong code; packages.php and services.php come with the code.
    foreach (glob($base.'/bootstrap/cache/*.php') ?: [] as $file) {
        if (! in_array(basename($file), ['packages.php', 'services.php'], true)) {
            @unlink($file);
        }
    }

    clearstatcache(true);

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
}

// Always: roll back a failed install, leave maintenance mode, drop the upload and this script, release the lock.
register_shutdown_function(function () use (&$state, $maintenance, $zipPath, $base, $staging, $old): void {
    $error = error_get_last();

    if (! $state['ok'] && $error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        say("FAILED: {$error['message']} in {$error['file']}:{$error['line']}");
    }

    $restored = true;

    if (! $state['ok'] && ($state['installed'] || $state['swapped'])) {
        $restored = rollBack($state);
        clearCodeCaches($base);
        say($restored
            ? 'Previous code restored (database migrations that already ran were not undone)'
            : 'ROLLBACK INCOMPLETE: old files are kept in .deploy-old');
    }

    if ($state['maintenance'] && ! $state['ok'] && (! $restored || $state['broken'])) {
        say('Site stays in maintenance mode: fix the problem and deploy again');
    } elseif ($state['maintenance']) {
        @unlink($maintenance);
        say('Maintenance mode off');
    }

    // The workflow looks for this line; the site is live, only cleanup is left.
    if ($state['ok']) {
        say('DEPLOY OK');
    }

    if ($state['lock'] !== null && $restored) {
        removeTree($staging);
        removeTree($old);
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

$lock = fopen($base.'/.deploy.lock', 'c');

if ($lock === false || ! flock($lock, LOCK_EX | LOCK_NB)) {
    fail('another deploy is running');
}

$state['lock'] = $lock;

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

// Compare and back up now, so the site is only down for the moves and migrations.
removeTree($old);
$changed = changedFiles($staging, $base, $swapDirs);

foreach ($changed as $path) {
    if (! is_file("{$base}/{$path}")) {
        continue;
    }

    $backup = "{$old}/files/{$path}";

    if ((! is_dir(dirname($backup)) && ! @mkdir(dirname($backup), 0755, true)) || ! @copy("{$base}/{$path}", $backup)) {
        fail("cannot back up {$path}");
    }
}

if (! is_dir($old) && ! @mkdir($old, 0755, true)) {
    fail("cannot create {$old}");
}

say(count($changed).' changed files outside '.implode(' and ', $swapDirs));

// --- Install: the site shows a 503 "updating" page from here on. ---

if (is_file($maintenance) && str_contains((string) file_get_contents($maintenance), MAINTENANCE_MARK)) {
    // Left by a deploy that died or could not roll back: only a successful deploy may lift it.
    $state['maintenance'] = $state['broken'] = true;
    say('Maintenance mode was still on from a failed deploy');
} elseif (! is_file($maintenance)) {
    @mkdir(dirname($maintenance), 0775, true);
    file_put_contents($maintenance, "<?php\n".MAINTENANCE_MARK."\nhttp_response_code(503);\nheader('Retry-After: 60');\necho 'We are updating the site. Please check back in a minute.';\nexit;\n");
    $state['maintenance'] = true;
    say('Maintenance mode on');
}

$downSince = microtime(true);

foreach ($swapDirs as $dir) {
    if (! is_dir("{$staging}/{$dir}")) {
        continue;
    }

    $live = "{$base}/{$dir}";
    $backup = is_dir($live) ? $old.'/'.str_replace('/', '_', $dir) : null;

    if ($backup !== null && ! @rename($live, $backup)) {
        fail("cannot move old {$dir} aside");
    }

    $state['swapped'][] = [$live, $backup, "{$staging}/{$dir}"];

    if (! @rename("{$staging}/{$dir}", $live)) {
        fail("cannot move new {$dir} into place");
    }

    say("Replaced {$dir}/");
}

foreach ($changed as $path) {
    $target = "{$base}/{$path}";
    $backup = is_file($target) ? "{$old}/files/{$path}" : null;
    $mode = $backup !== null ? fileperms($target) & 0777 : 0644;

    // Fresh modification time, so compiled views and OPcache notice the change.
    @touch("{$staging}/{$path}");
    @chmod("{$staging}/{$path}", $mode);
    $state['installed'][] = [$target, $backup];

    if (! @rename("{$staging}/{$path}", $target)) {
        fail("cannot write {$target}");
    }
}

say('Installed '.count($changed).' files');
clearCodeCaches($base);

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

say(sprintf('Site was in maintenance mode for %.1f seconds', microtime(true) - $downSince));
$state['ok'] = true; // the shutdown function takes the site live and cleans up
