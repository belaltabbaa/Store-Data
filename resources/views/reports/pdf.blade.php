<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <title>تقرير {{ $type }}</title>
    <style>
        body {
            font-family: "dejavusans", sans-serif;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table,
        th,
        td {
            border: 1px solid #333;
        }

        th,
        td {
            padding: 5px;
            text-align: center;
        }

        th {
            background-color: #02514D;
            color: #ffd369;
        }

        tr:nth-child(even) td {
            background-color: #f0f0f0;
        }

        .total-row td {
            background-color: #014642;
            color: #ffffff;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h3 style="text-align:center;">تقرير {{ ucfirst($type) }}</h3>
    <p style="text-align:center;">من {{ $start->format('Y-m-d') }} إلى {{ $end->format('Y-m-d') }}</p>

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
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['sender'] }}</td>
                <td>{{ $row['plate_number'] ?? '-' }}</td>
                <td>{{ $row['request_type'] }}</td>
                <!-- تعديل: عرض اسم الموظف فقط -->
                <td>
                    {{ is_object($row['user']) ? ($row['user']->name ?? 'غير محدد') : ($row['user'] ?? 'غير محدد') }}
                </td>
                <td>{{ $row['status'] }}</td>
                <td>{{ $row['category'] }}</td>
                <td>{{ $row['notes'] ?? '-' }}</td>
            </tr>
            @endforeach

            <!-- الإجمالي حسب نوع العائدية -->
            @if(!empty($totalByType))
            <tr>
                <td colspan="7">إجمالي العائدات حسب النوع</td>
                <td>
                    @foreach($totalByType as $t)
                    {{ $t['type'] }}: {{ $t['count'] }}<br>
                    @endforeach
                </td>
            </tr>
            @endif
        </tbody>
    </table>
</body>

</html>