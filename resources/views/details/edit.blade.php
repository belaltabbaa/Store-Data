@extends('layouts.app')

@section('title','تعديل عائدية')

@section('content')
<div class="container">
    <h3 class="mb-4 text-warning">🔄 تعديل عائدية</h3>

    <form action="{{ route('details.update', $detail->id) }}" method="POST" class="p-4 rounded shadow-sm" style="background-color:#002b29; color:#ffffff;">
        @csrf
        @method('PUT')

        <!-- الجهة المرسلة -->
        <div class="mb-3">
            <label class="form-label text-white">📩 الجهة المرسلة</label>
            <input type="text" name="sender" class="form-control" value="{{ $detail->sender }}" required
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
        </div>

        <!-- نوع العائدية -->
        <div class="mb-3">
            <label class="form-label text-white">📑 نوع العائدية</label>
            <select name="request_type" class="form-select" required
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="">-- اختر --</option>
                <option value="كشف اطلاع" {{ $detail->request_type=='كشف اطلاع'?'selected':'' }}>كشف اطلاع</option>
                <option value="حادث سير" {{ $detail->request_type=='حادث سير'?'selected':'' }}>حادث سير</option>
                <option value="حالة خطف" {{ $detail->request_type=='حالة خطف'?'selected':'' }}>حالة خطف</option>
                <option value="حالة سرقة" {{ $detail->request_type=='حالة سرقة'?'selected':'' }}>حالة سرقة</option>
                <option value="بيان مركبات" {{ $detail->request_type=='بيان مركبات'?'selected':'' }}>بيان حول المركبات</option>
            </select>
        </div>

        <!-- الحالة -->
        <div class="mb-3">
            <label class="form-label text-white">✅ الحالة</label>
            <select name="status" class="form-select" required
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="تم التسليم" {{ $detail->status=='تم التسليم'?'selected':'' }}>تم التسليم</option>
                <option value="غير موجودة" {{ $detail->status=='غير موجودة'?'selected':'' }}>غير موجودة</option>
            </select>
        </div>

        <!-- التصنيف -->
        <div class="mb-3">
            <label class="form-label text-white">🏷️ التصنيف</label>
            <select name="category" class="form-select" required
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="مدنية" {{ $detail->category=='مدنية'?'selected':'' }}>مدنية</option>
                <option value="عسكرية" {{ $detail->category=='عسكرية'?'selected':'' }}>عسكرية</option>
                <option value="امنية" {{ $detail->category=='امنية'?'selected':'' }}>أمنية</option>
                <option value="دبلوماسية" {{ $detail->category=='دبلوماسية'?'selected':'' }}>دبلوماسية</option>
            </select>
        </div>

        <!-- رقم اللوحة -->
        <div class="mb-3">
            <label class="form-label text-white">🚘 رقم اللوحة / الهيكل</label>
            <input type="text" name="plate_number" class="form-control" value="{{ $detail->plate_number }}"
                placeholder="أدخل رقم اللوحة أو الهيكل"
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
        </div>

        <!-- الملاحظات -->
        <div class="mb-3">
            <label class="form-label text-white">📝 الملاحظات</label>
            <textarea name="notes" class="form-control" rows="3"
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">{{ $detail->notes }}</textarea>
        </div>

        <div class="d-flex justify-content-between">
            <button type="submit" class="btn" style="background-color:#ffc107; color:#002b29;">🔄 تحديث</button>
            <a href="{{ route('details.index') }}" class="btn" style="background-color:#555; color:#fff;">إلغاء</a>
        </div>
    </form>
</div>
@endsection
