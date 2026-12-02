@php($archived = $archived ?? false)
<section class="panel table-panel">
    <div class="table-top"><h2>{{ $tableTitle }}</h2><span class="pill">{{ $details->total() }} عائدية</span></div>
    <div class="table-scroll" role="region" aria-label="جدول العائديات" tabindex="0">
        <table><thead><tr><th scope="col">الرقم / المرجع</th><th scope="col">الجهة المرسلة</th><th scope="col">اللوحة / الهيكل</th><th scope="col">نوع العائدية</th>@if($isAdmin)<th scope="col">الموظف</th>@endif<th scope="col">التاريخ</th><th scope="col">الحالة</th><th scope="col">التصنيف</th><th scope="col">{{ $isAdmin ? 'الإجراءات' : 'ملاحظات' }}</th></tr></thead><tbody>
        @forelse($details as $detail)
            <tr>
                <td><strong class="record-number">#{{ $detail->id }}</strong>@if($detail->reference_number)<small class="cell-subtitle">{{ $detail->reference_number }}</small>@endif</td>
                <td><x-table-text :text="$detail->sender" /></td><td><span class="plate">{{ $detail->plate_number ?? '—' }}</span></td><td>{{ $detail->request_type }}</td>
                @if($isAdmin)<td><x-table-text :text="$detail->user?->name ?? 'غير محدد'" :limit="70" /></td>@endif
                <td class="nowrap">{{ $detail->date->format('Y/m/d') }}</td><td>@include('details._status')</td><td>{{ $detail->category }}</td>
                <td>
                    @if($archived)
                        <form method="POST" action="{{ route('details.restore', $detail->id) }}">@csrf<button class="btn btn-primary btn-small" type="submit">استعادة</button></form>
                    @elseif($isAdmin)
                        <div class="actions"><a class="btn btn-secondary btn-small" href="{{ route('details.show', $detail) }}">عرض</a><a class="btn btn-secondary btn-small" href="{{ route('details.edit', $detail) }}">تعديل</a><form method="POST" action="{{ route('details.destroy', $detail) }}" data-confirm="نقل العائدية #{{ $detail->id }} إلى الأرشيف؟ يمكنك استعادتها لاحقاً.">@csrf @method('DELETE')<button class="btn btn-danger btn-small" type="submit">أرشفة</button></form></div>
                    @else
                        <x-table-text :text="$detail->notes" />
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $isAdmin ? 9 : 8 }}"><div class="empty"><span class="empty-icon"><x-icon :name="$archived ? 'archive' : 'records'" /></span><strong>{{ $archived ? 'الأرشيف فارغ' : 'لا توجد عائديات لعرضها' }}</strong>{{ $archived ? 'العائديات التي تؤرشفها ستظهر هنا، ويمكنك استعادتها.' : 'أضف عائدية جديدة أو جرّب تغيير شروط البحث.' }}</div></td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="table-bottom"><span class="help">@if($details->total()) عرض {{ $details->firstItem() }}–{{ $details->lastItem() }} من {{ $details->total() }} @else 0 عائدية @endif</span><div class="pagination-wrapper">{{ $details->links() }}</div></div>
</section>
