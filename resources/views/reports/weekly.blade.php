@extends('layouts.app')

@section('title','التقرير الأسبوعي')

@section('content')
<style>
  :root {
    --table-bg: #02514D;
    --table-alt: #014642;
    --table-border: #0b5c55;
    --thead-bg: #02514D;
    --thead-text: #ffd369;
    --text: #ffffff;
  }

  .table-green {
    background-color: var(--table-bg);
    color: var(--text);
    border: 1px solid var(--table-border);
    width: 100%;
    border-radius: 8px;
    overflow: hidden;
  }

  .table-green th {
    background-color: var(--thead-bg);
    color: var(--thead-text);
    border: 1px solid var(--table-border);
    text-align: center;
    font-weight: 700;
    vertical-align: middle;
  }

  .table-green td {
    background-color: var(--table-bg);
    color: var(--text);
    border: 1px solid var(--table-border);
    text-align: center;
    vertical-align: middle;
  }

  .table-green tr:nth-child(even) td {
    background-color: var(--table-alt);
  }

  .table-green tr:hover td {
    background-color: #0a6b63;
  }

  .table-responsive {
    border-radius: 10px;
    overflow: hidden;
    padding: 15px;
    background-color: #002b29;
  }

  .card {
    background-color: #002b29;
    border: none;
    border-radius: 12px;
  }

  .card-body {
    color: var(--text);
  }

  .export-buttons a {
    margin-inline-end: 6px;
    background-color: #ffd369;
    color: #002b29;
    font-weight: 600;
    transition: 0.2s;
  }

  .export-buttons a:hover {
    opacity: 0.9;
  }

  .badge.bg-success {
    filter: saturate(1.1) brightness(1.05);
  }

  .badge.bg-danger {
    filter: saturate(1.1);
  }
</style>

<div class="card">
  <div class="card-body">
    <h5 class="text-warning mb-3">تقرير أسبوعي: {{ $weekLabel }}</h5>

    <form class="row g-2 mb-3" method="GET">
      <div class="col-md-3">
        <input type="week" name="week" value="{{ $week ?? now()->format('Y-\WW') }}"
          class="form-control"
          onchange="this.form.submit()"
          style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
      </div>
      <div class="col-md-9 export-buttons d-flex align-items-center flex-wrap">
        @php
            $weekStart = $details->first()?->date?->format('Y-m-d') ?? now()->startOfWeek()->format('Y-m-d');
            $weekEnd = $details->last()?->date?->format('Y-m-d') ?? now()->endOfWeek()->format('Y-m-d');
        @endphp

        <a href="{{ route('reports.weekly.export.excel', ['week_start'=>$weekStart, 'week_end'=>$weekEnd]) }}" class="btn">📊 Excel</a>
        <a href="{{ route('reports.weekly.export.pdf', ['week_start'=>$weekStart, 'week_end'=>$weekEnd]) }}" class="btn">📄 PDF</a>
        <!-- <a href="{{ route('reports.weekly.export.word', ['week_start'=>$weekStart, 'week_end'=>$weekEnd]) }}" class="btn">📝 Word</a> -->
      </div>
    </form>

    @if($details->count())
    <div class="table-responsive">
      <table class="table table-bordered table-green">
        <thead>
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
          <tr>
            <td>{{ \Carbon\Carbon::parse($detail->date)->format('Y-m-d') }}</td>
            <td>{{ $detail->sender }}</td>
            <td>{{ $detail->plate_number ?? '-' }}</td>
            <td>{{ $detail->request_type }}</td>
            <td>{{ $detail->user->name ?? 'غير محدد' }}</td>
            <td>
              <span class="badge {{ $detail->status=='تم التسليم' ? 'bg-success' : 'bg-danger' }}">
                {{ $detail->status }}
              </span>
            </td>
            <td>{{ $detail->category }}</td>
            <td>{{ $detail->notes ?? '-' }}</td>
          </tr>
          @endforeach

          <!-- الإجمالي حسب نوع العائدية -->
          <tr class="fw-bold" style="background-color:#014642;">
            <td colspan="7">إجمالي العائدات حسب النوع</td>
            <td>
              @foreach($totalByType as $t)
              {{ $t['type'] }}: {{ $t['count'] }}<br>
              @endforeach
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    @else
    <p class="text-center mt-3">لا توجد بيانات لهذا الأسبوع</p>
    @endif
  </div>
</div>
@endsection
