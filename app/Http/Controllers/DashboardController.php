<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Details;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $isAdmin = $request->user()->role === 'admin';
        $query = Details::query()->when(! $isAdmin, fn ($query) => $query->where('user_id', $request->user()->id));
        $stats = [
            'total' => (clone $query)->count(),
            'today' => (clone $query)->whereDate('date', today())->count(),
            'month' => (clone $query)->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->endOfDay()->toDateTimeString()])->count(),
            'delivered' => (clone $query)->where('status', 'تم التسليم')->count(),
            'missing' => (clone $query)->where('status', 'غير موجودة')->count(),
        ];
        $dailyCounts = (clone $query)->whereDate('date', '>=', today()->subDays(6))->whereDate('date', '<=', today())
            ->selectRaw('DATE(date) as day, COUNT(*) as total')->groupBy('day')->pluck('total', 'day');
        $days = collect(range(6, 0))->map(function ($offset) use ($dailyCounts) {
            $day = today()->subDays($offset);

            return ['date' => $day->format('m/d'), 'label' => $day->locale('ar')->dayName, 'count' => (int) ($dailyCounts[$day->toDateString()] ?? 0)];
        });
        $types = (clone $query)->selectRaw('request_type, COUNT(*) as total')->groupBy('request_type')->pluck('total', 'request_type');
        $recent = (clone $query)->with('user')->latest('id')->take(6)->get();
        $activities = Activity::with(['user', 'detail'])->when(! $isAdmin, fn ($q) => $q->whereHas('detail', fn ($q) => $q->where('user_id', $request->user()->id)))
            ->latest('id')->take(6)->get();
        $employees = $isAdmin ? User::where('is_active', true)->withCount(['details as month_count' => fn ($q) => $q->whereDate('date', '>=', now()->startOfMonth())])->orderByDesc('month_count')->take(5)->get() : collect();

        return view('dashboard', compact('isAdmin', 'stats', 'days', 'types', 'recent', 'activities', 'employees'));
    }
}
