@extends('layouts.app')

@section('title','التقرير الأسبوعي')

@section('content')
<div class="container">
    <div class="card p-3" style="background-color:#002b29; color:#ffffff; border-radius:10px;">
        <div class="card-body">
            <h5 class="mb-3">تقرير الأسبوع: من {{ $start->format('Y-m-d') }} إلى {{ $end->format('Y-m-d') }}</h5>
            
            {{-- زر تصدير CSV --}}
            <a href="{{ route('reports.exportWeeklyCsv', ['week_start' => $start->format('Y-m-d'), 'week_end' => $end->format('Y-m-d')]) }}"
               class="btn mb-3" style="background-color:#28a745; color:#fff;">💾 تصدير CSV</a>

            @if($details->count())
            <div class="table-responsive">
                <table class="table table-bordered" style="background-color:#02514D; color:#fff; border:1px solid #0b5c55;">
                    <thead style="background-color:#02514D; color:#ffd369;">
                        <tr>
                            <th>التاريخ</th>
                            <th>الجهة المرسلة</th>
                            <th>رقم اللوحة</th>
                            <th>نوع العائدية</th>
                            <th>الموظف</th>
                            <th>الحالة</th>
                            <th>التصنيف</th>
                            <th>ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($details as $detail)
                        <tr style="text-align:center;">
                            <td>{{ \Carbon\Carbon::parse($detail->date)->format('Y-m-d') }}</td>
                            <td>{{ $detail->sender }}</td>
                            <td>{{ $detail->plate_number ?? '-' }}</td>
                            <td>{{ $detail->request_type }}</td>
                            <td>{{ $detail->user->name ?? 'غير محدد' }}</td>
                            <td>
                                <span class="badge {{ $detail->status == 'تم التسليم' ? 'bg-success' : 'bg-danger' }}">
                                    {{ $detail->status }}
                                </span>
                            </td>
                            <td>{{ $detail->category }}</td>
                            <td>{{ $detail->notes ?? '-' }}</td>
                        </tr>
                        @endforeach
                        <tr class="fw-bold" style="background-color:#014642;">
                            <td colspan="7">إجمالي العائديات</td>
                            <td>{{ $total }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @else
                <p class="text-center mt-3">لا توجد بيانات لهذا الأسبوع</p>
            @endif
        </div>
    </div>
</div>
@endsection
