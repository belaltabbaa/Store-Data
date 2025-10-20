<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title','نظام العائديات')</title>
    
    <!-- منع التخزين المؤقت للصفحات -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #002b29;
            font-family: "Tajawal", "Cairo", sans-serif;
            color: #f6f2d4;
        }

        /* Navbar */
        .navbar {
            background-color: #013432 !important;
        }

        .navbar .navbar-brand {
            color: #ffd369 !important;
        }

        .navbar .btn-light {
            background-color: #ffd369 !important;
            color: #013432 !important;
            font-weight: 600;
        }

        .navbar .btn-outline-light {
            border-color: #ffd369 !important;
            color: #ffd369 !important;
        }

        .navbar .btn-outline-light:hover {
            background-color: #ffd369 !important;
            color: #013432 !important;
        }

        /* Alerts */
        .alert-success {
            background-color: #28a745;
            color: #fff;
            border: none;
        }

        .container.py-4 {
            margin-top: 20px;
        }

        /* Links */
        a {
            color: #ffd369;
            text-decoration: none;
        }

        a:hover {
            color: #ffc107;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold fs-4">نظام العائديات</a>
            <div class="d-flex align-items-center">
                @auth
                <span class="text-light me-3">مرحبا {{ auth()->user()->name }}</span>

                <form method="POST" action="{{ route('logout') }}" class="me-3">
                    @csrf
                    <button class="btn btn-outline-light">تسجيل الخروج</button>
                </form>

                {{-- زر إضافة عائدية لجميع المستخدمين --}}
                <a class="btn btn-light me-2" href="{{ route('details.create') }}">➕ إضافة عائدية</a>

                {{-- زر عرض عائديات الموظف فقط (غير الأدمن) --}}
                @if(auth()->user()->role !== 'admin')
                <a class="btn btn-light me-2" href="{{ route('details.my') }}">📋 عرض عائدياتك</a>
                @endif

                {{-- أزرار تظهر فقط للأدمن --}}
                @if(auth()->user()->role === 'admin')
                <a class="btn btn-light me-2" href="{{ route('details.index') }}">📋 جميع العائدات</a>
                <!-- <a class="btn btn-outline-light me-2" href="{{ route('reports.monthly') }}">📊 التقارير الشهرية</a> -->
                @endif
                @endauth
            </div>
        </div>
    </nav>

    <div class="container py-4">
        {{-- رسائل النجاح --}}
        @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- منع الرجوع للصفحة بعد تسجيل الخروج -->
    <script>
        window.addEventListener('pageshow', function(event) {
            if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
                window.location.reload();
            }
        });
    </script>

    @yield('scripts')
</body>

</html>
