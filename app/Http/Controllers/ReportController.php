<?php

namespace App\Http\Controllers;

use App\Http\Requests\DetailFilterRequest;
use App\Models\Details;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Mpdf\HTMLParserMode;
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

        return $this->report($request, 'daily', $period, Carbon::parse($period), Carbon::parse($period));
    }

    public function weekly(Request $request)
    {
        [$start, $end] = $this->getWeekRange($request);

        return $this->report($request, 'weekly', $start->format('o-\WW'), $start, $end);
    }

    public function monthly(Request $request)
    {
        [$start, $end] = $this->getMonthRange($request);

        return $this->report($request, 'monthly', $start->format('Y-m'), $start, $end);
    }

    private function report(Request $request, string $type, string $period, Carbon $start, Carbon $end)
    {
        $employeeId = $this->employeeId($request);
        $selectedEmployee = $employeeId ? User::findOrFail($employeeId) : null;
        $users = User::orderBy('name')->orderBy('id')->get(['id', 'name', 'username', 'is_active']);
        $query = $this->reportQuery($start, $end, $employeeId);
        $details = (clone $query)->paginate(20)->withQueryString();
        $totalByType = (clone $query)->reorder()->selectRaw('request_type, COUNT(*) AS total')->groupBy('request_type')->pluck('total', 'request_type');
        $totalDelivered = (clone $query)->where('status', 'تم التسليم')->count();
        $totalMissing = (clone $query)->where('status', 'غير موجودة')->count();
        $workingEmployees = (clone $query)->distinct()->count('user_id');
        $employeeWork = User::when($employeeId, fn ($q) => $q->whereKey($employeeId))->withCount([
            'details as period_count' => fn ($q) => $q->whereDate('date', '>=', $start)->whereDate('date', '<=', $end),
            'details as delivered_count' => fn ($q) => $q->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->where('status', 'تم التسليم'),
            'details as missing_count' => fn ($q) => $q->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->where('status', 'غير موجودة'),
        ])->orderByDesc('period_count')->orderBy('name')->orderBy('id')->paginate(10, ['*'], 'employees_page')->withQueryString();
        $periodQuery = [$type === 'daily' ? 'date' : ($type === 'weekly' ? 'week' : 'month') => $period];
        if ($type === 'weekly' && $request->filled('week_start')) {
            $periodQuery = ['week_start' => $start->toDateString(), 'week_end' => $end->toDateString()];
        }

        return view('reports.index', compact('type', 'period', 'start', 'end', 'details', 'totalByType', 'totalDelivered', 'totalMissing', 'users', 'selectedEmployee', 'employeeWork', 'workingEmployees', 'periodQuery'));
    }

    public function exportExcel(Request $request, string $type = 'weekly')
    {
        [$start, $end] = $this->range($request, $type);
        $employeeId = $this->employeeId($request);
        $rows = $this->getReportRows($start, $end, $employeeId);
        $suffix = $employeeId ? '_employee_'.$employeeId : '';

        return $this->excelResponse($rows, "{$type}_report_{$start->toDateString()}{$suffix}.xlsx");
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
        $employeeId = $this->employeeId($request);
        $selectedEmployee = $employeeId ? User::findOrFail($employeeId) : null;
        $rows = $this->getReportRows($start, $end, $employeeId);
        $suffix = $employeeId ? '_employee_'.$employeeId : '';
        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(9);
        $section = $word->addSection(['orientation' => 'landscape', 'pageSizeW' => 16838, 'pageSizeH' => 11906, 'marginLeft' => 600, 'marginRight' => 600]);
        $paragraph = ['alignment' => 'right', 'bidi' => true];
        $section->addFooter()->addPreserveText('صفحة {PAGE} من {NUMPAGES}', ['size' => 9], $paragraph);
        $section->addText('تقرير العائديات: '.$start->toDateString().' — '.$end->toDateString(), ['bold' => true, 'size' => 16], $paragraph);
        $section->addText('الموظف: '.($selectedEmployee?->name ?? 'جميع الموظفين'), ['bold' => true], $paragraph);
        $widths = [1400, 2300, 1500, 1500, 2100, 1200, 1000, 2200, 1400];
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'CCCCCC', 'bidiVisual' => true, 'layout' => 'fixed', 'cellMargin' => 70]);
        $table->addRow(null, ['tblHeader' => true]);
        foreach (self::HEADERS as $index => $header) {
            $table->addCell($widths[$index], ['bgColor' => '02514D'])->addText($header, ['bold' => true, 'color' => 'FFFFFF', 'rtl' => true], $paragraph);
        }
        $longNotes = [];
        foreach ($rows as $row) {
            $table->addRow();
            if (mb_strlen($row['ملاحظات']) > 300) {
                $longNotes[] = $row['ملاحظات'];
                $row['ملاحظات'] = 'ملاحظات موسعة رقم '.count($longNotes).' في نهاية التقرير';
            }
            foreach (array_values($row) as $index => $value) {
                $table->addCell($widths[$index])->addText((string) ($value !== '' ? $value : '—'), ['rtl' => true], $paragraph);
            }
        }
        $section->addText('إجمالي العائديات: '.count($rows), ['bold' => true], $paragraph);
        if ($longNotes) {
            $section->addPageBreak();
            $section->addText('الملاحظات الموسعة', ['bold' => true, 'size' => 14], $paragraph);
            foreach ($longNotes as $index => $note) {
                $section->addText('ملاحظات موسعة رقم '.($index + 1), ['bold' => true], $paragraph);
                $section->addText($note, ['rtl' => true], $paragraph);
            }
        }

        return response()->streamDownload(
            fn () => IOFactory::createWriter($word, 'Word2007')->save('php://output'),
            "{$type}_report_{$start->toDateString()}{$suffix}.docx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        );
    }

    public function exportPdf(Request $request, string $type = 'weekly')
    {
        [$start, $end] = $this->range($request, $type);
        $employeeId = $this->employeeId($request);
        $selectedEmployee = $employeeId ? User::findOrFail($employeeId) : null;
        $rows = $this->getReportRows($start, $end, $employeeId);
        $suffix = $employeeId ? '_employee_'.$employeeId : '';
        $totalByType = collect($rows)->groupBy('نوع العائدية')
            ->map(fn ($items, $name) => ['type' => $name, 'count' => $items->count()])->values();
        $type_label = ['daily' => 'يومي', 'weekly' => 'أسبوعي', 'monthly' => 'شهري'][$type];
        $headers = self::HEADERS;
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $pdf = new Mpdf(['format' => 'A4-L', 'default_font' => 'dejavusans', 'tempDir' => $tempDir, 'autoScriptToLang' => true, 'autoLangToFont' => true, 'shrink_tables_to_fit' => 1]);
        $pdf->SetDirectionality('rtl');
        $pdf->SetFooter('صفحة {PAGENO} من {nbpg}');
        $pdf->WriteHTML('body{font-family:dejavusans;font-size:9pt;color:#20252b}h1{font-size:16pt;color:#075e54}table{width:100%;border-collapse:collapse;table-layout:fixed}th,td{border:1px solid #cbd5d8;padding:4px;text-align:right;word-wrap:break-word}th{background:#075e54;color:white}p{line-height:1.6}.note-heading{font-weight:bold}', HTMLParserMode::HEADER_CSS);
        $pdf->WriteHTML(view('reports.pdf', compact('type_label', 'start', 'end', 'selectedEmployee'))->render(), HTMLParserMode::HTML_BODY);
        $pdf->WriteHTML('<p>إجمالي العائديات: '.count($rows).'</p>', HTMLParserMode::HTML_BODY);
        $longNotes = [];
        foreach (array_chunk($rows ?: [[]], 20) as $chunk) {
            foreach ($chunk as &$row) {
                if (isset($row['ملاحظات']) && mb_strlen($row['ملاحظات']) > 300) {
                    $longNotes[] = $row['ملاحظات'];
                    $row['ملاحظات'] = 'ملاحظات موسعة رقم '.count($longNotes).' في نهاية التقرير';
                }
            }
            unset($row);
            $pdf->WriteHTML(view('reports._pdf-table', ['rows' => $chunk, 'headers' => $headers])->render(), HTMLParserMode::HTML_BODY);
        }
        $pdf->WriteHTML('<p>'.e($totalByType->map(fn ($item) => $item['type'].': '.$item['count'])->implode(' · ')).'</p>', HTMLParserMode::HTML_BODY);
        if ($longNotes) {
            $pdf->AddPage();
            $pdf->WriteHTML('<h1>الملاحظات الموسعة</h1>', HTMLParserMode::HTML_BODY);
            foreach ($longNotes as $index => $note) {
                $pdf->WriteHTML('<p class="note-heading">ملاحظات موسعة رقم '.($index + 1).'</p>', HTMLParserMode::HTML_BODY);
                // Flowing paragraphs span pages without shrinking an oversized table row.
                $pdf->WriteHTML('<p>'.nl2br(e($note)).'</p>', HTMLParserMode::HTML_BODY);
            }
        }

        return response($pdf->Output('', 'S'))->withHeaders([
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$type.'_report_'.$start->toDateString().$suffix.'.pdf"',
        ]);
    }

    private function reportQuery(Carbon $start, Carbon $end, ?int $employeeId = null)
    {
        return Details::with('user')->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))->orderBy('date')->orderBy('id');
    }

    private function getReportRows(Carbon $start, Carbon $end, ?int $employeeId = null): array
    {
        return $this->reportQuery($start, $end, $employeeId)->get()->map(fn ($detail) => $this->reportRow($detail))->all();
    }

    private function employeeId(Request $request): ?int
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'employees_page' => ['nullable', 'integer', 'min:1'],
        ]);

        return isset($filters['user_id']) ? (int) $filters['user_id'] : null;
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
