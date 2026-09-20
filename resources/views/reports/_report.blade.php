{{-- Renders one ReportService array on screen. Expects $report. --}}
@php
    $fmt = fn ($value, $type) => \App\Services\ReportService::formatValue($value, $type);
    $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
@endphp

<div class="{{ $card }} p-5">
    <h2 class="text-lg font-semibold">{{ $report['title'] }}</h2>
    <p class="text-sm text-woku-muted mb-4">{{ $report['subtitle'] }}</p>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        @foreach ($report['summary'] as [$label, $value, $type])
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">{{ $label }}</p>
                <p class="text-lg font-semibold mt-0.5">{{ $fmt($value, $type) }}</p>
            </div>
        @endforeach
    </div>

    @foreach ($report['tables'] as $table)
        <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-2">{{ $table['title'] }}</p>
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                        @foreach ($table['columns'] as [$colLabel, $colType])
                            <th class="py-2 pr-4 font-medium {{ $colType === 'text' ? '' : 'text-right' }}">{{ $colLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table['rows'] as $row)
                        <tr class="border-b border-black/5 dark:border-white/5">
                            @foreach ($row as $i => $cell)
                                <td class="py-2 pr-4 {{ $table['columns'][$i][1] === 'text' ? '' : 'text-right' }}">{{ $fmt($cell, $table['columns'][$i][1]) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($table['columns']) }}" class="py-4 text-center text-woku-muted">No data for this period.</td>
                        </tr>
                    @endforelse

                    @if (! empty($table['footer']) && count($table['rows']) > 0)
                        <tr class="font-semibold">
                            @foreach ($table['footer'] as $i => $cell)
                                <td class="py-2 pr-4 {{ $table['columns'][$i][1] === 'text' ? '' : 'text-right' }}">{{ $fmt($cell, $table['columns'][$i][1]) }}</td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endforeach

    @foreach ($report['notes'] as $note)
        <p class="text-xs text-woku-muted">{{ $note }}</p>
    @endforeach
</div>
