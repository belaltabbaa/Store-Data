<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <title>تقرير {{ $type }}</title>
    <style>
        body {
            font-family: "dejavusans", sans-serif;
            direction: rtl;
            /* يجعل النص من اليمين إلى اليسار */
            text-align: center;
            margin: 20px;
            background-color: #f9f9f9;
        }

        h2 {
            margin-bottom: 10px;
            color: #02514D;
        }

        p {
            margin-bottom: 20px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            /* يجعل كل الأعمدة بنفس العرض نسبيًا */
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            font-size: 14px;
        }

        th,
        td {
            border: 1px solid #333;
            padding: 10px 5px;
            word-wrap: break-word;
            /* يضمن عدم تجاوز النص */
            text-align: center;
        }

        th {
            background-color: #02514D;
            color: #FFD369;
            font-weight: bold;
        }

        tr:nth-child(even) td {
            background-color: #f0f0f0;
        }

        tr:hover td {
            background-color: #e0f7f5;
        }

        /* صف الإجمالي يصبح متناسق مثل باقي الجدول */
        .total-row td {
            background-color: inherit;
            /* لون الصف الطبيعي */
            color: #333;
            /* نفس لون النص العادي */
            font-weight: bold;
            /* يظل الخط عريض للتمييز */
        }
    </style>
</head>

<body>
    <h2>تقرير {{ $type_label }}</h2>

    <p>من {{ $start->format('Y-m-d') }} إلى {{ $end->format('Y-m-d') }}</p>

    <table>
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>الجهة المرسلة</th>
                <th>رقم اللوحة</th>
                <th>نوع العائدية</th>
                <th>الموظف</th>
                <th>الحالة</th>
                <th>التصنيف</th>
                <th>ملاحظات</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
            <tr>
                @foreach($row as $value)
                <td>{{ $value ?? '-' }}</td>
                @endforeach
            </tr>
            @endforeach

            <!-- الإجمالي حسب النوع -->
            <tr class="total-row">
                <td colspan="7">إجمالي العائدات حسب النوع</td>
                <td>{{ implode(', ', $totalByType->map(fn($t) => "{$t['type']}: {$t['count']}")->toArray()) }}</td>
            </tr>
        </tbody>
    </table>
</body>

</html>