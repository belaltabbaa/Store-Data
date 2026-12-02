<?php

namespace Tests\Feature;

use App\Models\Details;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EmployeeWorkloadTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        return $admin;
    }

    private function record(User $user, string $date, array $extra = []): Details
    {
        return $user->details()->create($extra + ['date' => $date, 'sender' => 'جهة تجريبية', 'request_type' => 'كشف اطلاع',
            'plate_number' => '000123', 'status' => 'تم التسليم', 'category' => 'مدنية']);
    }

    public function test_dashboard_shows_today_iso_week_and_month_for_each_creator_including_zero_and_disabled_accounts(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 2)->setTime(12, 0));
        $admin = $this->manager();
        $employee = User::factory()->create();
        $idle = User::factory()->create();
        $disabled = User::factory()->create(['is_active' => false]);
        foreach (['2026-12-02', '2026-12-02', '2026-12-01', '2026-11-30', '2026-12-06', '2026-12-07', '2026-12-31', '2027-01-01', '2026-11-29'] as $date) {
            $this->record($employee, $date, ['updated_by' => $admin->id]);
        }
        $this->record($employee, '2026-12-02')->delete();
        $this->record($disabled, '2026-12-02');
        $response = $this->get('/dashboard')->assertOk();
        $employees = $response->viewData('employees')->getCollection()->keyBy('id');
        $this->assertSame([2, 5, 6], [$employees[$employee->id]->today_count, $employees[$employee->id]->week_count, $employees[$employee->id]->month_count]);
        $this->assertSame(0, $employees[$idle->id]->month_count);
        $this->assertSame(1, $employees[$disabled->id]->today_count);
        $this->assertSame(0, $employees[$admin->id]->today_count);
        $this->assertSame(3, $response->viewData('stats')['today']);
        $this->assertSame(7, $response->viewData('stats')['month']);
        $response->assertSee('شغل الموظفين')->assertSee('حساب موقوف')->assertSee('لا يوجد تسجيل');
        $response->assertSee(htmlspecialchars(route('reports.weekly', ['week' => '2026-W49', 'user_id' => $employee->id]), ENT_QUOTES), false);
    }

    public function test_period_summary_filters_details_counts_and_export_links_to_the_selected_employee(): void
    {
        $this->manager();
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $this->record($employee, '2026-12-02', ['sender' => 'المعاملة الأولى']);
        $this->record($employee, '2026-12-02', ['sender' => 'المعاملة الثانية', 'status' => 'غير موجودة']);
        $this->record($employee, '2026-12-03', ['sender' => 'خارج اليوم']);
        $this->record($other, '2026-12-02', ['sender' => 'شغل موظف آخر']);
        $response = $this->get('/reports/daily?date=2026-12-02&user_id='.$employee->id)->assertOk();
        $response->assertViewHas('totalDelivered', 1)->assertViewHas('totalMissing', 1)->assertViewHas('workingEmployees', 1);
        $this->assertSame(2, $response->viewData('details')->total());
        $summary = $response->viewData('employeeWork')->first();
        $this->assertSame([$employee->id, 2, 1, 1], [$summary->id, $summary->period_count, $summary->delivered_count, $summary->missing_count]);
        $response->assertSee('المعاملة الأولى')->assertSee('المعاملة الثانية')->assertDontSee('خارج اليوم')->assertDontSee('شغل موظف آخر');
        foreach (['excel', 'word', 'pdf'] as $format) {
            $response->assertSee(htmlspecialchars(route('reports.daily.export.'.$format, ['date' => '2026-12-02', 'user_id' => $employee->id]), ENT_QUOTES), false);
        }
    }

    public function test_weekly_and_monthly_workload_use_the_entire_period_and_correct_year_boundaries(): void
    {
        $this->manager();
        $employee = User::factory()->create();
        foreach (['2025-12-28', '2025-12-29', '2026-01-04', '2026-01-05'] as $date) {
            $this->record($employee, $date);
        }
        $week = $this->get('/reports/weekly?week=2026-W01&user_id='.$employee->id)->assertOk();
        $this->assertSame(2, $week->viewData('employeeWork')->first()->period_count);
        $this->assertSame(2, $week->viewData('details')->total());
        $month = $this->get('/reports/monthly?month=2026-01&user_id='.$employee->id)->assertOk();
        $this->assertSame(2, $month->viewData('employeeWork')->first()->period_count);
        $this->assertSame(2, $month->viewData('details')->total());
    }

    public function test_empty_employee_period_is_explicit_and_summary_pagination_is_independent_of_records(): void
    {
        $this->manager();
        $employees = User::factory()->count(24)->create();
        for ($i = 0; $i < 45; $i++) {
            $this->record($employees[0], '2026-12-02');
        }
        $response = $this->get('/reports/monthly?month=2026-12&page=2&employees_page=2')->assertOk();
        $this->assertSame(45, $response->viewData('details')->total());
        $this->assertSame(20, $response->viewData('details')->count());
        $this->assertSame(25, $response->viewData('employeeWork')->total());
        $this->assertSame(10, $response->viewData('employeeWork')->count());
        $this->assertSame(2, $response->viewData('employeeWork')->currentPage());
        $response->assertViewHas('workingEmployees', 1);
        $empty = $this->get('/reports/daily?date=2026-12-02&user_id='.$employees[1]->id)->assertOk();
        $this->assertSame(0, $empty->viewData('employeeWork')->first()->period_count);
        $empty->assertViewHas('workingEmployees', 0)->assertSee('الموظف لم يسجّل عائديات خلال هذه الفترة');
    }

    public function test_employee_exports_include_all_pages_but_exclude_other_employees_and_dates(): void
    {
        $this->manager();
        $employee = User::factory()->create();
        $other = User::factory()->create();
        for ($i = 1; $i <= 25; $i++) {
            $this->record($employee, '2026-12-02', ['sender' => 'SELECTED-'.$i]);
        }
        $this->record($other, '2026-12-02', ['sender' => 'OTHER-EMPLOYEE']);
        $this->record($employee, '2026-12-03', ['sender' => 'OTHER-DATE']);
        $query = '?date=2026-12-02&user_id='.$employee->id.'&page=2';
        $xlsx = $this->get('/reports/daily/export-excel'.$query)->assertOk();
        $xlsx->assertHeader('Content-Disposition', 'attachment; filename=daily_report_2026-12-02_employee_'.$employee->id.'.xlsx');
        $file = tempnam(sys_get_temp_dir(), 'employee-report-');
        try {
            file_put_contents($file, $xlsx->streamedContent());
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame(25, $sheet->getCell('B28')->getValue());
            $this->assertSame('SELECTED-25', $sheet->getCell('B26')->getValue());
            $this->assertSame($employee->name, $sheet->getCell('E26')->getValue());
            $word = $this->get('/reports/daily/export-word'.$query)->assertOk()->streamedContent();
            file_put_contents($file, $word);
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($file));
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertStringContainsString('SELECTED-25', $xml);
            $this->assertStringNotContainsString('OTHER-EMPLOYEE', $xml);
            $this->assertStringNotContainsString('OTHER-DATE', $xml);
        } finally {
            unlink($file);
        }
        $pdf = $this->get('/reports/daily/export-pdf'.$query)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $pdf->assertHeader('Content-Disposition', 'attachment; filename="daily_report_2026-12-02_employee_'.$employee->id.'.pdf"');
    }

    public function test_invalid_employee_filters_are_rejected_for_pages_and_every_export_format(): void
    {
        $this->manager();
        foreach (['', '/export-excel', '/export-word', '/export-pdf'] as $path) {
            $this->getJson('/reports/monthly'.$path.'?month=2026-12&user_id=999999')->assertUnprocessable()->assertJsonValidationErrors('user_id');
            $this->getJson('/reports/monthly'.$path.'?month=2026-12&user_id=bad')->assertUnprocessable()->assertJsonValidationErrors('user_id');
        }
    }

    public function test_staff_cannot_open_team_reports_or_export_another_employees_work(): void
    {
        $staff = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($staff);
        $dashboard = $this->get('/dashboard')->assertOk()->assertDontSee('id="employee-work-title"', false);
        $this->assertCount(0, $dashboard->viewData('employees'));
        foreach (['daily', 'weekly', 'monthly'] as $period) {
            foreach (['', '/export-excel', '/export-word', '/export-pdf'] as $path) {
                $this->get('/reports/'.$period.$path.'?user_id='.$other->id)->assertForbidden();
            }
        }
    }
}
