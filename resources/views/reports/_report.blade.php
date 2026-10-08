{{-- Renders one ReportService array on screen. Expects $report. --}}
@php
    $fmt = fn ($value, $type) => \App\Services\ReportService::formatValue($value, $type);

    // Card outline: slightly darker border in light mode so bands read
    // as distinct panels even when their fills are close in value.
    // Dark mode keeps the softer border since luminance already
    // separates the regions there.
    $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';
@endphp

{{-- ============================================================
     REPORT HEADER + SUMMARY
     ============================================================ --}}
<div class="{{ $card }} overflow-hidden mb-5">

    {{-- Report title — light grey band, matching the table title band
         below. Bottom border is darker than the band fill so the
         boundary is visible in light mode. --}}
    <div class="px-4 sm:px-5 py-4 bg-woku-band dark:bg-woku-band-dark border-b border-black/[0.08] dark:border-woku-border-dark">
        <h2 class="text-lg font-semibold text-woku-ink dark:text-white">{{ $report['title'] }}</h2>
        <p class="text-sm text-woku-ink/70 dark:text-white/70 mt-0.5">{{ $report['subtitle'] }}</p>
    </div>

    {{-- Summary tiles. Each tile carries a thin outline so the grid
         reads as a set of distinct panels rather than a wash of grey. --}}
    <div class="p-4 sm:p-5">
        <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide mb-3">Summary</p>
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));">
            @foreach ($report['summary'] as [$label, $value, $type])
                <div class="rounded-xl bg-woku-bg dark:bg-white/5 border border-black/[0.06] dark:border-transparent px-3 sm:px-4 py-3">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-3">
                        <p class="text-xs font-semibold text-woku-ink/80 dark:text-white/70 uppercase tracking-wide min-w-0 break-words">{{ $label }}</p>
                        <p class="text-lg font-semibold tabular-nums sm:text-right shrink-0">{{ $fmt($value, $type) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ============================================================
     ONE CARD PER TABLE
     ============================================================ --}}
@foreach ($report['tables'] as $table)
    <div class="{{ $card }} overflow-hidden mb-5 last:mb-0">

        {{-- Table title — same band and border treatment as the report
             header, so both read as level-1 bands. Position and content
             differentiate them. --}}
        <div class="px-4 sm:px-5 py-3 bg-woku-band dark:bg-woku-band-dark border-b border-black/[0.08] dark:border-woku-border-dark">
            <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">{{ $table['title'] }}</p>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/10 dark:border-white/10">
                        @foreach ($table['columns'] as [$colLabel, $colType])
                            <th class="px-3 sm:px-5 py-2.5 font-medium whitespace-nowrap {{ in_array($colType, ['text', 'menu']) ? '' : 'text-right' }}">{{ $colLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table['rows'] as $row)
                        @php
                            // A row is a heading if its first cell starts with
                            // the sentinel prefix. Headings render as a
                            // full-width banner across every column, used to
                            // visually split categories inside a single day's
                            // inventory table.
                            $isHeading = is_string($row[0] ?? null) && str_starts_with($row[0], '__heading__');
                        @endphp

                        @if ($isHeading)
                            {{-- Category heading. Top and bottom borders so it
                                 reads as its own strip, distinct from both the
                                 column header row above and the data rows below. --}}
                            <tr class="bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5">
                                <td colspan="{{ count($table['columns']) }}"
                                    class="px-3 sm:px-5 py-2 text-xs font-semibold text-woku-muted uppercase tracking-wide">
                                    {{ substr($row[0], strlen('__heading__')) }}
                                </td>
                            </tr>
                        @else
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                                @foreach ($row as $i => $cell)
                                    @php $colType = $table['columns'][$i][1]; @endphp
                                    <td class="px-3 sm:px-5 py-2.5 align-top {{ in_array($colType, ['text', 'menu']) ? '' : 'text-right whitespace-nowrap' }}">
                                        @if ($colType === 'menu')
                                            {{-- Two-tier menu cell: base name prominent,
                                                 topping detail in parentheses, smaller and
                                                 muted. Empties when no toppings were added,
                                                 so plain cups / sodas / cans render as just
                                                 the item name with no trailing noise. --}}
                                            <span class="font-medium">{{ $cell['name'] ?? '' }}</span>
                                            @if (! empty($cell['toppings']))
                                                <span class="text-xs text-woku-muted">
                                                    (with {{ count($cell['toppings']) === 1
                                                        ? $cell['toppings'][0]
                                                        : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings']) }})
                                                </span>
                                            @endif
                                        @else
                                            {{ $fmt($cell, $colType) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ count($table['columns']) }}" class="px-3 sm:px-5 py-6 text-center text-woku-muted">No data for this period.</td>
                        </tr>
                    @endforelse

                    @if (! empty($table['footer']) && count($table['rows']) > 0)
                        <tr class="font-semibold bg-woku-bg/40 dark:bg-white/[0.04] border-t-2 border-black/15 dark:border-white/20">
                            @foreach ($table['footer'] as $i => $cell)
                                @php $colType = $table['columns'][$i][1]; @endphp
                                <td class="px-3 sm:px-5 py-3 align-top {{ in_array($colType, ['text', 'menu']) ? '' : 'text-right whitespace-nowrap' }}">
                                    @if ($colType === 'menu')
                                        <span class="font-medium">{{ is_array($cell) ? ($cell['name'] ?? '') : $cell }}</span>
                                        @if (is_array($cell) && ! empty($cell['toppings']))
                                            <span class="text-xs text-woku-muted">
                                                (with {{ count($cell['toppings']) === 1
                                                    ? $cell['toppings'][0]
                                                    : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings']) }})
                                            </span>
                                        @endif
                                    @else
                                        {{ $fmt($cell, $colType) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endforeach