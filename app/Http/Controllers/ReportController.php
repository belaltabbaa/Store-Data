<?php
namespace App\Http\Controllers;

use App\Models\Details;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function daily(Request $request)
    {
        $date = $request->date ? $request->date : now()->toDateString();

        $grouped = Details::where(DB::raw('DATE(date)'), $date)
            ->select('request_type', DB::raw('count(*) as total'))
            ->groupBy('request_type')
            ->get();

        $total = $grouped->sum('total');

        return view('reports.daily', compact('grouped','date','total'));
    }

    public function monthly(Request $request)
    {
        // الشهر المحدد بصيغة YYYY-MM (مثلاً 2025-09)
        $month = $request->month ? $request->month : now()->format('Y-m');

        $data = Details::whereYear('date', substr($month,0,4))
            ->whereMonth('date', substr($month,5,2))
            ->select('request_type', DB::raw('count(*) as total'))
            ->groupBy('request_type')
            ->get();

        $total = $data->sum('total');

        return view('reports.monthly', compact('data','month','total'));
    }

    public function exportMonthlyCsv(Request $request)
    {
        $month = $request->month ? $request->month : now()->format('Y-m');
        $year = substr($month,0,4);
        $m = substr($month,5,2);

        $rows = Details::whereYear('date', $year)
            ->whereMonth('date', $m)
            ->select('date','sender','request_type','user_id','status','category','notes')
            ->with('user')
            ->get()
            ->map(function($r){
                return [
                    'date' => $r->date->toDateString(),
                    'sender' => $r->sender,
                    'request_type' => $r->request_type,
                    'user' => $r->employee ? $r->employee->name : '',
                    'status' => $r->status,
                    'category' => $r->category,
                    'notes' => $r->notes,
                ];
            });

        $filename = "returns_report_{$month}.csv";

        $response = new StreamedResponse(function() use ($rows) {
            $handle = fopen('php://output', 'w');
            // header
            fputcsv($handle, ['date','sender','request_type','user','status','category','notes']);
            foreach ($rows as $row) {
                fputcsv($handle, [$row['date'],$row['sender'],$row['request_type'],$row['user'],$row['status'],$row['category'],$row['notes']]);
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"returns_report.csv\"",
        ]);

        return $response;
    }
}
