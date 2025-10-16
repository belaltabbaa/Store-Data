@extends('layouts.app')

@section('title','التقرير الشهري')

@section('content')
<style>
  /* ألوان الجدول متناسقة مع الثيم الأخضر */
  :root{
    --table-bg:      #02514D;  /* خلفية الخلايا */
    --table-alt:     #014642;  /* صفوف متناوبة */
    --table-border:  #0b5c55;  /* حدود */
    --thead-bg:      #02514D;  /* خلفية الرأس */
    --thead-text:    #ffd369;  /* نص الرأس ذهبي */
    --text:          #ffffff;  /* نص الخلايا أبيض */
  }

  .table-green{
    background-color: var(--table-bg);
    color: var(--text);
    border: 1px solid var(--table-border);
    width: 100%;
    border-radius: 8px;
    overflow: hidden;
  }

  .table-green th{
    background-color: var(--thead-bg);
    color: var(--thead-text);
    border: 1px solid var(--table-border);
    text-align: center;
    font-weight: 700;
    vertical-align: middle;
  }

  .table-green td{
    background-color: var(--table-bg);
    color: var(--text);
    border: 1px solid var(--table-border);
    text-align: center;
    vertical-align: middle;
  }

  .table-green tr:nth-child(even) td{
    background-color: var(--table-alt);
  }

  .table-green tr:hover td{
    background-color: #0a6b63;
  }

  .table-responsive{
    border-radius: 10px;
    overflow: hidden;
    padding: 15px;
    background-color: #002b29;
  }

  .card{
    background-color: #002b29;
    border: none;
    border-radius: 12px;
  }
  .card-body{
    color: var(--text);
  }
</style>

<div class="card">
  <div class="card-body">
    <h5 class="text-warning">تقرير شهري: {{ $month }}</h5>
    <form class="row g-2 mb-3">
      <div class="col-md-3">
        <input type="month" name="month" value="{{ $month ?? now()->format('Y-m') }}" class="form-control" onchange="this.form.submit()" style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
      </div>
      <div class="col-md-3">
        <a href="{{ route('reports.monthly.export', ['month'=>$month ?? now()->format('Y-m')]) }}" class="btn" style="background-color:#ffd369; color:#002b29;">تصدير CSV</a>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-bordered table-green">
        <thead>
          <tr>
            <th>نوع العائدية</th>
            <th>عدد</th>
          </tr>
        </thead>
        <tbody>
          @forelse($data as $d)
            <tr>
              <td>{{ $d->request_type }}</td>
              <td>{{ $d->total }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="2" class="text-center">لا توجد بيانات لهذا الشهر</td>
            </tr>
          @endforelse
          <tr class="fw-bold">
            <td>المجموع</td>
            <td>{{ $total }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
