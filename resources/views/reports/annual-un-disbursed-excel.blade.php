<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>استمارات لدى إدارة التوريدات حتى {{ $now->format('d/m/Y') }}</title>
    <style>
        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            direction: rtl;
            background-color: #ffffff;
            margin: 20px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            text-align: center;
            color: #1e293b;
        }

        /* العنوان الرئيسي */
        .main-title {
            font-size: 18pt;
            font-weight: bold;
            text-align: center;
            padding: 15px;
            background-color: #ffffff;
            border: none;
        }

        /* ترويسات الجدول الأول */
        .header-top {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 12pt;
            padding: 12px;
            border: 1px solid #cbd5e1;
        }

        .header-sub {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 11pt;
            padding: 10px;
            border: 1px solid #cbd5e1;
        }

        /* خلايا البيانات */
        td {
            padding: 10px 8px;
            font-size: 11pt;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        /* تظليل الصفوف المتبادلة (Zebra Striping) */
        .row-even {
            background-color: #f8fafc;
        }

        .row-odd {
            background-color: #ffffff;
        }

        /* النصوص العريضة (الأشهر والإجماليات) */
        .bold-cell {
            font-weight: bold;
        }

        /* صف الإجمالي النهائي */
        .total-row {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 11.5pt;
            border-top: 2px solid #cbd5e1;
        }

        /* تنسيق الأرقام لتظهر بشكل صحيح في Excel */
        .num {
            mso-number-format: "\#\,\#\#0\.00";
        }

        /* جدول الملخص السفلي */
        .summary-table {
            width: 75%;
            margin: 30px auto;
        }

        .summary-label {
            font-weight: bold;
            font-size: 12pt;
            padding: 12px 20px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .summary-value {
            font-weight: bold;
            font-size: 12pt;
            padding: 12px 20px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .summary-total-row td {
            background-color: #f1f5f9;
            font-size: 14pt;
            font-weight: bold;
            padding: 14px 20px;
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>
@php
    $fmt = static function ($value): string {
        $value = (float) $value;
        return $value > 0 ? number_format($value, 2) : '-';
    };

    $totalCols = 1;
    foreach ($typeGroups as $tgData) {
        $totalCols += count($tgData['users']) + 1;
    }
@endphp

    <!-- الجدول الرئيسي -->
    <table>
        <!-- صف العنوان -->
        <tr>
            <th colspan="{{ $totalCols }}" class="main-title">استمارات لدى إدارة التوريدات حتى {{ $now->format('d/m/Y') }}</th>
        </tr>
        <tr>
            <td colspan="{{ $totalCols }}" style="border: none; height: 10px;"></td>
        </tr>

        <!-- الصف الأول من الترويسة (الأقسام المدمجة) -->
        <thead>
            <tr>
                <th class="header-top" style="width: 12%;"></th>
                @foreach ($typeGroups as $tgData)
                    <th colspan="{{ count($tgData['users']) + 1 }}" class="header-top">{{ $tgData['label'] }}</th>
                @endforeach
            </tr>
            <!-- الصف الثاني من الترويسة (أسماء الموظفين والإجماليات) -->
            <tr>
                <th class="header-sub">الشهر</th>
                @foreach ($typeGroups as $tgData)
                    @foreach ($tgData['users'] as $userName)
                        <th class="header-sub">{{ $userName }}</th>
                    @endforeach
                    <th class="header-sub">إجمالي الشهر</th>
                @endforeach
            </tr>
        </thead>

        <!-- بيانات الأشهر -->
        <tbody>
            @foreach ($monthOrder as $mk => $ml)
                @php $rowClass = $loop->iteration % 2 ? 'row-even' : 'row-odd'; @endphp
                <tr class="{{ $rowClass }}">
                    <td class="bold-cell">{{ $ml }}</td>
                    @foreach ($typeGroups as $tgKey => $tgData)
                        @foreach ($tgData['users'] as $userName)
                            @php $val = $cells[$mk][$tgKey][$userName] ?? 0; @endphp
                            <td class="{{ $val ? 'num' : '' }}">{{ $fmt($val) }}</td>
                        @endforeach
                        @php
                            $sub = 0;
                            foreach ($tgData['users'] as $u) {
                                $sub += $cells[$mk][$tgKey][$u] ?? 0;
                            }
                        @endphp
                        <td class="bold-cell {{ $sub ? 'num' : '' }}">{{ $fmt($sub) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>

        <!-- صف الإجمالي -->
        <tfoot>
            <tr class="total-row">
                <td>الإجمالي</td>
                @foreach ($typeGroups as $tgKey => $tgData)
                    @foreach ($tgData['users'] as $userName)
                        @php
                            $colTotal = 0;
                            foreach ($monthOrder as $mk2 => $_) {
                                $colTotal += $cells[$mk2][$tgKey][$userName] ?? 0;
                            }
                        @endphp
                        <td class="num">{{ $fmt($colTotal) }}</td>
                    @endforeach
                    <td class="num">{{ $fmt($categoryTotals[$tgKey] ?? 0) }}</td>
                @endforeach
            </tr>
        </tfoot>
    </table>

    <!-- مسافة فاصلة -->
    <br><br>

    <!-- جدول الملخص السفلي -->
    <table class="summary-table">
        @foreach ($typeGroups as $tgKey => $tgData)
            <tr>
                @if ($loop->iteration % 2 === 0)
                    <td colspan="3" class="summary-label" style="background-color: #ffffff;">{{ $tgData['label'] }}</td>
                    <td colspan="3" class="summary-value num" style="background-color: #ffffff;">{{ $fmt($categoryTotals[$tgKey] ?? 0) }}</td>
                @else
                    <td colspan="3" class="summary-label">{{ $tgData['label'] }}</td>
                    <td colspan="3" class="summary-value num">{{ $fmt($categoryTotals[$tgKey] ?? 0) }}</td>
                @endif
            </tr>
        @endforeach
        <tr class="summary-total-row">
            <td colspan="3">الإجمالي</td>
            <td colspan="3" class="num">{{ $fmt($grandTotal) }}</td>
        </tr>
    </table>

</body>
</html>
