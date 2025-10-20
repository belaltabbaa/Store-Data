<?php

namespace App\Http\Controllers;

use App\Models\Details;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Mpdf\Mpdf;

class ReportController extends Controller
{
    /**
     * تقرير أسبوعي
     */
    public function weekly(Request $request)
    {
        // استلام الأسبوع من الطلب أو الأسبوع الحالي
        $week = $request->get('week', now()->format('Y-\WW'));

        // فصل السنة ورقم الأسبوع
        [$year, $weekNumber] = explode('-W', $week);

        // حساب بداية ونهاية الأسبوع باستخدام السنة ورقم الأسبوع المُدخل
        $startOfWeek = Carbon::now()->setISODate((int)$year, (int)$weekNumber)->startOfWeek();
        $endOfWeek   = Carbon::now()->setISODate((int)$year, (int)$weekNumber)->endOfWeek();

        // جلب البيانات خلال هذا الأسبوع مع المستخدم المرتبط
        $details = Details::whereBetween('date', [
            $startOfWeek->format('Y-m-d 00:00:00'),
            $endOfWeek->format('Y-m-d 23:59:59')
        ])
            ->with('user')
            ->orderBy('date', 'asc')
            ->get();

        // حساب الإجمالي حسب نوع العائدية
        $totalByType = $details->groupBy('request_type')
            ->map(fn($items, $type) => [
                'type' => $type,
                'count' => $items->count()
            ])->values();

        // نص عرض الأسبوع
        $weekLabel = $startOfWeek->format('Y/m/d') . ' - ' . $endOfWeek->format('Y/m/d');

        return view('reports.weekly', [
            'details'      => $details,
            'week'         => $week,
            'weekLabel'    => $weekLabel,
            'totalByType'  => $totalByType,
        ]);
    }



    /**
     * تقرير شهري
     */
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

    /**
     * تصدير Excel
     */
    public function exportExcel(Request $request, $type = 'weekly')
    {
        [$start, $end] = $type === 'weekly'
            ? $this->getWeekRange($request)
            : $this->getMonthRange($request);

        // جلب البيانات التفصيلية
        $details = Details::whereBetween('date', [$start, $end])->with('user')->get();

        // حساب الإجمالي حسب النوع
        $totalByType = $details->groupBy('request_type')
            ->map(fn($items, $type) => [
                'type' => $type,
                'count' => $items->count()
            ])->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // رؤوس الجدول
        $headers = ['Date', 'Sender', 'Plate', 'Type', 'User', 'Status', 'Category', 'Notes'];
        $sheet->fromArray($headers, null, 'A1');

        // الصفوف التفصيلية
        $i = 2;
        foreach ($details as $r) {
            $sheet->fromArray([
                $r->date->toDateString(),
                $r->sender,
                $r->plate_number ?? '',
                $r->request_type,
                $r->user->name ?? '',
                $r->status,
                $r->category,
                $r->notes,
            ], null, "A{$i}");
            $i++;
        }

        // إضافة صفوف الإجمالي
        $i++;
        $sheet->setCellValue("A{$i}", 'الإجمالي حسب النوع:');
        foreach ($totalByType as $t) {
            $i++;
            $sheet->setCellValue("A{$i}", "{$t['type']}");
            $sheet->setCellValue("B{$i}", "{$t['count']}");
        }

        $filename = "{$type}_report_{$start->format('Y-m-d')}_to_{$end->format('Y-m-d')}.xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }


    /**
     * تصدير Word
     */
    public function exportWord(Request $request, $type = 'weekly')
    {
        [$start, $end] = $type === 'weekly'
            ? $this->getWeekRange($request)
            : $this->getMonthRange($request);

        $details = Details::whereBetween('date', [$start, $end])->with('user')->get();

        $totalByType = $details->groupBy('request_type')
            ->map(fn($items, $type) => [
                'type' => $type,
                'count' => $items->count()
            ])->values();

        $phpWord = new PhpWord();
        $section = $phpWord->addSection();
        $section->addText("Report ({$type}) from {$start->format('Y-m-d')} to {$end->format('Y-m-d')}");
        $section->addTextBreak();

        // جدول التفاصيل
        $table = $section->addTable();
        $headers = ['Date', 'Sender', 'Plate', 'Type', 'User', 'Status', 'Category', 'Notes'];
        $table->addRow();
        foreach ($headers as $header) {
            $table->addCell(2000)->addText($header, ['bold' => true]);
        }

        foreach ($details as $r) {
            $table->addRow();
            $table->addCell(2000)->addText($r->date->toDateString());
            $table->addCell(2000)->addText($r->sender);
            $table->addCell(2000)->addText($r->plate_number ?? '');
            $table->addCell(2000)->addText($r->request_type);
            $table->addCell(2000)->addText($r->user->name ?? '');
            $table->addCell(2000)->addText($r->status);
            $table->addCell(2000)->addText($r->category);
            $table->addCell(2000)->addText($r->notes);
        }

        // إضافة الإجمالي بعد الجدول
        $section->addTextBreak();
        $section->addText('الإجمالي حسب النوع:');
        foreach ($totalByType as $t) {
            $section->addText("{$t['type']}: {$t['count']}");
        }

        $filename = "{$type}_report_{$start->format('Y-m-d')}.docx";
        $writer = IOFactory::createWriter($phpWord, 'Word2007');

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }


    /**
     * تصدير PDF
     */
    public function exportPdf(Request $request, $type = 'weekly')
    {
        [$start, $end] = $type === 'weekly'
            ? $this->getWeekRange($request)
            : $this->getMonthRange($request);

        $details = Details::whereBetween('date', [$start, $end])->with('user')->get();

        $totalByType = $details->groupBy('request_type')
            ->map(fn($items, $type) => [
                'type' => $type,
                'count' => $items->count()
            ])->values();

        $html = view('reports.pdf', [
            'rows' => $details,
            'type' => $type,
            'start' => $start,
            'end' => $end,
            'totalByType' => $totalByType,
        ])->render();

        $mpdf = new Mpdf(['rtl' => true, 'default_font' => 'dejavusans']);
        $mpdf->WriteHTML($html);

        $filename = "{$type}_report_{$start->format('Y-m-d')}.pdf";
        return response($mpdf->Output($filename, 'I'))
            ->header('Content-Type', 'application/pdf');
    }


    // ------------------------- الدوال المساعدة -------------------------
    private function getReportRows($start, $end)
    {
        return Details::whereBetween('date', [$start, $end])
            ->with('user')
            ->get()
            ->map(fn($r) => [
                'date' => $r->date->toDateString(),
                'sender' => $r->sender,
                'plate_number' => $r->plate_number ?? '',
                'request_type' => $r->request_type,
                'user' => $r->user->name ?? '',
                'status' => $r->status,
                'category' => $r->category,
                'notes' => $r->notes,
            ]);
    }

    private function getWeekRange(Request $request)
    {
        $start = $request->week_start ? Carbon::parse($request->week_start)->startOfDay() : Carbon::now()->startOfWeek();
        $end   = $request->week_end ? Carbon::parse($request->week_end)->endOfDay() : Carbon::now()->endOfWeek();
        return [$start, $end];
    }

    private function getMonthRange(Request $request)
    {
        $month = $request->month ?? now()->format('Y-m');
        $start = Carbon::parse("{$month}-01")->startOfDay();
        $end   = (clone $start)->endOfMonth();
        return [$start, $end];
    }
}
