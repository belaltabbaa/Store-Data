@extends('layouts.app')

@section('title','التقرير اليومي')

@section('content')
<div class="card">
  <div class="card-body">
    <h5>تقرير اليوم: {{ $date }}</h5>
    <table class="table table-bordered">
      <thead>
        <tr><th>نوع العائدية</th><th>عدد</th></tr>
      </thead>
      <tbody>
        @forelse($grouped as $row)
          <tr>
            <td>{{ $row->request_type }}</td>
            <td>{{ $row->total }}</td>
          </tr>
        @empty
          <tr><td colspan="2">لا توجد بيانات لهذا اليوم</td></tr>
        @endforelse
        <tr class="fw-bold"><td>المجموع</td><td>{{ $total }}</td></tr>
      </tbody>
    </table>
  </div>
</div>
@endsection
