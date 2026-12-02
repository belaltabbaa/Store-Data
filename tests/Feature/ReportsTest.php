<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        return $admin;
    }

    private function record(User $user, string $date, string $sender): void
    {
        $user->details()->create(['date' => $date, 'sender' => $sender, 'request_type' => 'كشف اطلاع', 'category' => 'مدنية', 'status' => 'تم التسليم', 'plate_number' => '001234', 'notes' => 'نص عربي & <اختبار>']);
    }

    public function test_daily_report_is_available_and_selects_only_the_chosen_day(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2026-12-02', 'سجل اليوم');
        $this->record($admin, '2026-12-01', 'سجل الأمس');
        $this->get('/reports/daily?date=2026-12-02')->assertOk()->assertSee('سجل اليوم')->assertDontSee('سجل الأمس');
    }

    public function test_weekly_report_includes_first_and_last_day_and_excludes_neighbours(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2025-12-29', 'أول الأسبوع');
        $this->record($admin, '2026-01-04', 'آخر الأسبوع');
        $this->record($admin, '2025-12-28', 'قبل الأسبوع');
        $this->record($admin, '2026-01-05', 'بعد الأسبوع');
        $this->get('/reports/weekly?week=2026-W01')->assertOk()->assertSee('أول الأسبوع')->assertSee('آخر الأسبوع')->assertDontSee('قبل الأسبوع')->assertDontSee('بعد الأسبوع')->assertSee('week=2026-W01');
    }

    public function test_monthly_report_includes_entire_selected_month(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2024-02-01', 'أول الشهر');
        $this->record($admin, '2024-02-29', 'آخر الشهر');
        $this->record($admin, '2024-03-01', 'شهر آخر');
        $this->get('/reports/monthly?month=2024-02')->assertOk()->assertSee('أول الشهر')->assertSee('آخر الشهر')->assertDontSee('شهر آخر')->assertSee('month=2024-02');
    }

    public function test_invalid_report_periods_do_not_crash(): void
    {
        $this->admin();
        $this->getJson('/reports/weekly?week=invalid')->assertUnprocessable();
        $this->getJson('/reports/weekly?week=2025-W53')->assertUnprocessable();
        $this->getJson('/reports/monthly?month=2026-13')->assertUnprocessable();
        $this->getJson('/reports/daily?date=bad')->assertUnprocessable();
        $this->getJson('/reports/weekly/export-excel?week_start=2026-12-04&week_end=2026-12-01')->assertUnprocessable();
    }

    public function test_excel_exports_empty_period_with_headers(): void
    {
        $this->admin();
        $response = $this->get('/reports/weekly/export-excel?week=2026-W01')->assertOk();
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_excel_uses_selected_month_preserves_leading_zeros_and_escapes_formulas(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2024-02-01', '=1+1');
        $this->record($admin, '2024-03-01', 'يجب استبعاده');
        $content = $this->get('/reports/monthly/export-excel?month=2024-02')->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'report-');
        try {
            file_put_contents($file, $content);
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame('2024-02-01', $sheet->getCell('A2')->getValue());
            $this->assertSame('001234', $sheet->getCell('C2')->getValue());
            $this->assertSame('=1+1', $sheet->getCell('B2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
            $this->assertNull($sheet->getCell('A3')->getValue());
        } finally {
            unlink($file);
        }
    }

    public function test_weekly_excel_includes_monday_on_historical_selected_week(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2025-12-29', 'سجل قديم');
        $content = $this->get('/reports/weekly/export-excel?week=2026-W01')->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'report-');
        try {
            file_put_contents($file, $content);
            $this->assertSame('2025-12-29', IOFactory::load($file)->getActiveSheet()->getCell('A2')->getValue());
        } finally {
            unlink($file);
        }
    }

    public function test_word_export_is_a_valid_document_with_escaped_arabic_content(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2026-12-02', 'جهة & أخرى');
        $content = $this->get('/reports/monthly/export-word?month=2026-12')->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'report-');
        try {
            file_put_contents($file, $content);
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($file));
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertStringContainsString('001234', $xml);
            $this->assertStringContainsString('جهة &amp; أخرى', $xml);
            $this->assertNotFalse(simplexml_load_string($xml));
        } finally {
            unlink($file);
        }
    }

    public function test_pdf_export_renders_with_and_without_records(): void
    {
        $admin = $this->admin();
        $this->record($admin, '2026-12-02', 'بيانات عربية');
        foreach (['2026-12', '2020-01'] as $month) {
            $response = $this->get('/reports/monthly/export-pdf?month='.$month)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_admin_seeder_is_idempotent_and_does_not_reset_password(): void
    {
        $this->seed(UserSeeder::class);
        $password = User::where('username', 'admin')->firstOrFail()->password;
        $this->seed(UserSeeder::class);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($password, User::first()->password);
    }
}
