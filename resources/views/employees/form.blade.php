@extends('layouts.app')
@section('title', isset($employee) ? 'إدارة حساب الموظف' : 'إضافة موظف')
@section('content')
<div class="page-heading"><div><div class="eyebrow">إدارة الفريق</div><h1>{{ isset($employee) ? 'إدارة حساب '.$employee->name : 'إضافة موظف جديد' }}</h1><p class="muted">{{ isset($employee) ? 'تحديث الحساب لا يغيّر الموظف المسجّل على عائدياته السابقة.' : 'أنشئ حساباً مستقلاً لكل موظف ليُسجّل النظام عمله باسمه.' }}</p></div><a class="btn btn-secondary" href="{{ route('employees.index') }}">العودة للموظفين</a></div>
<section class="panel" style="max-width:900px">
    <form method="POST" action="{{ isset($employee) ? route('employees.update', $employee) : route('employees.store') }}">@csrf
        @isset($employee) @method('PUT') @endisset
        <div class="form-grid">
            <div class="field"><label for="name">الاسم الكامل <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $employee->name ?? '') }}" maxlength="255" required autofocus autocomplete="name"></div>
            <div class="field"><label for="username">اسم المستخدم <span class="required">*</span></label><input id="username" type="text" name="username" value="{{ old('username', $employee->username ?? '') }}" minlength="3" maxlength="64" required autocomplete="username"><div class="help">3 أحرف على الأقل، بدون مسافات. يمكن استخدام العربية أو الإنكليزية والأرقام.</div></div>
            <div class="field"><label for="role">الصلاحية</label><select id="role" name="role" required><option value="user" @selected(old('role', $employee->role ?? 'user') === 'user')>موظف تسجيل — إضافة وعرض عائدياته</option><option value="admin" @selected(old('role', $employee->role ?? 'user') === 'admin')>مدير — إدارة جميع السجلات والحسابات</option></select></div>
            <div class="field"><label for="is_active">حالة الحساب</label><select id="is_active" name="is_active" required><option value="1" @selected((string)old('is_active', isset($employee) ? (int)$employee->is_active : 1) === '1')>فعّال — يمكنه الدخول</option><option value="0" @selected((string)old('is_active', isset($employee) ? (int)$employee->is_active : 1) === '0')>موقوف — لا يمكنه الدخول</option></select></div>
            <div class="field"><label for="password">{{ isset($employee) ? 'كلمة مرور جديدة (اختياري)' : 'كلمة المرور *' }}</label><input id="password" type="password" name="password" minlength="8" autocomplete="new-password" @required(!isset($employee))><div class="help">{{ isset($employee) ? 'اتركها فارغة للإبقاء على كلمة المرور الحالية.' : '8 أحرف على الأقل. زوّد الموظف بكلمة مروره بعد الحفظ.' }}</div></div>
            <div class="field"><label for="password_confirmation">تأكيد كلمة المرور</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" @required(!isset($employee))></div>
        </div>
        <div class="form-footer"><span class="help">إيقاف الحساب أو تغيير صلاحياته يلغي جلساته وتوكناته الحالية.</span><button class="btn btn-primary" type="submit">{{ isset($employee) ? 'حفظ التعديلات' : 'إنشاء حساب الموظف' }}</button></div>
    </form>
</section>
@endsection
