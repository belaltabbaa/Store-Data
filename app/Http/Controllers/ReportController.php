<?php

namespace App\Http\Controllers;

use App\Models\Details;
use Illuminate\Http\Request;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Mpdf\Mpdf;

class ReportController extends Controller
{
    // ------------------------- تقرير أسبوعي -------------------------
    public function weekly(Request $request)
    {
        $week = $request->get('week', now()->format('Y-\WW'));
        [$year, $weekNumber] = explode('-W', $week);

        $startOfWeek = Carbon::now()->setISODate((int)$year, (int)$weekNumber)->startOfWeek();
        $endOfWeek   = Carbon::now()->setISODate((int)$year, (int)$weekNumber)->endOfWeek();

        $details = Details::whereBetween('date', [
            $startOfWeek->format('Y-m-d 00:00:00'),
            $endOfWeek->format('Y-m-d 23:59:59')
        ])->with('user')->orderBy('date')->get();

        $totalByType = $details->groupBy('request_type')
            ->map(fn($items, $type) => [
                'type' => $type,
                'count' => $items->count()
            ])->values();

        $weekLabel = $startOfWeek->format('Y/m/d') . ' - ' . $endOfWeek->format('Y/m/d');

        return view('reports.weekly', compact('details', 'week', 'weekLabel', 'totalByType'));
    }

    // ------------------------- تقرير شهري -------------------------
    public function monthly(Request $request)
    {
        $month = $request->month ?? now()->format('Y-m');
        $year  = substr($month, 0, 4);
        $m     = substr($month, 5, 2);

        $details = Details::whereYear('date', $year)
            ->whereMonth('date', $m)
            ->with('user')
            ->orderBy('date', 'asc')
            ->get();

        $totalByType = $details->groupBy('request_type')
            ->map(fn($items, $type) => [
                'type' => $type,
                'count' => $items->count()
            ])->values();

        return view('reports.monthly', compact('details', 'month', 'totalByType'));
    }

    // ------------------------- تصدير Excel -------------------------
    public function exportExcel(Request $request, $type = 'weekly')
    {
        [$start, $end] = $type === 'weekly'
            ? $this->getWeekRange($request)
            : $this->getMonthRange($request);

        $rows = $this->getReportRows($start, $end);
        $rowsCollection = collect($rows);

        $totalByType = $rowsCollection->groupBy('نوع العائدية')
            ->map(fn($items, $type) => ['type' => $type, 'count' => $items->count()])
            ->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true); // اجعل الجدول RTL

        // رؤوس الجدول
        $headers = array_keys($rows[0]);
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true)->getColor()->setRGB('FFD369');
        $sheet->getStyle('A1:H1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('02514D');

        // الصفوف التفصيلية
        $i = 2;
        foreach ($rows as $row) {
            $sheet->fromArray(array_values($row), null, "A{$i}");
            if ($i % 2 == 0) {
                $sheet->getStyle("A{$i}:H{$i}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E6F2F2');
            }
            $i++;
        }

        // صف الإجمالي
        $i++;
        $sheet->setCellValue("A{$i}", 'إجمالي العائدات حسب النوع:');
        $sheet->mergeCells("A{$i}:G{$i}");
        $sheet->setCellValue("H{$i}", implode(', ', $totalByType->map(fn($t) => "{$t['type']}: {$t['count']}")->toArray()));
        $sheet->getStyle("A{$i}:H{$i}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$i}:H{$i}")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('014642');
        $sheet->getStyle('A1:H' . $i)
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);


        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "{$type}_report_{$start->format('Y-m-d')}_to_{$end->format('Y-m-d')}.xlsx";
        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ------------------------- تصدير Word -------------------------

    //     public function exportWord(Request $request, $type = 'weekly')
    // {
    //     [$start, $end] = $type === 'weekly'
    //         ? $this->getWeekRange($request)
    //         : $this->getMonthRange($request);

    //     $rows = $this->getReportRows($start, $end);
    //     $rowsCollection = collect($rows);

    //     $totalByType = $rowsCollection->groupBy('نوع العائدية')
    //         ->map(fn($items, $type) => ['type' => $type, 'count' => $items->count()])
    //         ->values();

    //     $phpWord = new PhpWord();

    //     // إنشاء قسم RTL كامل
    //     $section = $phpWord->addSection([
    //         'rtl' => true,
    //         'marginLeft' => 600,
    //         'marginRight' => 600,
    //     ]);

    //     // عنوان التقرير
    //     $section->addText(
    //         "تقرير {$type} من {$start->format('Y-m-d')} إلى {$end->format('Y-m-d')}",
    //         ['bold' => true, 'size' => 14],
    //         ['align' => 'right']
    //     );
    //     $section->addTextBreak();

    //     // إعداد الجدول
    //     $tableStyle = [
    //         'borderSize' => 6,
    //         'borderColor' => '02514D',
    //         'cellMargin' => 50,
    //         'alignment' => \PhpOffice\PhpWord\SimpleType\JcTable::END
    //     ];
    //     $phpWord->addTableStyle('myTable', $tableStyle);
    //     $table = $section->addTable('myTable');

    //     // رؤوس الجدول
    //     $headers = array_keys($rows[0]);
    //     $table->addRow();
    //     foreach ($headers as $header) {
    //         $table->addCell(2000, ['bgColor' => '02514D'])
    //             ->addText($header, ['bold' => true, 'color' => 'FFD369'], ['align' => 'center']);
    //     }

    //     // الصفوف التفصيلية مع ألوان متناوبة
    //     $i = 0;
    //     foreach ($rows as $row) {
    //         $table->addRow();
    //         foreach ($row as $value) {
    //             $bgColor = $i % 2 === 0 ? 'E6F2F2' : null;
    //             $table->addCell(2000, $bgColor ? ['bgColor' => $bgColor] : [])
    //                 ->addText($value ?? '-', [], ['align' => 'right']); // RTL
    //         }
    //         $i++;
    //     }

    //     // صف الإجمالي بلون مختلف
    //     $table->addRow();
    //     $totalCell = $table->addCell(2000 * (count($headers) - 1), ['bgColor' => '014642']);
    //     $totalCell->addText('إجمالي العائدات حسب النوع:', ['bold' => true, 'color' => 'FFFFFF'], ['align' => 'right']);

    //     $countCell = $table->addCell(2000, ['bgColor' => '014642']);
    //     $countCell->addText(
    //         implode(', ', $totalByType->map(fn($t) => "{$t['type']}: {$t['count']}")->toArray()),
    //         ['bold' => true, 'color' => 'FFFFFF'],
    //         ['align' => 'right']
    //     );

    //     $filename = "{$type}_report_{$start->format('Y-m-d')}.docx";
    //     $writer = IOFactory::createWriter($phpWord, 'Word2007');

    //     return response()->streamDownload(
    //         fn() => $writer->save('php://output'),
    //         $filename,
    //         ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
    //     );
    // }



    // ------------------------- تصدير PDF -------------------------
    public function exportPdf(Request $request, $type = 'weekly')
    {
        [$start, $end] = $type === 'weekly' ? $this->getWeekRange($request) : $this->getMonthRange($request);
        $rows = $this->getReportRows($start, $end);
        $totalByType = collect($rows)->groupBy('نوع العائدية')
            ->map(fn($items, $type) => ['type' => $type, 'count' => $items->count()])
            ->values();

        // تحويل نوع التقرير إلى عنوان عربي
        $type_label = $type === 'weekly' ? 'أسبوعي' : 'شهري';

        $html = view('reports.pdf', compact('rows', 'type', 'type_label', 'start', 'end', 'totalByType'))->render();

        $mpdf = new Mpdf(['rtl' => true, 'default_font' => 'dejavusans']);
        $mpdf->WriteHTML($html);

        $filename = "{$type}_report_{$start->format('Y-m-d')}.pdf";
        return response($mpdf->Output($filename, 'I'))->header('Content-Type', 'application/pdf');
    }


    // ------------------------- دوال مساعدة -------------------------
    private function getReportRows($start, $end)
    {
        return Details::whereBetween('date', [$start, $end])
            ->with('user')
            ->get()
            ->map(fn($r) => [
                'التاريخ' => $r->date->toDateString(),
                'الجهة المرسلة' => $r->sender,
                'رقم اللوحة' => $r->plate_number ?? '',
                'نوع العائدية' => $r->request_type,
                'الموظف' => $r->user?->name ?? 'غير محدد',
                'الحالة' => $r->status,
                'التصنيف' => $r->category,
                'ملاحظات' => $r->notes,
            ])->toArray();
    }

    private function getWeekRange(Request $request)
    {
        $start = $request->week_start ? Carbon::parse($request->week_start)->startOfDay() : Carbon::now()->startOfWeek();
        $end = $request->week_end ? Carbon::parse($request->week_end)->endOfDay() : Carbon::now()->endOfWeek();
        return [$start, $end];
    }

    private function getMonthRange(Request $request)
    {
        $month = $request->month ?? now()->format('Y-m');
        $start = Carbon::parse("{$month}-01")->startOfDay();
        $end = (clone $start)->endOfMonth();
        return [$start, $end];
    }
}
