@extends('layouts.app')

@section('title','إضافة عائدية')

@section('content')
<div class="container">
    <h3 class="mb-4 text-warning">➕ إضافة عائدية جديدة</h3>

    {{-- عرض أخطاء الفاليدايشن --}}
    @if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
            <li>⚠️ {{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('details.store') }}" method="POST" class="p-4 rounded shadow-sm" style="background-color:#002b29; color:#ffffff;">
        @csrf

        {{-- الجهة المرسلة --}}
        <div class="mb-3">
            <label class="form-label text-white">📩 الجهة المرسلة</label>
            <input type="text" name="sender" class="form-control" value="{{ old('sender') }}" required
                placeholder="أدخل الجهة المرسلة"
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
        </div>

        {{-- نوع العائدية --}}
        <div class="mb-3">
            <label class="form-label text-white">📑 نوع العائدية</label>
            <select name="request_type" class="form-select" required
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="">-- اختر --</option>
                <option value="كشف اطلاع" {{ old('request_type') == 'كشف اطلاع' ? 'selected' : '' }}>كشف اطلاع</option>
                <option value="حادث سير" {{ old('request_type') == 'حادث سير' ? 'selected' : '' }}>حادث سير</option>
                <option value="حالة خطف" {{ old('request_type') == 'حالة خطف' ? 'selected' : '' }}>حالة خطف</option>
                <option value="حالة سرقة" {{ old('request_type') == 'حالة سرقة' ? 'selected' : '' }}>حالة سرقة</option>
                <option value="بيان مركبات" {{ old('request_type') == 'بيان مركبات' ? 'selected' : '' }}>بيان حول المركبات</option>
            </select>
        </div>

        {{-- الحالة --}}
        <div class="mb-3">
            <label class="form-label text-white d-block">✅ الحالة</label>
            <div class="btn-group" role="group" aria-label="حالة العائدية">
                <input type="radio" class="btn-check" name="status" id="status_delivered" value="تم التسليم" autocomplete="off" {{ old('status') == 'تم التسليم' ? 'checked' : '' }} required>
                <label class="btn btn-outline-success ms-2" for="status_delivered">تم التسليم</label>

                <input type="radio" class="btn-check" name="status" id="status_notfound" value="غير موجودة" autocomplete="off" {{ old('status') == 'غير موجودة' ? 'checked' : '' }}>
                <label class="btn btn-outline-danger" for="status_notfound">غير موجودة</label>
            </div>
        </div>

        {{-- التصنيف --}}
        <div class="mb-3">
            <label class="form-label text-white">🏷️ التصنيف</label>
            <select name="category" class="form-select" required
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="">-- اختر --</option>
                <option value="مدنية" {{ old('category') == 'مدنية' ? 'selected' : '' }}>مدنية</option>
                <option value="عسكرية" {{ old('category') == 'عسكرية' ? 'selected' : '' }}>عسكرية</option>
                <option value="امنية" {{ old('category') == 'امنية' ? 'selected' : '' }}>أمنية</option>
                <option value="دبلوماسية" {{ old('category') == 'دبلوماسية' ? 'selected' : '' }}>دبلوماسية</option>
            </select>
        </div>

        {{-- رقم اللوحة --}}
        <div class="mb-3">
            <label class="form-label text-white">🚘 رقم اللوحة / الهيكل</label>
            <input type="text" name="plate_number" class="form-control" value="{{ old('plate_number') }}"
                placeholder="أدخل رقم اللوحة أو الهيكل"
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
        </div>

        {{-- ملاحظات --}}
        <div class="mb-3">
            <label class="form-label text-white">📝 ملاحظات</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="أدخل ملاحظات" 
                style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">{{ old('notes') }}</textarea>
        </div>

        {{-- الأزرار --}}
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn" style="background-color:#ffd369; color:#002b29;">💾 حفظ</button>
        </div>
    </form>
</div>

{{-- تحسين لون placeholder --}}
<style>
    input.form-control::placeholder,
    select.form-select::placeholder,
    textarea.form-control::placeholder {
        color: #f6f2d4;
        opacity: 1;
    }
</style>
@endsection
