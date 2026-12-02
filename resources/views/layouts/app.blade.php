<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#073f3b">
    <script src="{{ asset('js/theme.js') }}?v=4"></script>
    <title>@yield('title', 'نظام العائديات') | سجل المركبات</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/workspace.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('css/themes.css') }}?v=4">
    <script src="{{ asset('js/app.js') }}?v=2" defer></script>
</head>
<body class="{{ auth()->check() ? 'workspace' : 'guest' }}">
    <a href="#main" class="skip-link">انتقل إلى المحتوى</a>
    @auth
        <button class="nav-shade" data-nav-close aria-label="إغلاق القائمة" tabindex="-1"></button>
        <aside class="sidebar" id="main-navigation">
            <button type="button" class="sidebar-close" data-nav-close aria-label="إغلاق القائمة">×</button>
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark"><x-icon name="car" /></span>
                <span>العائديات<small>إدارة سجلات المركبات</small></span>
            </a>
            <nav aria-label="التنقل الرئيسي" class="side-navigation">
                <div class="nav-section-label">مساحة العمل</div>
                @foreach([
                    ['dashboard', 'لوحة المتابعة', 'grid'],
                    ['details.create', 'إضافة عائدية', 'plus'],
                    ['details.my', 'عائدياتي', 'records'],
                ] as [$route, $label, $icon])
                    <a class="side-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                @endforeach
                @if(auth()->user()->role === 'admin')
                    <div class="nav-section-label">الإدارة والمتابعة</div>
                    @foreach([
                        ['details.index', 'جميع العائديات', 'records', 'details.index|details.show|details.edit'],
                        ['reports.daily', 'إنجاز الموظفين والتقارير', 'chart', 'reports.*'],
                        ['employees.index', 'الموظفون والصلاحيات', 'users', 'employees.*'],
                        ['activities.index', 'سجل النشاط', 'history', 'activities.*'],
                        ['details.archive', 'أرشيف العائديات', 'archive', 'details.archive'],
                        ['backups.index', 'النسخ الاحتياطي', 'backup', 'backups.*'],
                    ] as [$route, $label, $icon, $patterns])
                        @php($active = request()->routeIs(...explode('|', $patterns)))
                        <a class="side-link {{ $active ? 'active' : '' }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                    @endforeach
                @endif
            </nav>
            <div class="sidebar-bottom"><span class="online-dot"></span> مساحة عمل محلية<small>كل سجل محفوظ باسم الموظف المسؤول</small></div>
        </aside>
    @endauth
    <div class="workspace-content">
        <header class="topbar">
            <div class="nav-shell">
                @auth
                    <button type="button" class="menu-toggle" data-nav-toggle aria-controls="main-navigation" aria-expanded="false" aria-label="فتح القائمة"><x-icon name="menu" /></button>
                    <div class="header-location"><span>سجل المركبات</span><strong>@yield('title', 'نظام العائديات')</strong></div>
                    <div class="header-date"><x-icon name="clock" />{{ now()->format('Y/m/d') }}</div>
                    <x-theme-toggle />
                    <div class="account">
                        <a class="user-chip" href="{{ route('account.password') }}" title="تغيير كلمة المرور"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ auth()->user()->name }}<small>{{ auth()->user()->role === 'admin' ? 'مدير النظام' : 'موظف التسجيل' }}</small></span></a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout" type="submit" aria-label="تسجيل الخروج"><x-icon name="logout" /></button></form>
                    </div>
                @else
                    <a class="brand" href="{{ route('home') }}"><span class="brand-mark"><x-icon name="car" /></span><span>نظام العائديات<small>إدارة سجلات المركبات</small></span></a>
                    <span class="guest-caption">تنظيم أدق. متابعة أوضح.</span>
                    <x-theme-toggle />
                @endauth
            </div>
        </header>
        <main class="page-shell" id="main">
            @if(session('success'))<div class="alert alert-success" role="status"><x-icon name="check" />{{ session('success') }}</div>@endif
            @if(session('status'))<div class="alert alert-success" role="status">{{ __(session('status')) }}</div>@endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><strong>يرجى تصحيح البيانات التالية:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </main>
        <footer class="footer">العائديات · مساحة واحدة للتسجيل والمتابعة وحفظ السجلات</footer>
    </div>
    @yield('scripts')
</body>
</html>
