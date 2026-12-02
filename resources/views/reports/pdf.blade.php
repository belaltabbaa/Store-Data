<h1>تقرير العائديات {{ $type_label }}</h1>
<p>من {{ $start->format('Y/m/d') }} إلى {{ $end->format('Y/m/d') }}</p>
<p>الموظف: {{ $selectedEmployee?->name ?? 'جميع الموظفين' }}</p>
