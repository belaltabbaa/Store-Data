@extends('layouts.app')
@section('title', 'النسخ الاحتياطي')
@section('content')
<div class="page-heading"><div><div class="eyebrow">حفظ بيانات العمل</div><h1>النسخ الاحتياطي</h1><p class="muted">نسخة من حسابات الموظفين والعائديات، بما فيها الأرشيف، وسجل التغييرات.</p></div><form method="POST" action="{{ route('backups.store') }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="backup" />إنشاء نسخة الآن</button></form></div>
<div class="backup-intro panel"><span class="backup-icon"><x-icon name="backup" /></span><div><h2>احتفظ بنسخة خارج هذا الجهاز</h2><p class="muted">النسخ محفوظة في مساحة خاصة متاحة للمدير فقط. نزّل النسخة واحتفظ بها بمكان آمن، لأنها تتضمن بيانات العمل والحسابات.</p></div></div>
<section class="panel table-panel"><div class="table-top"><h2>النسخ المتاحة</h2><span class="pill">{{ count($backups) }} نسخة</span></div><div class="table-scroll"><table><thead><tr><th>اسم النسخة</th><th>تاريخ الإنشاء</th><th>الحجم</th><th>تنزيل</th></tr></thead><tbody>
@forelse($backups as $backup)
    <tr><td class="backup-filename" dir="ltr">{{ $backup['filename'] }}</td><td>{{ \Carbon\Carbon::createFromTimestamp($backup['created_at'])->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</td><td dir="ltr">{{ number_format($backup['size'] / 1024, 1) }} KB</td><td><a class="btn btn-secondary btn-small" href="{{ route('backups.download', $backup['filename']) }}">تنزيل JSON</a></td></tr>
@empty
    <tr><td colspan="4"><div class="empty"><span class="empty-icon"><x-icon name="backup" /></span><strong>لم تُنشأ نسخة بعد</strong>أنشئ أول نسخة احتياطية لحفظ بيانات البرنامج.</div></td></tr>
@endforelse
</tbody></table></div></section>
<section class="panel"><h2>استعادة نسخة احتياطية</h2><p class="muted">تتم الاستعادة على قاعدة فارغة بعد تجهيز البرنامج، حتى تبقى بياناتك الحالية محفوظة. تُستعاد الحسابات بكلمات المرور نفسها الموجودة وقت النسخ.</p><code class="command-example" dir="ltr">php artisan backup:restore "path/to/backup.json"</code><p class="help">طريقة نقل البرنامج والاستعادة موضحة في ملف README المرفق بالمشروع.</p></section>
@endsection
