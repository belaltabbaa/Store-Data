<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Details;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DetailsApiController extends Controller
{
    public function myDetail(Request $request)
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

        return response()->json([
            'status' => true,
            'data' => $details->items()
        ]);
    }

    public function index(Request $request)
    {
        $query = Details::with('user')->latest();

        if ($request->from_date) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('date', '<=', $request->to_date);
        }
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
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

        $dailyDate = $request->date ? $request->date : now()->toDateString();
        $dailyCount = Details::where(DB::raw('DATE(date)'), $dailyDate)->count();

        return response()->json([
            'status' => true,
            'data' => $details->items(),
            'dailyCount' => $dailyCount,
            'dailyDate' => $dailyDate,
        ]);
    }

    // ✅ إضافة سجل جديد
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

        $data['user_id'] = Auth::id();
        $data['date'] = now()->toDateString();

        $detail = Details::create($data);

        return response()->json([
            'status' => true,
            'message' => 'تم حفظ العائدية بنجاح.',
            'data' => $detail
        ]);
    }

    // ✅ عرض سجل معين
    public function show($id)
    {
        $detail = Details::with('user')->find($id);

        if (!$detail) {
            return response()->json([
                'status' => false,
                'message' => 'العائدية غير موجودة.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $detail
        ]);
    }

    // ✅ تعديل سجل
    public function update(Request $request, $id)
    {
        $detail = Details::find($id);

        if (!$detail) {
            return response()->json([
                'status' => false,
                'message' => 'العائدية غير موجودة.'
            ], 404);
        }

        $data = $request->validate([
            'sender' => 'required|string|max:255',
            'request_type' => 'required|in:كشف اطلاع,حادث سير,حالة خطف,حالة سرقة,بيان مركبات',
            'status' => 'required|in:تم التسليم,غير موجودة',
            'category' => 'required|in:مدنية,عسكرية,امنية,دبلوماسية',
            'notes' => 'nullable|string',
            'plate_number' => 'nullable|string|max:50', // Validation رقم اللوحة
        ]);

        $data['user_id'] = Auth::id();
        $data['date'] = now()->toDateString();

        $detail->update($data);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث العائدية بنجاح.',
            'data' => $detail
        ]);
    }

    // ✅ حذف سجل
    public function destroy($id)
    {
        $detail = Details::find($id);

        if (!$detail) {
            return response()->json([
                'status' => false,
                'message' => 'العائدية غير موجودة.'
            ], 404);
        }

        $detail->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف العائدية بنجاح.'
        ]);
    }
}
