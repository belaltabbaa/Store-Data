<?php

use App\Models\User;
use App\Services\BackupService;
use App\Support\Username;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('account:password {username}', function () {
    $user = User::where('username', Username::normalize($this->argument('username')))->first();
    if (! $user) {
        $this->error('Account not found.');

        return 1;
    }
    $password = $this->secret('New password (at least 8 characters)');
    $confirmation = $this->secret('Confirm new password');
    $validator = Validator::make(['password' => $password, 'password_confirmation' => $confirmation], [
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    $user->forceFill(['password' => Hash::make($password), 'remember_token' => null])->save();
    $user->tokens()->delete();
    $this->info('Password updated.');

    return 0;
})->purpose('Reset a local account password using hidden input');

Artisan::command('backup:restore {file}', function () {
    try {
        app(BackupService::class)->restore($this->argument('file'));
        $this->info('Backup restored successfully. Sign in with the account from the backup.');

        return 0;
    } catch (Throwable $error) {
        $this->error($error->getMessage());

        return 1;
    }
})->purpose('Restore an Aidiyat JSON backup into an empty, migrated database');
