<section class="panel table-panel" aria-labelledby="period-work-title">
    <div class="table-top"><div><h2 id="period-work-title">إنجاز كل موظف خلال الفترة</h2><p class="help">من {{ $start->format('Y/m/d') }} إلى {{ $end->format('Y/m/d') }} · الأعداد للعائديات غير المؤرشفة، وباسم الموظف الذي سجّلها.</p></div><span class="pill">{{ $workingEmployees }} {{ $workingEmployees === 1 ? 'حساب سجّل عائديات' : 'حسابات سجّلت عائديات' }}</span></div>
    <div class="table-scroll" role="region" aria-label="ملخص إنجاز الموظفين" tabindex="0"><table class="workload-table"><thead><tr><th scope="col">الموظف</th><th scope="col">العائديات المسجّلة</th><th scope="col">تم التسليم</th><th scope="col">غير موجودة</th><th scope="col">التفاصيل</th></tr></thead><tbody>
    @forelse($employeeWork as $employee)
        <tr><td><x-table-text :text="$employee->name" :limit="70" /><small class="cell-subtitle" dir="ltr">{{ $employee->username }}</small>@if(!$employee->is_active)<span class="pill">حساب موقوف</span>@elseif($employee->role === 'admin')<span class="pill">مدير النظام</span>@endif</td><td><strong class="work-count">{{ number_format($employee->period_count) }}</strong>@if(!$employee->period_count)<small class="cell-subtitle">لم يسجّل عائديات خلال الفترة</small>@endif</td><td>{{ number_format($employee->delivered_count) }}</td><td>{{ number_format($employee->missing_count) }}</td><td><a class="btn btn-secondary btn-small" href="{{ route('reports.'.$type, $periodQuery + ['user_id' => $employee->id]) }}#report-records">عرض العائديات</a></td></tr>
    @empty
        <tr><td colspan="5"><div class="empty"><strong>لا توجد حسابات لعرضها</strong></div></td></tr>
    @endforelse
    </tbody></table></div>
    @if($employeeWork->hasPages())<div class="table-bottom"><span class="help">عرض {{ $employeeWork->firstItem() ?? 0 }}–{{ $employeeWork->lastItem() ?? 0 }} من {{ $employeeWork->total() }} حساب</span>{{ $employeeWork->fragment('period-work-title')->links() }}</div>@endif
</section>
