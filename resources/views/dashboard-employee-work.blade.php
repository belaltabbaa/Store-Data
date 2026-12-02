<section class="panel table-panel" aria-labelledby="employee-work-title">
    <div class="table-top"><div><h2 id="employee-work-title">شغل الموظفين</h2><p class="help">اضغط على العدد لعرض عائديات الموظف خلال نفس الفترة. الأسبوع من {{ $weekStart->format('Y/m/d') }} إلى {{ $weekEnd->format('Y/m/d') }}.</p></div><a class="btn btn-primary" href="{{ route('reports.daily') }}">التقرير التفصيلي</a></div>
    <div class="table-scroll" role="region" aria-label="إنجاز الموظفين اليوم والأسبوع والشهر" tabindex="0"><table class="workload-table"><thead><tr><th scope="col">الموظف</th><th scope="col">اليوم <small>{{ today()->format('Y/m/d') }}</small></th><th scope="col">هذا الأسبوع</th><th scope="col">هذا الشهر <small>{{ today()->format('Y/m') }}</small></th><th scope="col">متابعة</th></tr></thead><tbody>
    @forelse($employees as $employee)
        <tr><td><x-table-text :text="$employee->name" :limit="70" /><small class="cell-subtitle" dir="ltr">{{ $employee->username }}</small>@if(!$employee->is_active)<span class="pill">حساب موقوف</span>@elseif($employee->role === 'admin')<span class="pill">مدير النظام</span>@endif</td>
        @foreach([['daily', 'date', today()->toDateString(), 'today_count', 'اليوم'], ['weekly', 'week', today()->format('o-\WW'), 'week_count', 'هذا الأسبوع'], ['monthly', 'month', today()->format('Y-m'), 'month_count', 'هذا الشهر']] as [$type, $key, $period, $count, $label])
        <td><a class="work-count" href="{{ route('reports.'.$type, [$key => $period, 'user_id' => $employee->id]) }}#report-records" aria-label="عرض عائديات {{ $employee->name }} {{ $label }}: {{ $employee->$count }}">{{ number_format($employee->$count) }}</a><small class="cell-subtitle">{{ $employee->$count ? 'عائدية' : 'لا يوجد تسجيل' }}</small></td>
        @endforeach
        <td><a class="btn btn-secondary btn-small" href="{{ route('reports.daily', ['date' => today()->toDateString(), 'user_id' => $employee->id]) }}">عرض شغل الموظف</a></td></tr>
    @empty
        <tr><td colspan="5"><div class="empty"><strong>لا توجد حسابات موظفين</strong>أضف حسابات الفريق لبدء المتابعة.</div></td></tr>
    @endforelse
    </tbody></table></div>
    <div class="table-bottom"><span class="help">عرض {{ $employees->firstItem() ?? 0 }}–{{ $employees->lastItem() ?? 0 }} من {{ $employees->total() }} حساب · الأعداد للعائديات غير المؤرشفة، حسب تاريخ العائدية وباسم الموظف الذي سجّلها.</span>{{ $employees->links() }}</div>
</section>
