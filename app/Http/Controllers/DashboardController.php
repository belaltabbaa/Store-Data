<?php

namespace App\Http\Controllers;

use App\Models\Details;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // عدد العائديات اليوم لكل نوع
        $today = now()->toDateString();

        $dailyStats = Details::where(DB::raw('DATE(date)'), $today)
            ->select('request_type', DB::raw('count(*) as total'))
            ->groupBy('request_type')
            ->pluck('total', 'request_type');

        // عدد العائديات الشهر الحالي لكل موظف
        $currentMonth = now()->format('Y-m');
        $monthlyStats = Details::whereYear('date', now()->year)
            ->whereMonth('date', now()->month)
            ->select('user_id', DB::raw('count(*) as total'))
            ->groupBy('user_id')
            ->get()
            ->mapWithKeys(function ($item) {
                $userName = $item->user ? $item->user->name : 'غير معروف';
                return [$userName => $item->total];
            });

        return view('dashboard', compact('dailyStats', 'monthlyStats', 'today', 'currentMonth'));
    }
}
