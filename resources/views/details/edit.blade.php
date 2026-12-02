@extends('layouts.app')
@section('title', 'تعديل عائدية')
@section('content')
<div class="page-heading"><div><div class="eyebrow">متابعة السجلات</div><h1>تعديل العائدية #{{ $detail->id }}</h1><p class="muted">الموظف الذي سجّلها: {{ $detail->user?->name ?? 'غير محدد' }} · سيُسجّل التعديل باسمك.</p></div></div>
<section class="panel" style="max-width:900px"><form method="POST" action="{{ route('details.update', $detail) }}">@csrf @method('PUT') @include('details._form')<div class="form-footer"><a class="btn btn-secondary" href="{{ route('details.show', $detail) }}">إلغاء</a><button class="btn btn-primary" type="submit">حفظ التعديلات</button></div></form></section>
@endsection
