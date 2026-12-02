@extends('layouts.app')
@section('title', 'لوحة المتابعة')
@section('content')
<section class="dashboard-hero">
    <div><div class="eyebrow">{{ $isAdmin ? 'متابعة شغل الفريق' : 'نظرة على سير العمل' }}</div><h1>{{ $isAdmin ? 'إنجاز الموظفين، بوضوح' : 'أهلاً، '.auth()->user()->name }}</h1><p>{{ $isAdmin ? 'شوف مين سجّل عائديات، وعدد شغله باليوم والأسبوع والشهر، وافتح التفاصيل مباشرة.' : 'كل العائديات، تفاصيلها، ومراحل متابعتها في مكان واحد.' }}</p><div class="hero-meta"><span class="online-dot"></span>{{ $stats['month'] }} عائدية مسجّلة هذا الشهر</div></div>
    <a class="btn btn-gold" href="{{ route($isAdmin ? 'reports.daily' : 'details.create') }}"><x-icon :name="$isAdmin ? 'users' : 'plus'" />{{ $isAdmin ? 'متابعة شغل الموظفين' : 'تسجيل عائدية جديدة' }}</a>
    <div class="hero-decoration" aria-hidden="true"><x-icon name="car" /></div>
</section>
<div class="stats stats-four">
    @foreach($isAdmin ? [
        ['today', 'شغل اليوم', 'clock', today()->format('Y/m/d')],
        ['week', 'شغل هذا الأسبوع', 'records', $weekStart->format('m/d').' — '.$weekEnd->format('m/d')],
        ['month', 'شغل هذا الشهر', 'chart', today()->format('Y/m')],
        ['total', 'إجمالي العائديات', 'records', 'كل السجلات غير المؤرشفة'],
    ] : [
        ['total', 'إجمالي العائديات', 'records', 'كل السجلات الفعّالة'],
        ['today', 'عائديات اليوم', 'clock', now()->format('Y/m/d')],
        ['delivered', 'تم التسليم', 'check', 'سجلات مُنجزة'],
        ['missing', 'غير موجودة', 'search', 'بحسب حالة العائدية'],
    ] as [$key, $label, $icon, $caption])
        <div class="metric-card"><div class="metric-top"><span>{{ $label }}</span><span class="metric-icon {{ $key }}"><x-icon :name="$icon" /></span></div><strong>{{ number_format($stats[$key]) }}</strong><small>{{ $caption }}</small></div>
    @endforeach
</div>
@if($isAdmin) @include('dashboard-employee-work') @endif
<div class="dashboard-grid">
    <section class="panel chart-panel">
        <div class="panel-title"><div><h2>حركة التسجيل</h2><span class="help">عدد العائديات خلال آخر سبعة أيام</span></div><span class="pill">{{ $days->sum('count') }} عائدية</span></div>
        <div class="bar-chart" role="img" aria-label="حركة التسجيل خلال آخر سبعة أيام">
            @foreach($days as $day)
                <div class="chart-column"><span class="bar-value">{{ $day['count'] }}</span><div class="bar-track"><div class="chart-bar {{ $loop->last ? 'today-bar' : '' }}" style="height:{{ max(2, round($day['count'] / max(1, $days->max('count')) * 100)) }}%" title="{{ $day['label'] }}: {{ $day['count'] }} عائدية"></div></div><span class="bar-label">{{ $day['label'] }}</span><small>{{ $day['date'] }}</small></div>
            @endforeach
        </div>
    </section>
    <section class="panel">
        <div class="panel-title"><h2>توزيع أنواع العائديات</h2><x-icon name="chart" /></div>
        @foreach(\App\Models\Details::REQUEST_TYPES as $type)
            <div class="type-row"><div><span>{{ $type }}</span><strong>{{ $types[$type] ?? 0 }}</strong></div><div class="progress-track"><span style="width:{{ round(($types[$type] ?? 0) / max(1, $stats['total']) * 100) }}%"></span></div></div>
        @endforeach
    </section>
</div>
<section class="panel table-panel">
    <div class="table-top"><h2>أحدث العائديات</h2><a class="text-link" href="{{ route($isAdmin ? 'details.index' : 'details.my') }}">عرض السجل <x-icon name="arrow" /></a></div>
    <div class="table-scroll"><table><thead><tr><th>الرقم</th><th>الجهة المرسلة</th><th>اللوحة / الهيكل</th><th>النوع</th>@if($isAdmin)<th>الموظف</th>@endif<th>الحالة</th><th>التاريخ</th></tr></thead><tbody>
        @forelse($recent as $detail)
            <tr><td>@if($isAdmin)<a href="{{ route('details.show', $detail) }}">#{{ $detail->id }}</a>@else #{{ $detail->id }} @endif</td><td>{{ $detail->sender }}</td><td><span class="plate">{{ $detail->plate_number ?: '—' }}</span></td><td>{{ $detail->request_type }}</td>@if($isAdmin)<td>{{ $detail->user?->name }}</td>@endif<td>@include('details._status')</td><td class="nowrap">{{ $detail->date->format('Y/m/d') }}</td></tr>
        @empty
            <tr><td colspan="{{ $isAdmin ? 7 : 6 }}"><div class="empty"><span class="empty-icon"><x-icon name="records" /></span><strong>سجلك جاهز لأول عائدية</strong><p>ابدأ بإضافة طلب جديد، وستظهر تفاصيله هنا.</p><a class="btn btn-primary" href="{{ route('details.create') }}">إضافة أول عائدية</a></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
<div class="dashboard-grid">
    <section class="panel"><div class="panel-title"><h2>آخر النشاطات</h2>@if($isAdmin)<a href="{{ route('activities.index') }}" class="text-link">السجل الكامل</a>@endif</div>
        @include('activities._timeline', ['items' => $activities, 'showChanges' => false])
    </section>
    <section class="panel">
        @if($isAdmin)
            <div class="panel-title"><h2>متابعة الفريق</h2><x-icon name="users" /></div>
            <p class="muted">اختر موظفاً وفترة من تقرير الإنجاز لعرض عائدياته وحالاتها وتنزيل التقرير.</p>
            <div class="actions"><a class="btn btn-primary" href="{{ route('reports.daily') }}">إنجاز الموظفين والتقارير</a><a class="btn btn-secondary" href="{{ route('employees.index') }}">إدارة الحسابات</a></div>
        @else
            <div class="panel-title"><h2>تسجيل واضح من البداية</h2><x-icon name="check" /></div>
            <p class="muted">تحقّق من الجهة المرسلة ورقم اللوحة قبل الحفظ. يُسجّل النظام اسمك وتاريخ اليوم تلقائياً.</p>
            <a class="btn btn-primary" href="{{ route('details.create') }}">تسجيل عائدية</a>
        @endif
    </section>
</div>
@endsection
