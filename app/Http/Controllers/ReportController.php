<?php

namespace App\Http\Controllers;

use App\Http\Requests\DetailFilterRequest;
use App\Models\Details;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

class ReportController extends Controller
{
    private const HEADERS = ['التاريخ', 'الجهة المرسلة', 'رقم اللوحة', 'نوع العائدية', 'الموظف', 'الحالة', 'التصنيف', 'ملاحظات', 'الرقم المرجعي'];

    public function daily(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $period = $request->input('date') ?: now()->toDateString();

        return $this->report('daily', $period, Carbon::parse($period), Carbon::parse($period));
    }

    public function weekly(Request $request)
    {
        [$start, $end] = $this->getWeekRange($request);

        return $this->report('weekly', $start->format('o-\WW'), $start, $end);
    }

    public function monthly(Request $request)
    {
        [$start, $end] = $this->getMonthRange($request);

        return $this->report('monthly', $start->format('Y-m'), $start, $end);
    }

    private function report(string $type, string $period, Carbon $start, Carbon $end)
    {
        $details = $this->reportQuery($start, $end)->get();
        $totalByType = $details->countBy('request_type');

        return view('reports.index', compact('type', 'period', 'start', 'end', 'details', 'totalByType'));
    }

    public function exportExcel(Request $request, string $type = 'weekly')
    {
        [$start, $end] = $this->range($request, $type);
        $rows = $this->getReportRows($start, $end);

        return $this->excelResponse($rows, "{$type}_report_{$start->toDateString()}.xlsx");
    }

    public function exportFiltered(DetailFilterRequest $request)
    {
        $rows = Details::with('user')->filter($request->validated())->orderBy('date')->orderBy('id')->get()->map(fn ($detail) => $this->reportRow($detail))->all();

        return $this->excelResponse($rows, 'vehicle_records_'.now()->format('Y-m-d').'.xlsx');
    }

    private function excelResponse(array $rows, string $filename)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType('solid')->getStartColor()->setRGB('02514D');

        foreach ($rows as $index => $row) {
            foreach (array_values($row) as $column => $value) {
                // Preserve plate numbers and treat user content as text, never formulas.
                $sheet->setCellValueExplicit([$column + 1, $index + 2], (string) ($value ?? ''), DataType::TYPE_STRING);
            }
        }

        $totalRow = count($rows) + 3;
        $sheet->setCellValue("A{$totalRow}", 'إجمالي العائديات');
        $sheet->setCellValue("B{$totalRow}", count($rows));
        $sheet->getStyle("A1:I{$totalRow}")->getAlignment()->setHorizontal('right')->setWrapText(true);
        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setWidth($column === 'H' ? 45 : 24);
        }
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:I'.max(1, count($rows) + 1));

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportWord(Request $request, string $type = 'weekly')
    {
        [$start, $end] = $this->range($request, $type);
        $rows = $this->getReportRows($start, $end);
        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $section = $word->addSection(['orientation' => 'landscape', 'marginLeft' => 600, 'marginRight' => 600]);
        $paragraph = ['alignment' => 'right', 'bidi' => true];
        $section->addText('تقرير العائديات: '.$start->toDateString().' — '.$end->toDateString(), ['bold' => true, 'size' => 16], $paragraph);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'CCCCCC', 'bidiVisual' => true]);
        $table->addRow();
        foreach (self::HEADERS as $header) {
            $table->addCell(1800, ['bgColor' => '02514D'])->addText($header, ['bold' => true, 'color' => 'FFFFFF'], $paragraph);
        }
        foreach ($rows as $row) {
            $table->addRow();
            foreach ($row as $value) {
                $table->addCell(1800)->addText((string) ($value ?? '—'), ['rtl' => true], $paragraph);
            }
        }
        $section->addText('إجمالي العائديات: '.count($rows), ['bold' => true], $paragraph);

        return response()->streamDownload(
            fn () => IOFactory::createWriter($word, 'Word2007')->save('php://output'),
            "{$type}_report_{$start->toDateString()}.docx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        );
    }

    public function exportPdf(Request $request, string $type = 'weekly')
    {
        [$start, $end] = $this->range($request, $type);
        $rows = $this->getReportRows($start, $end);
        $totalByType = collect($rows)->groupBy('نوع العائدية')
            ->map(fn ($items, $name) => ['type' => $name, 'count' => $items->count()])->values();
        $type_label = ['daily' => 'يومي', 'weekly' => 'أسبوعي', 'monthly' => 'شهري'][$type];
        $headers = self::HEADERS;
        $html = view('reports.pdf', compact('rows', 'type', 'type_label', 'start', 'end', 'totalByType', 'headers'))->render();
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $pdf = new Mpdf(['format' => 'A4-L', 'default_font' => 'dejavusans', 'tempDir' => $tempDir, 'autoScriptToLang' => true, 'autoLangToFont' => true]);
        $pdf->SetDirectionality('rtl');
        $pdf->WriteHTML($html);

        return response($pdf->Output('', 'S'))->withHeaders([
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$type.'_report_'.$start->toDateString().'.pdf"',
        ]);
    }

    private function reportQuery(Carbon $start, Carbon $end)
    {
        return Details::with('user')->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())->orderBy('date')->orderBy('id');
    }

    private function getReportRows(Carbon $start, Carbon $end): array
    {
        return $this->reportQuery($start, $end)->get()->map(fn ($detail) => $this->reportRow($detail))->all();
    }

    private function reportRow(Details $detail): array
    {
        return array_combine(self::HEADERS, [
            $detail->date->toDateString(), $detail->sender, $detail->plate_number ?? '',
            $detail->request_type, $detail->user?->name ?? 'غير محدد', $detail->status,
            $detail->category, $detail->notes ?? '', $detail->reference_number ?? '',
        ]);
    }

    private function range(Request $request, string $type): array
    {
        if ($type === 'daily') {
            $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
            $date = Carbon::parse($request->input('date') ?: today()->toDateString());

            return [$date, $date->copy()];
        }

        return $type === 'monthly' ? $this->getMonthRange($request) : $this->getWeekRange($request);
    }

    private function getWeekRange(Request $request): array
    {
        $request->validate([
            'week' => ['nullable', 'regex:/^\d{4}-W(0[1-9]|[1-4]\d|5[0-3])$/'],
            'week_start' => ['nullable', 'required_with:week_end', 'date_format:Y-m-d'],
            'week_end' => ['nullable', 'required_with:week_start', 'date_format:Y-m-d', 'after_or_equal:week_start'],
        ]);

        if ($request->filled('week_start')) {
            return [Carbon::parse($request->week_start), Carbon::parse($request->week_end)];
        }
        $week = $request->input('week') ?: now()->format('o-\WW');
        [$year, $number] = explode('-W', $week);
        $start = Carbon::now()->setISODate((int) $year, (int) $number, 1)->startOfDay();
        if ($start->format('o-\WW') !== $week) {
            throw ValidationException::withMessages(['week' => 'الأسبوع المحدد غير صالح.']);
        }

        return [$start, $start->copy()->addDays(6)];
    }

    private function getMonthRange(Request $request): array
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $request->input('month') ?: now()->format('Y-m');
        $start = Carbon::parse($month.'-01')->startOfDay();

        return [$start, $start->copy()->endOfMonth()];
    }
}
