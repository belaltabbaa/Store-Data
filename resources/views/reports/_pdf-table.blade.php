@php($widths = [9, 15, 10, 10, 14, 8, 7, 17, 10])
<table><thead><tr>@foreach($headers as $index => $header)<th style="width:{{ $widths[$index] }}%">{{ $header }}</th>@endforeach</tr></thead><tbody>
@foreach($rows as $row)
@if($row)<tr>@foreach($row as $key => $value)<td>@if(in_array($key, ['رقم اللوحة', 'الرقم المرجعي'], true)){!! implode('&#8203;', array_map(fn ($part) => e($part), mb_str_split($value !== '' ? $value : '—', 12))) !!}@else{{ $value !== '' ? $value : '—' }}@endif</td>@endforeach</tr>
@else<tr><td colspan="9">لا توجد عائديات خلال هذه الفترة.</td></tr>@endif
@endforeach
</tbody></table>
