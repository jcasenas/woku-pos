{{-- Renders one ReportService array on screen. Expects $report. --}}
@php
    $fmt = fn ($value, $type) => \App\Services\ReportService::formatValue($value, $type);
    $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
@endphp

{{-- ============================================================
     REPORT HEADER + SUMMARY
     ============================================================ --}}
<div class="{{ $card }} overflow-hidden mb-5">

    {{-- Report title — band sits darker than the page, above the white card body. --}}
    <div class="px-5 py-4 bg-woku-band dark:bg-woku-band-dark border-b border-woku-border dark:border-woku-border-dark">
        <h2 class="text-lg font-semibold">{{ $report['title'] }}</h2>
        <p class="text-sm text-woku-ink/70 dark:text-white/70 mt-0.5">{{ $report['subtitle'] }}</p>
    </div>

    {{-- Summary tiles — label left, value right, matching the KPI cards
         on the dashboard and the stat cards on the Audit page. The label
         truncates if space gets tight so the value never gets squeezed. --}}
    <div class="p-5">
        <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide mb-3">Summary</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach ($report['summary'] as [$label, $value, $type])
                <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs font-semibold text-woku-ink/80 dark:text-white/70 uppercase tracking-wide min-w-0 truncate">{{ $label }}</p>
                        <p class="text-lg font-semibold tabular-nums text-right shrink-0">{{ $fmt($value, $type) }}</p>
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

        {{-- Table title — same band treatment as the report header. --}}
        <div class="px-5 py-3 bg-woku-band dark:bg-woku-band-dark border-b border-woku-border dark:border-woku-border-dark">
            <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">{{ $table['title'] }}</p>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/10 dark:border-white/10">
                        @foreach ($table['columns'] as [$colLabel, $colType])
                            <th class="px-5 py-2.5 font-medium {{ $colType === 'text' ? '' : 'text-right' }}">{{ $colLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table['rows'] as $row)
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                            @foreach ($row as $i => $cell)
                                <td class="px-5 py-2.5 {{ $table['columns'][$i][1] === 'text' ? '' : 'text-right' }}">{{ $fmt($cell, $table['columns'][$i][1]) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($table['columns']) }}" class="px-5 py-6 text-center text-woku-muted">No data for this period.</td>
                        </tr>
                    @endforelse

                    @if (! empty($table['footer']) && count($table['rows']) > 0)
                        <tr class="font-semibold bg-woku-bg/40 dark:bg-white/[0.04] border-t-2 border-black/15 dark:border-white/20">
                            @foreach ($table['footer'] as $i => $cell)
                                <td class="px-5 py-3 {{ $table['columns'][$i][1] === 'text' ? '' : 'text-right' }}">{{ $fmt($cell, $table['columns'][$i][1]) }}</td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endforeach

{{-- ============================================================
     NOTES (separate card, only if present)
     ============================================================ --}}
@if (! empty($report['notes']))
    <div class="{{ $card }} p-5 mt-5">
        <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide mb-2">Notes</p>
        <ul class="text-xs text-woku-muted space-y-1">
            @foreach ($report['notes'] as $note)
                <li>&middot; {{ $note }}</li>
            @endforeach
        </ul>
    </div>
@endif