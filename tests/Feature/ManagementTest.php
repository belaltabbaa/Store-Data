<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Details;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $backupDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backupDirectory = storage_path('framework/testing/backups-'.Str::uuid());
        config(['backups.directory' => $this->backupDirectory]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDirectory);
        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        return $user;
    }

    private function record(User $user, array $extra = []): Details
    {
        return $user->details()->create(array_replace([
            'sender' => 'قسم المرور', 'request_type' => 'كشف اطلاع', 'category' => 'مدنية',
            'status' => 'تم التسليم', 'plate_number' => '001234', 'date' => today()->toDateString(),
        ], $extra));
    }

    private function employeePayload(array $extra = []): array
    {
        return array_replace([
            'name' => 'موظف جديد', 'username' => 'staff', 'role' => 'user', 'is_active' => 1,
            'password' => 'EmployeePassword123', 'password_confirmation' => 'EmployeePassword123',
        ], $extra);
    }

    public function test_dashboard_is_available_to_each_role_with_private_scoped_statistics(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create();
        $this->record($employee, ['sender' => 'سجل الموظف']);
        $this->record($admin, ['sender' => 'سجل خاص بغيره']);
        $archived = $this->record($admin, ['sender' => 'سجل مؤرشف']);
        $archived->delete();
        $this->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($stats) => $stats['total'] === 2)->assertSee('سجل خاص بغيره')->assertDontSee('سجل مؤرشف</td>', false);
        $this->actingAs($employee)->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($stats) => $stats['total'] === 1)->assertSee('سجل الموظف')->assertDontSee('سجل خاص بغيره');
        $this->get('/')->assertRedirect(route('details.create'));
        $this->actingAs($admin)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_daily_chart_covers_seven_days_and_does_not_drop_today(): void
    {
        $admin = $this->admin();
        $this->record($admin);
        $this->record($admin, ['date' => today()->subDays(6)->toDateString()]);
        $this->record($admin, ['date' => today()->subDays(7)->toDateString()]);
        $this->get('/dashboard')->assertOk()->assertViewHas('days', fn ($days) => $days->count() === 7 && $days->sum('count') === 2 && $days->last()['count'] === 1);
    }

    public function test_admin_login_opens_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->post('/login', ['username' => $admin->username, 'password' => 'password'])->assertRedirect(route('dashboard'));
    }

    public function test_public_account_creation_is_disabled_by_default(): void
    {
        config(['auth.allow_registration' => false]);
        $this->get('/login')->assertOk()->assertDontSee('إنشاء حساب موظف');
        $this->get('/register')->assertForbidden();
        $this->post('/register', $this->employeePayload())->assertForbidden();
        $this->postJson('/api/register', $this->employeePayload())->assertForbidden();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_employee_cannot_access_management_features(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['/employees', '/employees/create', '/activities', '/details/archive', '/backups', '/details/export-excel'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/employees', $this->employeePayload())->assertForbidden();
        $this->post('/backups')->assertForbidden();
        $this->post('/details/archive/1/restore')->assertForbidden();
    }

    public function test_admin_can_create_search_and_update_employee_without_exposing_passwords(): void
    {
        $this->admin();
        $this->get('/employees/create')->assertOk();
        $this->post('/employees', $this->employeePayload(['username' => 'STAFF']))->assertRedirect(route('employees.index'));
        $employee = User::where('username', 'staff')->firstOrFail();
        $this->assertTrue(Hash::check('EmployeePassword123', $employee->password));
        $this->get('/employees?q=staff')->assertOk()->assertSee('موظف جديد')->assertDontSee('EmployeePassword123');
        $this->get('/employees/'.$employee->id.'/edit')->assertOk()->assertDontSee('EmployeePassword123');
        $this->put('/employees/'.$employee->id, $this->employeePayload(['name' => 'اسم جديد', 'password' => null, 'password_confirmation' => null]))->assertRedirect(route('employees.index'));
        $this->assertSame('اسم جديد', $employee->fresh()->name);
        $this->assertTrue(Hash::check('EmployeePassword123', $employee->fresh()->password));
        $this->assertDatabaseHas('activities', ['action' => 'employee_created']);
        $this->assertStringNotContainsString('EmployeePassword123', Activity::all()->toJson());
    }

    public function test_employee_validation_rejects_duplicate_username_and_invalid_roles(): void
    {
        $admin = $this->admin();
        $this->post('/employees', $this->employeePayload(['username' => $admin->username, 'role' => 'superadmin']))
            ->assertSessionHasErrors(['username', 'role']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_disabling_employee_preserves_records_and_revokes_existing_tokens(): void
    {
        $this->admin();
        $employee = User::factory()->create(['username' => 'staff']);
        $detail = $this->record($employee);
        $employee->createToken('old-token');
        $this->put('/employees/'.$employee->id, $this->employeePayload(['is_active' => 0, 'password' => null, 'password_confirmation' => null]))->assertRedirect(route('employees.index'));
        $this->assertFalse($employee->fresh()->is_active);
        $this->assertDatabaseHas('details', ['id' => $detail->id, 'user_id' => $employee->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_accounts_cannot_log_in_via_web_or_api_or_reuse_authentication(): void
    {
        $employee = User::factory()->create(['is_active' => false]);
        $this->post('/login', ['username' => $employee->username, 'password' => 'password'])->assertSessionHasErrors('username');
        $this->postJson('/api/login', ['username' => $employee->username, 'password' => 'password'])->assertUnauthorized();
        $this->actingAs($employee)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        Sanctum::actingAs($employee);
        $this->getJson('/api/getmydetails')->assertForbidden();
        $this->getJson('/api/user')->assertForbidden();
    }

    public function test_admin_cannot_disable_or_demote_own_account(): void
    {
        $admin = $this->admin();
        $this->put('/employees/'.$admin->id, $this->employeePayload(['username' => $admin->username, 'role' => 'user', 'is_active' => 0]))->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_employee_password_reset_revokes_tokens_and_does_not_log_secret(): void
    {
        $this->admin();
        $employee = User::factory()->create(['username' => 'staff']);
        $employee->createToken('old-token');
        $this->put('/employees/'.$employee->id, $this->employeePayload())->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('EmployeePassword123', $employee->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertStringNotContainsString('EmployeePassword123', Activity::all()->toJson());
    }

    public function test_changes_are_logged_with_original_values_actor_and_local_time(): void
    {
        $admin = $this->admin();
        $this->travelTo(now()->setTime(14, 15));
        $detail = $this->record($admin, ['reference_number' => 'مرجع قديم']);
        $this->put('/details/'.$detail->id, [
            'sender' => $detail->sender, 'request_type' => $detail->request_type, 'status' => 'غير موجودة',
            'category' => $detail->category, 'date' => $detail->date->toDateString(), 'reference_number' => 'مرجع جديد',
        ])->assertSessionHasNoErrors();
        $log = Activity::where('action', 'updated')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('تم التسليم', $log->changes['status']['before']);
        $this->assertSame('غير موجودة', $log->changes['status']['after']);
        $this->assertSame('مرجع قديم', $log->changes['reference_number']['before']);
        $this->assertSame('14:15', $log->created_at->format('H:i'));
        $this->get('/details/'.$detail->id)->assertOk()->assertSee('سجل التغييرات')->assertSee('مرجع قديم')->assertSee('مرجع جديد');
        $this->get('/activities?action=updated&user_id='.$admin->id)->assertOk()->assertSee('تعديل العائدية');
    }

    public function test_archiving_and_restoring_keep_history_and_exclude_archived_records_from_reports(): void
    {
        $admin = $this->admin();
        $detail = $this->record($admin, ['sender' => 'سجل للاستعادة']);
        $this->delete('/details/'.$detail->id)->assertRedirect(route('details.index'));
        $this->assertSoftDeleted($detail);
        $this->get('/details')->assertDontSee('سجل للاستعادة');
        $this->get('/reports/daily')->assertDontSee('سجل للاستعادة');
        $this->get('/details/archive')->assertOk()->assertSee('سجل للاستعادة')->assertSee('استعادة');
        $this->post('/details/archive/'.$detail->id.'/restore')->assertRedirect(route('details.show', $detail));
        $this->assertFalse($detail->fresh()->trashed());
        $this->assertSame(['created', 'archived', 'restored'], Activity::where('detail_id', $detail->id)->orderBy('id')->pluck('action')->all());
        $this->post('/details/archive/'.$detail->id.'/restore')->assertNotFound();
    }

    public function test_global_search_matches_reference_and_notes_without_bypassing_employee_scope(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $this->record($employee, ['sender' => 'مرجع مطابق', 'reference_number' => 'REF-800']);
        $this->record($employee, ['sender' => 'ملاحظة مطابقة', 'notes' => 'REF-800']);
        $this->record($other, ['sender' => 'سجل خاص بموظف آخر', 'reference_number' => 'REF-800']);
        $this->actingAs($employee)->get('/details/my?q=REF-800')->assertOk()->assertSee('مرجع مطابق')->assertSee('ملاحظة مطابقة')->assertDontSee('سجل خاص بموظف آخر');
        $this->get('/details/my?q=0')->assertOk()->assertViewHas('details', fn ($records) => $records->total() === 2);
    }

    public function test_filtered_excel_exports_exact_matches_and_reference_number(): void
    {
        $admin = $this->admin();
        $this->record($admin, ['reference_number' => 'REF-800']);
        $this->record($admin, ['reference_number' => 'REF-999']);
        $file = tempnam(sys_get_temp_dir(), 'export-');
        try {
            file_put_contents($file, $this->get('/details/export-excel?q=REF-800')->assertOk()->streamedContent());
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame('REF-800', $sheet->getCell('I2')->getValue());
            $this->assertNull($sheet->getCell('I3')->getValue());
            $this->assertSame('001234', $sheet->getCell('C2')->getValue());
        } finally {
            unlink($file);
        }
    }

    public function test_daily_exports_are_available_in_all_three_formats(): void
    {
        $this->admin();
        $this->get('/reports/daily/export-excel?date=2026-12-02')->assertOk();
        $this->get('/reports/daily/export-word?date=2026-12-02')->assertOk();
        $response = $this->get('/reports/daily/export-pdf?date=2026-12-02')->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_backups_include_archived_records_and_history_but_no_sessions_or_tokens(): void
    {
        $admin = $this->admin();
        $record = $this->record($admin);
        $record->delete();
        $admin->createToken('not-in-backup');
        $this->get('/backups')->assertOk();
        $this->post('/backups')->assertRedirect(route('backups.index'));
        $service = app(BackupService::class);
        $backups = $service->listing();
        $this->assertCount(1, $backups);
        $file = $backups[0]['filename'];
        $this->get('/backups/'.$file)->assertOk()->assertDownload($file);
        $payload = json_decode(File::get($service->path($file)), true);
        $this->assertSame('aidiyat-backup', $payload['format']);
        $this->assertCount(1, $payload['tables']['details']);
        $this->assertNotNull($payload['tables']['details'][0]['deleted_at']);
        $this->assertCount(2, $payload['tables']['activities']);
        $this->assertSame(['users', 'details', 'activities'], array_keys($payload['tables']));
        $this->assertNull($payload['tables']['users'][0]['remember_token']);
        $this->assertSame($admin->password, $payload['tables']['users'][0]['password']);
        $this->get('/backups/.env')->assertNotFound();
        $this->assertDatabaseHas('activities', ['action' => 'backup_created']);
    }

    public function test_restore_refuses_overwriting_existing_accounts(): void
    {
        $admin = $this->admin();
        $service = app(BackupService::class);
        $filename = $service->create();
        $this->artisan('backup:restore', ['file' => $service->path($filename)])->assertFailed();
        $this->assertSame($admin->id, User::first()->id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_backup_can_be_restored_to_empty_database_with_same_credentials_history_and_archive(): void
    {
        $admin = $this->admin();
        $record = $this->record($admin, ['reference_number' => 'BACKUP-REF']);
        $record->delete();
        $service = app(BackupService::class);
        $filename = $service->create();
        $original = DB::getDefaultConnection();
        config(['database.connections.restore_test' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:'])]);
        try {
            DB::setDefaultConnection('restore_test');
            Artisan::call('migrate', ['--database' => 'restore_test', '--force' => true]);
            $service->restore($service->path($filename));
            $this->assertSame($admin->password, DB::table('users')->value('password'));
            $this->assertTrue(Hash::check('password', DB::table('users')->value('password')));
            $this->assertSame('BACKUP-REF', DB::table('details')->value('reference_number'));
            $this->assertNotNull(DB::table('details')->value('deleted_at'));
            $this->assertSame(2, DB::table('activities')->count());
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('restore_test');
        }
    }
}
