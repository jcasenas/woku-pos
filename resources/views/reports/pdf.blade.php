<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        /* DejaVu Sans ships with Dompdf and has the peso sign; the default fonts do not */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #201F1C; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 13px; margin: 14px 0 2px; }
        h3 { font-size: 10px; margin: 14px 0 4px; text-transform: uppercase; color: #6B6963; }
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
    </style>
</head>
<body>
    <h1>Woku Asian Food</h1>

    <h2>{{ $report['title'] }}</h2>
    <div class="muted">{{ $report['subtitle'] }}</div>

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

    {{-- Generated by is a footer, not a header — it describes the file,
         not the report. --}}
    <div class="footer">
        <div class="muted">Generated by {{ $generatedBy }} on {{ $generatedAt->format('M j, Y g:i A') }}</div>
    </div>
</body>
</html>