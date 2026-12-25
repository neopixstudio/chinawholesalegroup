<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Rules\MediaImage;
use App\Support\MediaInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * A settings form stored in the settings table, rendered by admin/SettingsForm.
 */
abstract class SettingsPageController extends Controller
{
    /** Field types whose value is stored encrypted and never sent back to the browser. */
    protected const SECRET_TYPES = ['password', 'secret'];

    /** Uploaded documents (IDs, certificates, bank papers) are private: served only through the admin download route. */
    public const DOCUMENT_DISK = 'local';

    /** The disk a stored document is on (older uploads may still be on the public disk). */
    public static function documentDisk(string $path): string
    {
        return Storage::disk(self::DOCUMENT_DISK)->exists($path) ? self::DOCUMENT_DISK : 'public';
    }

    /** @return array{url: ?string, download_url: ?string, filename: ?string, is_image: bool} */
    private static function documentInfo(string $key, ?string $path): array
    {
        $download = $path && Route::has('admin.company.file.download') ? route('admin.company.file.download', ['key' => $key]) : null;

        return [
            'url' => $download ? $download . '?inline=1' : null,
            'download_url' => $download,
            'filename' => $path ? basename($path) : null,
            'is_image' => $path ? in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif']) : false,
        ];
    }

    /** The form, as sections of [key, label, type, rules, help, select options]. */
    abstract protected function sections(): array;

    /** Current values by key, defaults filled in. */
    abstract protected function values(): array;

    abstract protected function page(): array;

    protected function saved(): void {}

    /** Extra checks on the submitted values before anything is saved; throw a ValidationException to refuse. */
    protected function check(array $validated): void {}

    /**
     * Every field of the form with its type and rules, for saving a setting outside the page (App\Mcp\SettingKeys).
     *
     * @return array<string, array{type: string, rules: array<int, mixed>}>
     */
    public function fieldRules(): array
    {
        return collect($this->sections())->flatten(1)
            ->mapWithKeys(fn ($field) => [$field[0] => ['type' => $field[2], 'rules' => $field[3]]])->all();
    }

    /** Buttons per section, as [section title => [[action, label]]]; each runs the action{Action} method. */
    protected function actions(): array
    {
        return [];
    }

    public function index()
    {
        $values = $this->values();

        return Inertia::render('admin/SettingsForm', [
            ...$this->page(),
            'sections' => collect($this->sections())->map(fn ($fields, $title) => [
                'title' => $title,
                'actions' => collect($this->actions()[$title] ?? [])->map(fn ($action) => ['key' => $action[0], 'label' => $action[1]])->all(),
                'fields' => array_map(function ($f) use ($values) {
                    $key = $f[0];
                    $val = $values[$key] ?? '';
                    $field = [
                        'key' => $key,
                        'label' => $f[1],
                        'type' => $f[2],
                        'help' => $f[4] ?? null,
                        'value' => $f[2] === 'boolean' ? $val === '1'
                            : ($f[2] === 'datetime' && $val ? str_replace(' ', 'T', substr($val, 0, 16)) : $val),
                    ];

                    if (in_array($f[2], self::SECRET_TYPES)) {
                        $field['value'] = '';
                        $field['is_set'] = filled($val);
                    }
                    if ($f[2] === 'select') {
                        $field['options'] = collect($f[5] ?? [])->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values();
                    }

                    if ($f[2] === 'file') {
                        $field = self::documentInfo($key, is_string($val) && $val !== '' ? $val : null) + $field;
                    }

                    return $field;
                }, $fields),
            ])->values(),
        ]);
    }

    public function update(Request $request)
    {
        $rules = [];
        $fileKeys = [];
        $imageKeys = [];
        $secretKeys = [];

        foreach ($this->sections() as $fields) {
            foreach ($fields as $field) {
                $key = $field[0];
                $type = $field[2];
                if ($type === 'file') {
                    $fileKeys[] = $key;
                    $rules[$key] = $request->hasFile($key)
                        ? ['file', 'max:25600', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx']
                        : ['nullable'];
                } elseif ($type === 'image') {
                    // A media library pick (or upload); the stored path echoed back unchanged is ignored.
                    $imageKeys[] = $key;
                    if (!$request->hasFile($key) && $request->input($key) === Setting::get($key)) {
                        $request->request->remove($key);
                    }
                    $rules[$key] = ['nullable', new MediaImage(4096)];
                } else {
                    $rules[$key] = $field[3];
                }
                if (in_array($type, self::SECRET_TYPES)) {
                    $secretKeys[] = $key;
                }
            }
        }
        $validated = $request->validate($rules);
        $this->check($validated);

        $updatedFiles = [];

        foreach ($fileKeys as $key) {
            // The stored path only ever changes by upload or removal, never from posted text.
            if ($request->boolean($key . '_remove') || $request->hasFile($key)) {
                if ($existing = Setting::get($key)) {
                    Storage::disk(self::documentDisk($existing))->delete($existing);
                }
            }

            if ($request->hasFile($key)) {
                $storedPath = $request->file($key)->store('company_documents', self::DOCUMENT_DISK);
                Setting::set($key, $storedPath);
                $updatedFiles[$key] = ['value' => $storedPath] + self::documentInfo($key, $storedPath);
            } elseif ($request->boolean($key . '_remove')) {
                Setting::set($key, '');
                $updatedFiles[$key] = ['value' => ''] + self::documentInfo($key, null);
            }
        }

        foreach ($imageKeys as $key) {
            $path = MediaInput::resolve($request, $key, 'settings');
            if ($path !== false) {
                Setting::set($key, $path ?? '');
            }
        }

        // A blank secret keeps the saved one; "remove" clears it.
        foreach ($secretKeys as $key) {
            if ($request->boolean($key . '_remove')) {
                Setting::set($key, '');
            } elseif (filled($validated[$key] ?? null)) {
                Setting::set($key, Crypt::encryptString((string) $validated[$key]));
            }
        }

        foreach ($validated as $key => $value) {
            if (in_array($key, $fileKeys) || in_array($key, $imageKeys) || in_array($key, $secretKeys)) {
                continue;
            }
            Setting::set($key, is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''));
        }
        $this->saved();

        return response()->json([
            'message' => $this->page()['title'] . ' saved.',
            'files' => $updatedFiles,
        ]);
    }

    public function action(string $action)
    {
        $known = collect($this->actions())->flatten(1)->pluck(0);
        $method = 'action' . Str::studly($action);
        abort_unless($known->contains($action) && method_exists($this, $method), 404);

        try {
            return response()->json(['message' => $this->{$method}()]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
