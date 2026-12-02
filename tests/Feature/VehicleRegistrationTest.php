<?php

namespace Tests\Feature;

use App\Models\Details;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehicleRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'sender' => 'قسم المرور', 'request_type' => 'كشف اطلاع', 'status' => 'تم التسليم',
            'category' => 'مدنية', 'plate_number' => '001234', 'notes' => 'ملاحظة تجريبية',
        ], $overrides);
    }

    private function record(User $user, array $overrides = []): Details
    {
        return $user->details()->create($this->payload($overrides) + ['date' => '2026-12-02']);
    }

    public function test_guest_cannot_read_or_create_records(): void
    {
        $this->get('/details/my')->assertRedirect('/login');
        $this->post('/details', $this->payload())->assertRedirect('/login');
        $this->getJson('/api/details')->assertUnauthorized();
        $this->postJson('/api/details', $this->payload())->assertUnauthorized();
        $this->assertDatabaseCount('details', 0);
    }

    public function test_api_route_names_do_not_override_browser_links(): void
    {
        $this->assertSame(url('/details'), route('details.index'));
        $this->assertSame(url('/details'), route('details.store'));
        $this->assertSame(url('/details/1'), route('details.show', 1));
        $this->assertSame(url('/details/1'), route('details.update', 1));
        $this->assertSame(url('/api/details'), route('api.details.index'));
        $this->assertSame(url('/api/details'), route('api.details.store'));
    }

    public function test_web_registration_stores_current_employee_and_server_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 2));
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($employee)->post('/details', $this->payload([
            'user_id' => $other->id, 'date' => '2000-01-01', 'updated_by' => $other->id,
        ]))->assertRedirect(route('details.create'));
        $this->assertDatabaseHas('details', ['user_id' => $employee->id, 'plate_number' => '001234', 'updated_by' => null]);
        $this->assertSame('2026-12-02', Details::firstOrFail()->date->toDateString());
    }

    public function test_invalid_record_is_not_saved(): void
    {
        $employee = User::factory()->create();
        $this->actingAs($employee)->from('/details/create')->post('/details', $this->payload([
            'sender' => '', 'category' => 'invalid', 'plate_number' => str_repeat('1', 51),
        ]))->assertSessionHasErrors(['sender', 'category', 'plate_number']);
        $this->assertDatabaseCount('details', 0);
    }

    public function test_employee_history_filters_dates_inclusively_and_never_exposes_other_employees(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $this->record($employee, ['sender' => 'داخل الفترة', 'date' => '2026-12-01']);
        $this->record($employee, ['sender' => 'نهاية الفترة', 'date' => '2026-12-02']);
        $this->record($employee, ['sender' => 'خارج الفترة', 'date' => '2026-11-30']);
        $this->record($other, ['sender' => 'بيانات موظف آخر']);
        $this->actingAs($employee)->get('/details/my?from_date=2026-12-01&to_date=2026-12-02&user_id='.$other->id)
            ->assertOk()->assertSee('داخل الفترة')->assertSee('نهاية الفترة')->assertDontSee('خارج الفترة')->assertDontSee('بيانات موظف آخر');
    }

    public function test_employee_cannot_access_admin_pages_or_mutate_records(): void
    {
        $employee = User::factory()->create();
        $detail = $this->record($employee);
        $this->actingAs($employee);
        foreach (['/details', '/details/'.$detail->id, '/details/'.$detail->id.'/edit', '/reports/daily', '/reports/weekly', '/reports/monthly'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put('/details/'.$detail->id, $this->payload(['date' => '2026-12-02']))->assertForbidden();
        $this->delete('/details/'.$detail->id)->assertForbidden();
        $this->assertDatabaseCount('details', 1);
    }

    public function test_admin_edit_keeps_creator_and_tracks_editor_and_date(): void
    {
        $employee = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $detail = $this->record($employee);
        $this->actingAs($admin)->put('/details/'.$detail->id, $this->payload([
            'date' => '2026-11-30', 'sender' => 'جهة معدّلة', 'user_id' => $admin->id,
        ]))->assertRedirect(route('details.index'));
        $this->assertDatabaseHas('details', ['id' => $detail->id, 'user_id' => $employee->id, 'updated_by' => $admin->id]);
        $this->assertSame('2026-11-30', $detail->fresh()->date->toDateString());
        $this->get('/details/'.$detail->id)->assertOk()->assertSee($employee->name)->assertSee($admin->name);
    }

    public function test_failed_edit_preserves_input_and_shows_arabic_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $detail = $this->record($admin);
        $this->actingAs($admin)->from('/details/'.$detail->id.'/edit')
            ->put('/details/'.$detail->id, $this->payload(['sender' => 'بيانات غير محفوظة', 'date' => 'invalid']))
            ->assertSessionHasErrors('date');
        $this->get('/details/'.$detail->id.'/edit')->assertOk()->assertSee('بيانات غير محفوظة')->assertSee('يرجى تصحيح البيانات');
        $this->assertDatabaseHas('details', ['id' => $detail->id, 'sender' => 'قسم المرور']);
    }

    public function test_admin_search_and_pagination_keep_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($i = 0; $i < 21; $i++) {
            $this->record($admin, ['plate_number' => '001234']);
        }
        $this->record($admin, ['plate_number' => '999999']);
        $response = $this->actingAs($admin)->get('/details?plate_number=0012');
        $response->assertOk()->assertViewHas('filteredCount', 21)->assertSee('plate_number=0012')->assertDontSee('999999');
        $this->get('/details?plate_number=0012&page=2')->assertOk()->assertViewHas('details', fn ($records) => $records->count() === 1);
    }

    public function test_bad_filters_return_validation_errors_instead_of_server_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->getJson('/details?from_date=bad')->assertUnprocessable()->assertJsonValidationErrors('from_date');
        $this->getJson('/details/my?from_date=2026-12-02&to_date=2026-12-01')->assertUnprocessable()->assertJsonValidationErrors('to_date');
    }

    public function test_admin_can_archive_record_and_missing_record_returns_404(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $detail = $this->record($admin);
        $this->actingAs($admin)->delete('/details/'.$detail->id)->assertRedirect(route('details.index'));
        $this->assertSoftDeleted('details', ['id' => $detail->id]);
        $this->get('/details/'.$detail->id)->assertNotFound();
    }

    public function test_user_content_is_escaped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $detail = $this->record($admin, ['sender' => '<script>alert(1)</script>']);
        $this->actingAs($admin)->get('/details/'.$detail->id)->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_api_cannot_grant_admin_role_during_registration(): void
    {
        config(['auth.allow_registration' => true]);
        $this->postJson('/api/register', ['name' => 'موظف جديد', 'username' => 'employee', 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123', 'role' => 'admin'])
            ->assertCreated()->assertJsonPath('User.role', 'user')->assertJsonMissingPath('User.password');
    }

    public function test_api_login_and_logout_revoke_token(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/login', ['username' => $user->username, 'password' => 'wrong'])->assertUnauthorized();
        $token = $this->postJson('/api/login', ['username' => $user->username, 'password' => 'password'])->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_malformed_api_password_returns_validation_error(): void
    {
        $this->postJson('/api/login', ['username' => 'admin', 'password' => ['invalid']])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_email_verification_page_does_not_require_a_vite_build(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get('/verify-email')
            ->assertOk()->assertSee('تأكيد البريد الإلكتروني');
    }

    public function test_local_password_recovery_command_updates_account_and_revokes_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('test-token');
        $this->artisan('account:password', ['username' => $user->username])
            ->expectsQuestion('New password (at least 8 characters)', 'NewPassword123')
            ->expectsQuestion('Confirm new password', 'NewPassword123')
            ->assertSuccessful();
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_employee_can_create_but_cannot_use_admin_actions(): void
    {
        $employee = User::factory()->create();
        Sanctum::actingAs($employee);
        $id = $this->postJson('/api/details', $this->payload(['user_id' => 999]))->assertCreated()->assertJsonPath('data.user_id', $employee->id)->json('data.id');
        $this->getJson('/api/details')->assertForbidden();
        $this->getJson('/api/details/'.$id)->assertForbidden();
        $this->putJson('/api/details/'.$id, $this->payload())->assertForbidden();
        $this->deleteJson('/api/details/'.$id)->assertForbidden();
    }

    public function test_api_my_records_filter_dates_plate_and_paginate_without_other_users(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        for ($i = 0; $i < 21; $i++) {
            $this->record($employee);
        }
        $this->record($employee, ['date' => '2026-12-03']);
        $this->record($other);
        Sanctum::actingAs($employee);
        $this->getJson('/api/getmydetails?from_date=2026-12-02&to_date=2026-12-02&plate_number=001&user_id='.$other->id)
            ->assertOk()->assertJsonPath('pagination.total', 21)->assertJsonCount(20, 'data');
        $this->getJson('/api/getmydetails?from_date=2026-12-02&to_date=2026-12-02&page=2')->assertJsonCount(1, 'data');
    }

    public function test_api_admin_update_preserves_original_employee_and_original_date_when_omitted(): void
    {
        $employee = User::factory()->create();
        $detail = $this->record($employee, ['date' => '2026-11-01']);
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);
        $this->putJson('/api/details/'.$detail->id, $this->payload())->assertOk();
        $detail->refresh();
        $this->assertSame($employee->id, $detail->user_id);
        $this->assertSame('2026-11-01', $detail->date->toDateString());
        $this->assertSame($admin->id, $detail->updated_by);
        $this->getJson('/api/details/999999')->assertNotFound();
    }

    public function test_web_authentication_registration_password_and_logout_work(): void
    {
        config(['auth.allow_registration' => true]);
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/test-token')->assertOk();
        $this->post('/register', ['name' => 'موظف التسجيل', 'username' => 'newemployee', 'password' => 'StrongPassword123', 'password_confirmation' => 'StrongPassword123', 'role' => 'admin'])->assertRedirect(route('details.create', absolute: false));
        $this->assertSame('user', auth()->user()->role);
        $this->get('/account/password')->assertOk();
        $this->from('/account/password')->put('/password', ['current_password' => 'StrongPassword123', 'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('ChangedPassword123', auth()->user()->fresh()->password));
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['username' => 'newemployee', 'password' => 'ChangedPassword123'])->assertRedirect(route('details.create'));
    }

    public function test_authenticated_pages_send_no_store_headers(): void
    {
        $this->actingAs(User::factory()->create())->get('/details/create')->assertOk()->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
    }
}
