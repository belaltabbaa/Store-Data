@extends('layouts.app')
@section('title', 'الموظفون والصلاحيات')
@section('content')
<div class="page-heading"><div><div class="eyebrow">إدارة الفريق</div><h1>الموظفون والصلاحيات</h1><p class="muted">أضف حسابات فريقك، وحدّد الصلاحيات، وأوقف الحساب عند الحاجة مع حفظ سجلاته.</p></div><a class="btn btn-primary" href="{{ route('employees.create') }}"><x-icon name="plus" />إضافة موظف</a></div>
<form class="panel search-toolbar" method="GET"><div class="field search-field"><label for="q">البحث عن موظف</label><input id="q" name="q" value="{{ request('q') }}" placeholder="الاسم أو اسم المستخدم" maxlength="255"></div><button class="btn btn-primary" type="submit">بحث</button><a class="btn btn-secondary" href="{{ route('employees.index') }}">مسح</a></form>
<section class="panel table-panel"><div class="table-top"><h2>حسابات الفريق</h2><span class="pill">{{ $employees->total() }} حساب</span></div><div class="table-scroll"><table><thead><tr><th>الموظف</th><th>اسم المستخدم</th><th>الصلاحية</th><th>حالة الحساب</th><th>العائديات</th><th>الإجراء</th></tr></thead><tbody>
@forelse($employees as $employee)
    <tr><td><div class="employee-cell"><span class="avatar">{{ mb_substr($employee->name, 0, 1) }}</span><strong><x-table-text :text="$employee->name" :limit="70" /></strong>@if($employee->id === auth()->id())<span class="pill">أنت</span>@endif</div></td><td dir="ltr">{{ $employee->username }}</td><td>{{ $employee->role === 'admin' ? 'مدير النظام' : 'موظف تسجيل' }}</td><td><span class="status {{ $employee->is_active ? 'delivered' : 'missing' }}">{{ $employee->is_active ? 'فعّال' : 'موقوف' }}</span></td><td><a href="{{ route('details.index', ['user_id' => $employee->id]) }}">{{ $employee->details_count }} عائدية</a></td><td><a class="btn btn-secondary btn-small" href="{{ route('employees.edit', $employee) }}">إدارة الحساب</a></td></tr>
@empty
    <tr><td colspan="6"><div class="empty"><strong>لا توجد حسابات مطابقة</strong>جرّب البحث باسم مستخدم آخر.</div></td></tr>
@endforelse
</tbody></table></div><div class="table-bottom"><span class="help">لا تُحذف حسابات الموظفين للحفاظ على نسبة السجلات لأصحابها.</span>{{ $employees->links() }}</div></section>
@endsection
