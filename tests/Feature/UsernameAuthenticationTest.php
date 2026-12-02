<?php

namespace Tests\Feature;

use App\Models\Details;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UsernameAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_account_and_login_only_need_username_and_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/employees', [
            'name' => 'أحمد', 'username' => ' Ahmad ', 'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123', 'role' => 'user', 'is_active' => 1,
        ])->assertRedirect(route('employees.index'));
        $employee = User::where('username', 'ahmad')->firstOrFail();
        $this->assertNull($employee->email);
        $this->assertTrue(Hash::check('StrongPassword123', $employee->password));
        $this->post('/logout');
        $this->get('/login')->assertOk()->assertSee('اسم المستخدم')->assertDontSee('type="email"', false);
        $this->post('/login', ['username' => 'AHMAD', 'password' => 'StrongPassword123'])->assertRedirect(route('details.create'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_arabic_username_works_in_browser_and_api_without_email(): void
    {
        $user = User::create(['name' => 'أحمد الموظف', 'username' => 'أحمد', 'password' => 'StrongPassword123']);
        $this->post('/login', ['username' => 'أحمد', 'password' => 'StrongPassword123'])->assertRedirect(route('details.create'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->postJson('/api/login', ['username' => 'أحمد', 'password' => 'StrongPassword123'])->assertOk()->assertJsonPath('user.username', 'أحمد')->assertJsonPath('user.email', null);
    }

    public function test_duplicate_or_invalid_usernames_are_rejected_and_current_username_can_be_kept(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin']);
        $this->actingAs($admin);
        $payload = ['name' => 'موظف', 'role' => 'user', 'is_active' => 1, 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123'];
        foreach (['ADMIN', 'name with spaces', 'name@example.com', 'ab', str_repeat('a', 65)] as $username) {
            $this->post('/employees', $payload + ['username' => $username])->assertSessionHasErrors('username');
        }
        $this->assertDatabaseCount('users', 1);
        $this->put('/employees/'.$admin->id, array_replace($payload, ['username' => 'ADMIN', 'role' => 'admin', 'password' => null, 'password_confirmation' => null]))->assertSessionHasNoErrors();
        $this->assertSame('admin', $admin->fresh()->username);
    }

    public function test_old_email_login_is_not_required_or_used_as_a_second_identifier(): void
    {
        User::factory()->create(['username' => 'admin', 'email' => 'admin@example.com']);
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->postJson('/api/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertUnprocessable()->assertJsonValidationErrors('username');
    }

    public function test_rate_limiting_uses_the_normalized_username(): void
    {
        User::factory()->create(['username' => 'employee']);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['username' => 'EMPLOYEE', 'password' => 'wrong'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => 'employee', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->get('/login')->assertSee('محاولات كثيرة');
    }

    public function test_migration_assigns_unique_legacy_usernames_without_changing_passwords_or_records(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.username_migration' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:'])]);
        try {
            DB::setDefaultConnection('username_migration');
            Artisan::call('migrate', ['--database' => 'username_migration', '--force' => true]);
            $first = User::factory()->create(['email' => 'admin@example.com']);
            $second = User::factory()->create(['email' => 'admin@another.test']);
            $detail = $first->details()->create(['sender' => 'سجل محفوظ', 'request_type' => 'كشف اطلاع', 'status' => 'تم التسليم', 'category' => 'مدنية', 'date' => today()->toDateString()]);
            $passwords = [$first->id => $first->password, $second->id => $second->password];
            $migration = require database_path('migrations/2026_12_02_000004_add_usernames_to_users.php');
            $migration->down();
            $migration->up();
            $this->assertSame('admin', $first->fresh()->username);
            $this->assertSame('admin_'.$second->id, $second->fresh()->username);
            foreach ($passwords as $id => $hash) {
                $this->assertSame($hash, User::findOrFail($id)->password);
            }
            $this->assertSame($first->id, Details::findOrFail($detail->id)->user_id);
            $this->assertSame(1, $detail->activities()->count());
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('username_migration');
        }
    }

    public function test_backups_support_username_only_accounts_and_old_email_accounts(): void
    {
        $user = User::create(['name' => 'مدير', 'username' => 'admin', 'password' => 'StrongPassword123', 'role' => 'admin']);
        $directory = storage_path('framework/testing/username-backups-'.Str::uuid());
        config(['backups.directory' => $directory]);
        $service = app(BackupService::class);
        $filename = $service->create();
        $path = $service->path($filename);
        $newPayload = json_decode(File::get($path), true);
        $original = DB::getDefaultConnection();
        try {
            foreach (['new', 'legacy'] as $format) {
                $payload = $newPayload;
                if ($format === 'legacy') {
                    unset($payload['tables']['users'][0]['username']);
                    $payload['tables']['users'][0]['email'] = 'admin@example.com';
                }
                File::put($path, json_encode($payload, JSON_THROW_ON_ERROR));
                config(['database.connections.username_restore' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:'])]);
                DB::setDefaultConnection('username_restore');
                Artisan::call('migrate', ['--database' => 'username_restore', '--force' => true]);
                $service->restore($path);
                $this->assertSame('admin', DB::table('users')->value('username'));
                $this->assertSame($user->password, DB::table('users')->value('password'));
                DB::setDefaultConnection($original);
                DB::purge('username_restore');
            }
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('username_restore');
            File::deleteDirectory($directory);
        }
    }
}
