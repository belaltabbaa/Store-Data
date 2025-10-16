@extends('layouts.app')

@section('title','عائديات الموظف')

@section('content')
<style>
  /* لوحة ألوان خضراء متناسقة */
  :root{
    --app-bg:        #002b29;
    --card-bg:       #023634;
    --table-bg:      #02514D;   /* نفس اللون لكل الخلايا */
    --table-alt:     #014642;
    --table-hover:   #0a6b63;
    --table-border:  #0b5c55;

    /* ▼ توحيد الترويسة مع الخلايا */
    --thead-bg:      var(--table-bg);
    --thead-text:    #ffd369;   /* نفس لون النص داخل الجدول */
    --text:          #ffffff;
  }

  .aidiyats-wrap{
    background-color: var(--app-bg);
    border-radius: 12px;
    padding: 16px;
    box-shadow: 0 6px 16px rgba(0,0,0,.25);
    border: 1px solid #003c39;
  }

  /* ضبط متغيرات bootstrap للجدول حتى كل شيء يأخذ نفس اللون */
  .table-green{
    --bs-table-bg:             var(--table-bg);
    --bs-table-color:          var(--text);
    --bs-table-border-color:   var(--table-border);
    --bs-table-striped-bg:     var(--table-alt);
    --bs-table-striped-color:  var(--text);
    --bs-table-hover-bg:       var(--table-hover);
    --bs-table-hover-color:    var(--text);

    background-color: var(--table-bg);
    color: var(--text);
    border-color: var(--table-border);
  }

  /* ترويسة الجدول = نفس لون الخلايا */
  .table-green thead{
    background-color: var(--thead-bg);
    color: var(--thead-text);
  }
  .table-green thead th{
    background-color: var(--thead-bg) !important; /* يفرض نفس اللون */
    color: var(--thead-text) !important;
    border-color: var(--table-border);
    font-weight: 700;
    vertical-align: middle;
    text-align: center;
  }

  /* خلايا البيانات */
  .table-green tbody td,
  .table-green tbody th{
    background-color: var(--table-bg);
    border-color: var(--table-border);
    vertical-align: middle;
    color: var(--text) !important;
    text-align: center;
  }
  .table-green tbody tr:nth-child(even) td{
    background-color: var(--table-alt);
  }
  .table-green tbody tr:hover td{
    background-color: var(--table-hover);
  }

  /* تحسين شارات الحالة */
  .badge.bg-success{ filter: saturate(1.1) brightness(1.05); }
  .badge.bg-danger { filter: saturate(1.1); }

  /* ترقيم الصفحات */
  .pagination{ gap: .25rem; }
  .page-link{
    background-color: var(--card-bg);
    color: var(--text);
    border-color: var(--table-border);
  }
  .page-link:hover{
    background-color: var(--table-hover);
    color: #fff;
  }
  .page-item.active .page-link{
    background-color: var(--table-hover);
    color: #fff;
    border-color: var(--table-hover);
  }

  .table-responsive{
    border-radius: 10px;
    overflow: hidden;
  }
</style>

<div class="container">
    <h3 class="mb-4 text-warning">📋 عائدياتك</h3>

    <div class="aidiyats-wrap">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-green">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الجهة المرسلة</th>
                        <th>نوع العائدية</th>
                        <th>الحالة</th>
                        <th>التصنيف</th>
                        <th>التاريخ</th>
                        <th>ملاحظات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($details as $detail)
                    <tr>
                        <td>{{ $detail->id }}</td>
                        <td>{{ $detail->sender }}</td>
                        <td>{{ $detail->request_type }}</td>
                        <td>
                            <span class="badge {{ $detail->status=='تم التسليم' ? 'bg-success' : 'bg-danger' }}">
                                {{ $detail->status }}
                            </span>
                        </td>
                        <td>{{ $detail->category }}</td>
                        <td>{{ \Carbon\Carbon::parse($detail->date)->format('Y-m-d') }}</td>
                        <td>{{ $detail->notes }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center">لا توجد عائديات</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $details->links() }}
        </div>
    </div>
</div>
@endsection