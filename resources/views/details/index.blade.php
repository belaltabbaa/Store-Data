@extends('layouts.app')

@section('title','العائديات')

@section('content')
<style>
  :root{
    --app-bg:        #002b29;
    --card-bg:       #023634;
    --table-bg:      #02514D;
    --table-alt:     #014642;
    --table-hover:   #0a6b63;
    --table-border:  #0b5c55;
    --thead-bg:      #02514D;
    --thead-text:    #ffd369;
    --text:          #ffffff;
  }

  .aidiyats-wrap{
    background-color: var(--app-bg);
    border-radius: 12px;
    padding: 16px;
    box-shadow: 0 6px 16px rgba(0,0,0,.25);
    border: 1px solid #003c39;
  }

  .table-green{
    background-color: var(--table-bg);
    color: var(--text);
    border-color: var(--table-border);
  }

  .table-green thead{
    background-color: var(--thead-bg);
    color: var(--thead-text);
  }

  .table-green thead th{
    background-color: var(--thead-bg) !important;
    color: var(--thead-text) !important;
    border-color: var(--table-border);
    font-weight: 700;
    vertical-align: middle;
    text-align: center;
  }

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

  .badge.bg-success{ filter: saturate(1.1) brightness(1.05); }
  .badge.bg-danger { filter: saturate(1.1); }

  .pagination{ gap: .25rem; display:flex; justify-content:center; margin-top:15px; }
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

  input.form-control::placeholder,
  select.form-control::placeholder {
      color: #f6f2d4;
      opacity: 1;
  }
</style>

<div class="container" style="color:#ffffff;">
    <h3 class="mb-4 text-warning">قائمة العائديات</h3>

    {{-- نموذج البحث --}}
    <form method="GET" action="{{ route('details.index') }}" class="row g-3 mb-4 p-3 rounded" style="background-color:#002b29;">
        {{-- تواريخ --}}
        <div class="col-md-3">
            <label class="form-label text-white">من تاريخ</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control" style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
        </div>
        <div class="col-md-3">
            <label class="form-label text-white">إلى تاريخ</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control" style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
        </div>

        {{-- الموظف --}}
        <div class="col-md-3">
            <label class="form-label text-white">الموظف</label>
            <select name="user_id" class="form-control" style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="">-- الكل --</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id')==$user->id?'selected':'' }}>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- الحالة --}}
        <div class="col-md-3">
            <label class="form-label text-white">الحالة</label>
            <select name="status" class="form-control" style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="">-- الكل --</option>
                <option value="تم التسليم" {{ request('status')=='تم التسليم'?'selected':'' }}>تم التسليم</option>
                <option value="غير موجودة" {{ request('status')=='غير موجودة'?'selected':'' }}>غير موجودة</option>
            </select>
        </div>

        {{-- التصنيف --}}
        <div class="col-md-3">
            <label class="form-label text-white">التصنيف</label>
            <select name="category" class="form-control" style="background-color:#02514D; color:#ffffff; border:1px solid #ffd369;">
                <option value="">-- الكل --</option>
                <option value="مدنية" {{ request('category')=='مدنية'?'selected':'' }}>مدنية</option>
                <option value="عسكرية" {{ request('category')=='عسكرية'?'selected':'' }}>عسكرية</option>
                <option value="امنية" {{ request('category')=='امنية'?'selected':'' }}>أمنية</option>
                <option value="دبلوماسية" {{ request('category')=='دبلوماسية'?'selected':'' }}>دبلوماسية</option>
            </select>
        </div>

        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn" style="background-color:#ffd369; color:#002b29;">🔎 بحث</button>
            <a href="{{ route('details.index') }}" class="btn" style="background-color:#555; color:#fff;">إعادة تعيين</a>
        </div>
    </form>

    {{-- أزرار التقارير --}}
    <div class="d-flex mb-3 gap-2">
        <a href="{{ route('reports.weekly') }}" class="btn" style="background-color:#17a2b8; color:#fff;">📅 التقرير الأسبوعي</a>
        <a href="{{ route('reports.monthly') }}" class="btn" style="background-color:#ffc107; color:#002b29;">🗓️ التقرير الشهري</a>
    </div>

    {{-- جدول البيانات --}}
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-green">
            <thead>
                <tr>
                    <th>الجهة المرسلة</th>
                    <th>نوع العائدية</th>
                    <th>رقم اللوحة</th>
                    <th>الموظف</th>
                    <th>التاريخ</th>
                    <th>الحالة</th>
                    <th>التصنيف</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($details as $detail)
                    <tr>
                        <td>{{ $detail->sender }}</td>
                        <td>{{ $detail->request_type }}</td>
                        <td>{{ $detail->plate_number ?? '-' }}</td>
                        <td>{{ $detail->user->name ?? 'غير محدد' }}</td>
                        <td>{{ \Carbon\Carbon::parse($detail->date)->translatedFormat('d/m/Y') }}</td>
                        <td>
                            <span class="badge {{ $detail->status == 'تم التسليم' ? 'bg-success' : 'bg-danger' }}">
                                {{ $detail->status }}
                            </span>
                        </td>
                        <td>{{ $detail->category }}</td>
                        <td>
                            <a href="{{ route('details.show',$detail->id) }}" class="btn btn-sm" style="background-color:#17a2b8; color:#fff;">عرض</a>
                            <a href="{{ route('details.edit',$detail->id) }}" class="btn btn-sm" style="background-color:#ffc107; color:#002b29;">تعديل</a>
                            <form action="{{ route('details.destroy',$detail->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm" style="background-color:#dc3545; color:#fff;">حذف</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">لا توجد بيانات</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- روابط الصفحات --}}
    @if ($details->hasPages())
        <div class="pagination-wrapper text-center">
            {{ $details->appends(request()->except('page'))->links() }}
        </div>
    @endif
</div>
@endsection
