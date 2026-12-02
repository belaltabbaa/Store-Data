@extends('layouts.app')
@section('title', 'إنجاز الموظفين والتقارير')
@section('content')
@php
    $labels = ['daily' => 'اليومي', 'weekly' => 'الأسبوعي', 'monthly' => 'الشهري'];
    $employeeQuery = $selectedEmployee ? ['user_id' => $selectedEmployee->id] : [];
@endphp
<div class="page-heading">
    <div><div class="eyebrow">متابعة شغل الفريق</div><h1>إنجاز الموظفين {{ $labels[$type] }}</h1><p class="muted">{{ $selectedEmployee ? 'الموظف: '.$selectedEmployee->name : 'جميع الموظفين' }} · من {{ $start->format('Y/m/d') }} إلى {{ $end->format('Y/m/d') }}</p></div>
    <div class="actions" aria-label="فترة متابعة الإنجاز">@foreach($labels as $key => $label)<a class="btn {{ $type === $key ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('reports.'.$key, $employeeQuery) }}" @if($type === $key) aria-current="page" @endif>{{ $label }}</a>@endforeach</div>
</div>
<section class="panel">
    <form method="GET" class="report-controls">
        <div class="field"><label for="period">{{ $type === 'daily' ? 'اليوم' : ($type === 'weekly' ? 'الأسبوع' : 'الشهر') }}</label><input id="period" type="{{ $type === 'daily' ? 'date' : ($type === 'weekly' ? 'week' : 'month') }}" name="{{ $type === 'daily' ? 'date' : ($type === 'weekly' ? 'week' : 'month') }}" value="{{ $period }}" required></div>
        <div class="field employee-filter"><label for="report-employee">الموظف</label><select name="user_id" id="report-employee"><option value="">جميع الموظفين</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected($selectedEmployee?->id === $user->id)>{{ $user->name }} ({{ $user->username }}){{ $user->is_active ? '' : ' · حساب موقوف' }}</option>@endforeach</select></div>
        <button class="btn btn-primary" type="submit">عرض الإنجاز</button>
        @if($selectedEmployee)<a class="btn btn-secondary" href="{{ route('reports.'.$type, $periodQuery) }}">عرض جميع الموظفين</a>@endif
    </form>
    <div class="report-export-bar"><span class="help">التنزيل يشمل كل عائديات {{ $selectedEmployee ? 'الموظف المحدد' : 'جميع الموظفين' }} خلال الفترة المختارة، بكل الصفحات.</span><div class="actions">@foreach(['excel' => 'Excel', 'pdf' => 'PDF', 'word' => 'Word'] as $format => $label)<a class="btn btn-secondary btn-small" href="{{ route('reports.'.$type.'.export.'.$format, $periodQuery + $employeeQuery) }}">تنزيل {{ $label }}</a>@endforeach</div></div>
</section>
<div class="stats stats-four">
    <div class="stat highlight"><span>العائديات المسجّلة</span><strong>{{ number_format($details->total()) }}</strong></div>
    <div class="stat"><span>تم التسليم</span><strong>{{ number_format($totalDelivered) }}</strong></div>
    <div class="stat"><span>غير موجودة</span><strong>{{ number_format($totalMissing) }}</strong></div>
    <div class="stat"><span>حسابات سجّلت عائديات</span><strong>{{ number_format($workingEmployees) }}</strong></div>
</div>
@include('reports._employee-work')
<section class="panel table-panel" id="report-records" aria-labelledby="report-records-title">
    <div class="table-top"><h2 id="report-records-title">{{ $selectedEmployee ? 'عائديات الموظف خلال الفترة' : 'عائديات جميع الموظفين خلال الفترة' }}</h2><span class="pill">{{ $details->total() }} عائدية</span></div>
    <div class="table-scroll" role="region" aria-label="تفاصيل التقرير" tabindex="0"><table><thead><tr>@foreach(['التاريخ', 'الجهة المرسلة', 'رقم اللوحة', 'نوع العائدية', 'الموظف الذي سجّلها', 'الحالة', 'التصنيف', 'ملاحظات', 'التفاصيل'] as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead><tbody>
    @forelse($details as $detail)
        <tr><td class="nowrap">{{ $detail->date->format('Y/m/d') }}</td><td><x-table-text :text="$detail->sender" /></td><td><span class="plate">{{ $detail->plate_number ?: '—' }}</span></td><td>{{ $detail->request_type }}</td><td><x-table-text :text="$detail->user?->name ?? 'غير محدد'" :limit="70" /></td><td>@include('details._status')</td><td>{{ $detail->category }}</td><td><x-table-text :text="$detail->notes" /></td><td><a class="btn btn-secondary btn-small" href="{{ route('details.show', $detail) }}">عرض #{{ $detail->id }}</a></td></tr>
    @empty
        <tr><td colspan="9"><div class="empty"><strong>{{ $selectedEmployee ? 'الموظف لم يسجّل عائديات خلال هذه الفترة' : 'لا توجد عائديات خلال هذه الفترة' }}</strong>اختر فترة أخرى أو موظفاً آخر لعرض السجلات.</div></td></tr>
    @endforelse
    </tbody></table></div>
    <div class="table-bottom"><span class="help">عرض {{ $details->firstItem() ?? 0 }}–{{ $details->lastItem() ?? 0 }} من {{ $details->total() }}</span>{{ $details->fragment('report-records')->links() }}</div>
    @if($totalByType->isNotEmpty())<div class="table-bottom"><strong>الإجمالي حسب نوع العائدية</strong><div class="actions">@foreach($totalByType as $name => $count)<span class="pill">{{ $name }}: {{ $count }}</span>@endforeach</div></div>@endif
</section>
@endsection
