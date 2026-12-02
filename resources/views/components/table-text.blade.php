@props(['text', 'limit' => 100])
@if(mb_strlen($text ?? '') > $limit)
<details class="cell-copy"><summary>{{ \Illuminate\Support\Str::limit($text, $limit) }} <span class="help">عرض الكل</span></summary><div>{{ $text }}</div></details>
@else
<span class="cell-copy">{{ $text ?: '—' }}</span>
@endif
