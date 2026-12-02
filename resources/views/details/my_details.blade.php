@extends('layouts.app')
@section('title', 'عائدياتي')
@section('content')
<div class="page-heading"><div><div class="eyebrow">سجل الموظف</div><h1>عائدياتي</h1><p class="muted">جميع العائديات المسجّلة باسم {{ auth()->user()->name }}.</p></div><a class="btn btn-primary" href="{{ route('details.create') }}">+ إضافة عائدية</a></div>
@include('details._filters', ['filterRoute' => route('details.my')])
@include('details._table', ['tableTitle' => 'العائديات التي سجّلتها', 'isAdmin' => false])
@endsection
