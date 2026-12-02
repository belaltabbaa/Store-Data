<?php

namespace Tests\Feature;

use App\Models\Details;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportVolumeTest extends TestCase
{
    use RefreshDatabase;

    private function records(int $count, int $noteLength = 80): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['user_id' => $admin->id, 'sender' => 'جهة '.$i, 'date' => '2026-12-02',
                'plate_number' => '000'.$i, 'request_type' => 'كشف اطلاع', 'category' => 'مدنية',
                'status' => $i % 2 ? 'تم التسليم' : 'غير موجودة',
                'notes' => mb_substr(str_repeat('ملاحظات عربية طويلة للاختبار ', 400), 0, $noteLength).' END-'.$i,
                'reference_number' => 'VOL-'.$i];
        }
        foreach (array_chunk($rows, 50) as $chunk) {
            Details::insert($chunk);
        }
    }

    public function test_report_paginates_but_statistics_and_export_cover_the_whole_period(): void
    {
        $this->records(65);
        $response = $this->get('/reports/monthly?month=2026-12&page=2')->assertOk();
        $response->assertViewHas('details', fn ($rows) => $rows->total() === 65 && $rows->count() === 20 && $rows->first()->reference_number === 'VOL-21');
        $response->assertViewHas('totalByType', fn ($counts) => $counts->get('كشف اطلاع') === 65);
        $response->assertViewHas('totalDelivered', 33);
        $response->assertSee('month=2026-12&amp;page=3', false);
        $this->get('/reports/monthly/export-word?month=2026-12&page=2')->assertOk()->assertStreamed();
    }

    public function test_large_pdf_does_not_exceed_the_default_html_parser_limit(): void
    {
        $this->records(1000, 800);
        $this->get('/reports/monthly/export-pdf?month=2026-12')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
