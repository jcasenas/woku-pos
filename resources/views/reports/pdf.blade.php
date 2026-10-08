<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        /* DejaVu Sans ships with Dompdf and has the peso sign; the default fonts do not */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #201F1C; }
        h1 { font-size: 16px; margin: 0; }
        h3 { font-size: 10px; margin: 14px 0 4px; text-transform: uppercase; color: #1F1F1C; background: #E8E8EC; padding: 4px 6px; font-weight: bold; }
        .muted { color: #6B6963; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #F1F0EC; border-bottom: 1px solid #9A978F; padding: 4px 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 4px 6px; border-bottom: 1px solid #E5E3DD; }
        .r { text-align: right; }
        .total td { font-weight: bold; border-top: 1px solid #9A978F; }
        .summary td { border: none; padding: 3px 6px; }
        .summary .label { color: #6B6963; width: 22%; }
        .summary .value { font-weight: bold; width: 28%; }
        .footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #E5E3DD; }

        /* Menu cell — base name and parenthetical share the same face
           (DejaVu Sans). No font-weight overrides, no family changes:
           Dompdf doesn't ship a 600-weight DejaVu Sans, so font-weight
           600 triggers a fallback that visibly changes the glyphs.
           Distinction is muted grey and one point of size only. */
        .menu-detail { font-size: 9px; color: #6B6963; }

        /* Category heading inside an inventory table. Light band across
           the full width so the reader sees the category boundary
           without a separate sub-table. */
        .category-heading td {
            background: #F8F8F9;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #9A978F;
            padding: 3px 6px;
            border-bottom: 1px solid #E5E3DD;
        }
    </style>
</head>
<body>
    <h1>Woku Asian Food</h1>

    {{-- Report title block — light grey band matching the web view's
         table title and report header bands. Dark text on light. --}}
    <div style="background: #E8E8EC; padding: 8px 10px; margin: 8px 0;">
        <div style="font-size: 13px; font-weight: bold; color: #1F1F1C;">{{ $report['title'] }}</div>
        <div style="font-size: 9px; color: #6B6963; margin-top: 2px;">{{ $report['subtitle'] }}</div>
    </div>

    <h3>Summary</h3>
    <table class="summary">
        @foreach (array_chunk($report['summary'], 2) as $pair)
            <tr>
                @foreach ($pair as [$label, $value, $type])
                    <td class="label">{{ $label }}</td>
                    <td class="value">{{ \App\Services\ReportService::formatValue($value, $type) }}</td>
                @endforeach
                @if (count($pair) === 1)
                    <td></td><td></td>
                @endif
            </tr>
        @endforeach
    </table>

    @foreach ($report['tables'] as $table)
        <h3>{{ $table['title'] }}</h3>
        <table>
            <thead>
                <tr>
                    @foreach ($table['columns'] as [$colLabel, $colType])
                        <th class="{{ in_array($colType, ['text', 'menu']) ? '' : 'r' }}">{{ $colLabel }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($table['rows'] as $row)
                    @php
                        $isHeading = is_string($row[0] ?? null) && str_starts_with($row[0], '__heading__');
                    @endphp

                    @if ($isHeading)
                        <tr class="category-heading">
                            <td colspan="{{ count($table['columns']) }}">
                                {{ substr($row[0], strlen('__heading__')) }}
                            </td>
                        </tr>
                    @else
                        <tr>
                            @foreach ($row as $i => $cell)
                                @php $colType = $table['columns'][$i][1]; @endphp
                                <td class="{{ in_array($colType, ['text', 'menu']) ? '' : 'r' }}">
                                    @if ($colType === 'menu')
                                        {{ $cell['name'] ?? '' }}@if (! empty($cell['toppings']))<span class="menu-detail"> (with {{ count($cell['toppings']) === 1
                                                    ? $cell['toppings'][0]
                                                    : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings']) }})</span>@endif
                                    @else
                                        {{ \App\Services\ReportService::formatValue($cell, $colType) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ count($table['columns']) }}" class="muted">No data for this period.</td>
                    </tr>
                @endforelse

                @if (! empty($table['footer']) && count($table['rows']) > 0)
                    <tr class="total">
                        @foreach ($table['footer'] as $i => $cell)
                            @php $colType = $table['columns'][$i][1]; @endphp
                            <td class="{{ in_array($colType, ['text', 'menu']) ? '' : 'r' }}">
                                @if ($colType === 'menu')
                                    {{ is_array($cell) ? ($cell['name'] ?? '') : $cell }}@if (is_array($cell) && ! empty($cell['toppings']))<span class="menu-detail"> (with {{ count($cell['toppings']) === 1
                                                ? $cell['toppings'][0]
                                                : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings']) }})</span>@endif
                                @else
                                    {{ \App\Services\ReportService::formatValue($cell, $colType) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endif
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        <div class="muted">Generated by {{ $generatedBy }} on {{ $generatedAt->format('M j, Y g:i A') }}</div>
    </div>
</body>
</html>