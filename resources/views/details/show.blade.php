@extends('layouts.app')

@section('title','تفاصيل العائدية')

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

  .table-detail{
    background-color: var(--table-bg);
    color: var(--text);
    border: 1px solid var(--table-border);
    width: 100%;
    border-radius: 8px;
    overflow: hidden;
  }

  .table-detail th{
    background-color: var(--thead-bg);
    color: var(--thead-text);
    border: 1px solid var(--table-border);
    text-align: center;
    width: 30%;
    font-weight: 700;
    vertical-align: middle;
  }

  .table-detail td{
    background-color: var(--table-bg);
    color: var(--text);
    border: 1px solid var(--table-border);
    vertical-align: middle;
    text-align: center;
  }

  .table-detail tr:nth-child(even) td{
    background-color: var(--table-alt);
  }

  .badge.bg-success{ filter: saturate(1.1) brightness(1.05); }
  .badge.bg-danger { filter: saturate(1.1); }

  .table-responsive{
    border-radius: 10px;
    overflow: hidden;
    padding: 15px;
    background-color: #002b29;
  }
</style>

<div class="container">
    <h3 class="mb-4 text-warning">تفاصيل العائدية</h3>

    <div class="table-responsive">
        <table class="table table-detail table-bordered">
            <tr>
                <th>الجهة المرسلة</th>
                <td>{{ $detail->sender }}</td>
            </tr>
            <tr>
                <th>نوع العائدية</th>
                <td>{{ $detail->request_type }}</td>
            </tr>
            <tr>
                <th>رقم اللوحة</th>
                <td>{{ $detail->plate_number ?? '-' }}</td>
            </tr>
            <tr>
                <th>الموظف</th>
                <td>{{ $detail->user->name ?? 'غير محدد' }}</td>
            </tr>
            <tr>
                <th>التاريخ</th>
                <td>{{ \Carbon\Carbon::parse($detail->date)->format('Y-m-d') }}</td>
            </tr>
            <tr>
                <th>الحالة</th>
                <td>
                    <span class="badge {{ $detail->status=='تم التسليم' ? 'bg-success' : 'bg-danger' }}">
                        {{ $detail->status }}
                    </span>
                </td>
            </tr>
            <tr>
                <th>التصنيف</th>
                <td>{{ $detail->category }}</td>
            </tr>
            <tr>
                <th>ملاحظات</th>
                <td>{{ $detail->notes }}</td>
            </tr>
        </table>
    </div>

    <div class="mt-3">
        <a href="{{ route('details.edit',$detail->id) }}" class="btn" style="background-color:#ffd369; color:#013432;">تعديل</a>
        <a href="{{ route('details.index') }}" class="btn" style="background-color:#555; color:#fff;">رجوع</a>
    </div>
</div>
@endsection
