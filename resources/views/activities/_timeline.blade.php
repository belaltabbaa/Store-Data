<ol class="timeline">
    @forelse($items as $activity)
        <li class="timeline-item">
            <span class="timeline-dot {{ $activity->action }}"><x-icon :name="in_array($activity->action, ['archived', 'restored']) ? 'archive' : 'history'" /></span>
            <div class="timeline-content"><strong>{{ $activity->description }}</strong><div class="help">{{ $activity->user?->name ?? 'النظام' }} · {{ $activity->created_at->format('Y/m/d H:i') }}</div>
                @if(auth()->user()->role === 'admin' && $activity->detail && !$activity->detail->trashed())
                    <a class="text-link" href="{{ route('details.show', $activity->detail) }}">عرض العائدية ←</a>
                @endif
                @if($showChanges && $activity->changes)
                    <dl class="change-list">@foreach($activity->changes as $field => $change)<div><dt>{{ \App\Models\Activity::FIELDS[$field] ?? $field }}</dt><dd><del>{{ $change['before'] ?? '—' }}</del><span aria-hidden="true"> ← </span><ins>{{ $change['after'] ?? '—' }}</ins></dd></div>@endforeach</dl>
                @endif
            </div>
        </li>
    @empty
        <li class="empty compact"><strong>لا يوجد نشاط بعد</strong>ستظهر هنا عمليات التسجيل والتعديل.</li>
    @endforelse
</ol>
