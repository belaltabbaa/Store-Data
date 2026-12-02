<?php

namespace App\Services;

use App\Support\Username;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BackupService
{
    public const FILE_PATTERN = '/^aidiyat-\d{8}-\d{6}-[a-z0-9]{8}\.json$/D';

    public function directory(): string
    {
        return config('backups.directory', storage_path('app/private/backups'));
    }

    public function create(): string
    {
        $payload = DB::transaction(fn () => [
            'format' => 'aidiyat-backup', 'version' => 1, 'created_at' => now()->toIso8601String(),
            'timezone' => config('app.timezone'),
            'tables' => collect(['users', 'details', 'activities'])->mapWithKeys(fn ($table) => [
                $table => DB::table($table)->orderBy('id')->get()->map(function ($row) use ($table) {
                    $data = (array) $row;
                    if ($table === 'users') {
                        $data['remember_token'] = null;
                    }

                    return $data;
                })->all(),
            ])->all(),
        ]);
        File::ensureDirectoryExists($this->directory());
        $filename = 'aidiyat-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.json';
        $path = $this->directory().DIRECTORY_SEPARATOR.$filename;
        File::put($path.'.tmp', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        if (! rename($path.'.tmp', $path)) {
            throw new \RuntimeException('تعذّر حفظ النسخة الاحتياطية.');
        }

        return $filename;
    }

    public function listing(): array
    {
        if (! is_dir($this->directory())) {
            return [];
        }

        return collect(File::files($this->directory()))->filter(fn ($file) => preg_match(self::FILE_PATTERN, $file->getFilename()))
            ->sortByDesc(fn ($file) => $file->getFilename())->map(fn ($file) => [
                'filename' => $file->getFilename(), 'size' => $file->getSize(), 'created_at' => $file->getMTime(),
            ])->values()->all();
    }

    public function path(string $filename): string
    {
        abort_unless(preg_match(self::FILE_PATTERN, $filename), 404);
        $path = $this->directory().DIRECTORY_SEPARATOR.$filename;
        abort_unless(is_file($path), 404);

        return $path;
    }

    public function restore(string $path): void
    {
        if (! is_file($path) || filesize($path) > 50 * 1024 * 1024) {
            throw new \RuntimeException('ملف النسخة غير موجود أو يتجاوز الحجم المسموح (50 MB).');
        }
        $payload = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        // Older backups identify accounts by email. Assign stable usernames on restore.
        if (is_array($payload['tables']['users'] ?? null)) {
            $used = [];
            foreach ($payload['tables']['users'] as $user) {
                if (is_array($user) && is_string($user['username'] ?? null)) {
                    $used[Username::normalize($user['username'])] = true;
                }
            }
            foreach ($payload['tables']['users'] as &$user) {
                if (is_array($user)) {
                    $user['username'] = isset($user['username']) && is_string($user['username'])
                        ? Username::normalize($user['username'])
                        : Username::legacy(is_string($user['email'] ?? null) ? $user['email'] : null, (int) ($user['id'] ?? 0), $used);
                }
            }
            unset($user);
        }
        $validator = Validator::make($payload, [
            'format' => ['required', 'in:aidiyat-backup'], 'version' => ['required', 'in:1'],
            'tables' => ['required', 'array:users,details,activities'],
            'tables.users' => ['required', 'array', 'min:1'],
            'tables.users.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'tables.users.*.name' => ['required', 'string', 'max:255'],
            'tables.users.*.email' => ['nullable', 'email', 'distinct'],
            'tables.users.*.username' => ['required', 'string', 'min:3', 'max:64', 'regex:'.Username::PATTERN, 'distinct'],
            'tables.users.*.password' => ['required', 'string'],
            'tables.users.*.role' => ['required', 'in:admin,user'],
            'tables.users.*.is_active' => ['required', 'boolean'],
            'tables.details' => ['present', 'array'], 'tables.activities' => ['present', 'array'],
        ]);
        if ($validator->fails()) {
            throw new \RuntimeException('صيغة النسخة الاحتياطية غير صحيحة: '.$validator->errors()->first());
        }
        if (! collect($payload['tables']['users'])->contains(fn ($user) => $user['role'] === 'admin' && $user['is_active'])) {
            throw new \RuntimeException('النسخة لا تحتوي مديراً فعّالاً.');
        }
        DB::transaction(function () use ($payload) {
            foreach (['users', 'details', 'activities'] as $table) {
                if (DB::table($table)->exists()) {
                    throw new \RuntimeException('تتم الاستعادة إلى قاعدة فارغة فقط. لم يتم تغيير أي بيانات.');
                }
            }
            foreach (['users', 'details', 'activities'] as $table) {
                $columns = array_flip(DB::getSchemaBuilder()->getColumnListing($table));
                foreach (array_chunk($payload['tables'][$table], 50) as $rows) {
                    // Ignore columns unknown to this schema, never execute backup content.
                    DB::table($table)->insert(array_map(fn ($row) => array_intersect_key($row, $columns), $rows));
                }
            }
        });
    }
}
