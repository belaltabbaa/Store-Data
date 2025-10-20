<?php

namespace App\Http\Controllers;

use App\Models\Details;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DetailsController extends Controller
{

    public function myDetails(Request $request)
    {
        $query = Details::where('user_id', Auth::id())->latest();

        if ($request->from_date) {
            $query->whereRaw('date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereRaw('date', '<=', $request->to_date);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->category) {
            $query->where('category', $request->category);
        }
        if ($request->request_type) {
            $query->where('request_type', $request->request_type);
        }
        if ($request->plate_number) { // فلترة حسب رقم اللوحة
            $query->where('plate_number', 'like', "%{$request->plate_number}%");
        }

        $details = $query->paginate(20);

        return view('details.my_details', compact('details'));
    }

    public function index(Request $request)
    {
        $query = Details::with('user')->latest();

        // فلترة التاريخ
        if ($request->from_date) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        // فلترة الموظف
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // فلترة الحالة
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // فلترة التصنيف
        if ($request->category) {
            $query->where('category', $request->category);
        }

        // فلاتر اختيارية
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }
        if ($request->filled('plate_number')) { // فلترة رقم اللوحة
            $query->where('plate_number', 'like', "%{$request->plate_number}%");
        }

        $details = $query->paginate(20);
        $users = User::orderBy('name')->get();

        // عدد العائديات المنجزة في اليوم
        $dailyDate = $request->date ? $request->date : now()->toDateString();
        $dailyCount = Details::where(DB::raw('DATE(date)'), $dailyDate)->count();

        return view('details.index', compact('details', 'users', 'dailyCount', 'dailyDate'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get();
        return view('details.create', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sender' => 'required|string|max:255',
            'request_type' => 'required|in:كشف اطلاع,حادث سير,حالة خطف,حالة سرقة,بيان مركبات',
            'status' => 'required|in:تم التسليم,غير موجودة',
            'category' => 'required|in:مدنية,عسكرية,امنية,دبلوماسية',
            'notes' => 'nullable|string',
            'plate_number' => 'nullable|string|max:50', // Validation رقم اللوحة
        ]);

        // ربط العائدية بالمستخدم الحالي
        $data['user_id'] = Auth::id();

        // توليد التاريخ تلقائياً
        $data['date'] = now()->toDateString();

        Details::create($data);

        return redirect()->route('details.create')->with('success', 'تم حفظ العائدية بنجاح.');
    }

    public function show(Details $detail)
    {
        return view('details.show', compact('detail'));
    }

    public function edit(Details $detail)
    {
        $users = User::orderBy('name')->get();
        return view('details.edit', compact('detail', 'users'));
    }

    public function update(Request $request, Details $detail)
    {
        $data = $request->validate([
            'sender' => 'required|string|max:255',
            'request_type' => 'required|in:كشف اطلاع,حادث سير,حالة خطف,حالة سرقة,بيان مركبات',
            'status' => 'required|in:تم التسليم,غير موجودة',
            'category' => 'required|in:مدنية,عسكرية,امنية,دبلوماسية',
            'notes' => 'nullable|string',
            'date' => 'required|date',
            'plate_number' => 'nullable|string|max:50', // Validation رقم اللوحة
        ]);

        // تحديث user_id لضمان أنه مرتبط بالمستخدم الذي عدّل العائدية
        $data['user_id'] = Auth::id();

        $detail->update($data);

        return redirect()->route('details.index')->with('success', 'تم تحديث العائدية.');
    }

    public function destroy(Details $detail)
    {
        $detail->delete();
        return redirect()->route('details.index')->with('success', 'تم حذف العائدية.');
    }
}
