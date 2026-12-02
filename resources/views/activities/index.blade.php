@extends('layouts.app')
@section('title', 'سجل النشاط')
@section('content')
<div class="page-heading"><div><div class="eyebrow">سجل المتابعة</div><h1>سجل النشاط</h1><p class="muted">اعرف من أضاف أو عدّل أو أرشف السجلات، وتابع التغييرات بالتاريخ والوقت.</p></div></div>
<form class="panel report-controls" method="GET"><div class="field"><label for="action">نوع النشاط</label><select name="action" id="action"><option value="">جميع النشاطات</option>@foreach(\App\Models\Activity::ACTIONS as $key => $label)<option value="{{ $key }}" @selected(request('action') === $key)>{{ $label }}</option>@endforeach</select></div><div class="field"><label for="user_id">الموظف الذي نفّذ الإجراء</label><select name="user_id" id="user_id"><option value="">جميع الموظفين</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string)request('user_id') === (string)$user->id)>{{ $user->name }}</option>@endforeach</select></div><button class="btn btn-primary" type="submit">تصفية</button><a class="btn btn-secondary" href="{{ route('activities.index') }}">مسح</a></form>
<section class="panel">@include('activities._timeline', ['items' => $activities, 'showChanges' => true])<div class="table-bottom">{{ $activities->links() }}</div></section>
@endsection
