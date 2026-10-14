<x-app-layout>
    <x-slot name="header">System</x-slot>

    @php
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $row = 'flex items-center justify-between py-2 border-b border-black/5 dark:border-white/5 last:border-0';
        $kbd = 'font-mono text-xs px-1.5 py-0.5 rounded bg-woku-bg dark:bg-white/5';
    @endphp

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 border border-red-200 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-300 rounded-lg px-4 py-2.5">{{ $errors->first() }}</div>
    @endif

    <div class="space-y-5">

        {{-- Application --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Application</p>
            <div class="text-sm">
                <div class="{{ $row }}"><span class="text-woku-muted">Name</span><span class="font-medium">{{ $app['name'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">Environment</span><span class="font-medium">{{ $app['env'] }}</span></div>
                <div class="{{ $row }}">
                    <span class="text-woku-muted">Debug mode</span>
                    @if ($app['debug'])
                        <span class="woku-badge-danger">On</span>
                    @else
                        <span class="woku-badge-ok">Off</span>
                    @endif
                </div>
                <div class="{{ $row }}"><span class="text-woku-muted">Timezone</span><span class="font-medium">{{ $app['timezone'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">URL</span><span class="font-mono text-xs">{{ $app['url'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">PHP</span><span class="font-medium">{{ $app['php'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">Laravel</span><span class="font-medium">{{ $app['laravel'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">DB driver</span><span class="font-medium">{{ $app['db_driver'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">Cache driver</span><span class="font-medium">{{ $app['cache_driver'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">Queue driver</span><span class="font-medium">{{ $app['queue_driver'] }}</span></div>
                <div class="{{ $row }}"><span class="text-woku-muted">Session driver</span><span class="font-medium">{{ $app['session_driver'] }}</span></div>
            </div>
        </div>

        {{-- Health --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Health</p>
            <div class="text-sm space-y-2">
                @foreach ($health as $h)
                    <div class="flex items-center gap-3">
                        @if ($h['ok'])
                            <span class="shrink-0 w-2 h-2 rounded-full bg-emerald-500"></span>
                        @else
                            <span class="shrink-0 w-2 h-2 rounded-full bg-woku-red"></span>
                        @endif
                        <span class="flex-1">{{ $h['label'] }}</span>
                        @if (! $h['ok'] && $h['detail'])
                            <span class="text-xs text-woku-red font-mono">{{ $h['detail'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Database --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Database</p>
            @if (isset($database['error']))
                <p class="text-sm text-woku-red font-mono">{{ $database['error'] }}</p>
            @else
                <div class="text-sm">
                    @foreach ($database['tables'] as $table => $count)
                        <div class="{{ $row }}"><span class="text-woku-muted font-mono text-xs">{{ $table }}</span><span class="font-medium tabular-nums">{{ number_format($count) }} rows</span></div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Storage --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Storage</p>
            @if (isset($storage['error']))
                <p class="text-sm text-woku-red font-mono">{{ $storage['error'] }}</p>
            @else
                <div class="text-sm">
                    <div class="{{ $row }}"><span class="text-woku-muted">Disk</span><span class="font-medium">{{ $storage['disk'] }}</span></div>
                    <div class="{{ $row }}"><span class="text-woku-muted">Files</span><span class="font-medium tabular-nums">{{ $storage['files'] }}</span></div>
                    <div class="{{ $row }}"><span class="text-woku-muted">Log size</span><span class="font-medium tabular-nums">{{ number_format($storage['log_size'] / 1024, 1) }} KB</span></div>
                </div>
            @endif
        </div>

        {{-- Sync --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Sync</p>
            @if (isset($sync['error']))
                <p class="text-sm text-woku-red font-mono">{{ $sync['error'] }}</p>
            @else
                <div class="text-sm">
                    <div class="{{ $row }}"><span class="text-woku-muted">Devices</span><span class="font-medium tabular-nums">{{ $sync['devices'] }} ({{ $sync['active_devices'] }} active)</span></div>
                    <div class="{{ $row }}"><span class="text-woku-muted">Pending notifications</span><span class="font-medium tabular-nums">{{ $sync['pending_notifications'] }}</span></div>
                    <div class="{{ $row }}"><span class="text-woku-muted">Unsynced users</span><span class="font-medium tabular-nums">{{ $sync['unsynced_users'] }}</span></div>
                    <div class="{{ $row }}"><span class="text-woku-muted">Unsynced orders</span><span class="font-medium tabular-nums">{{ $sync['unsynced_orders'] }}</span></div>
                </div>
            @endif
        </div>

        {{-- Danger zone / artisan commands --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Maintenance commands</p>
            <p class="text-sm text-woku-muted mb-3">
                These run artisan commands directly. Each is audit-logged.
            </p>
            <div class="flex flex-wrap gap-2">
                @foreach (['config:clear', 'config:cache', 'route:clear', 'route:cache', 'view:clear', 'view:cache', 'cache:clear'] as $cmd)
                    <form method="POST" action="{{ route('system.run', ['command' => $cmd]) }}"
                          onsubmit="return confirm('Run `php artisan {{ $cmd }}`?')">
                        @csrf
                        <button type="submit" class="woku-btn-neutral font-mono text-[11px]">{{ $cmd }}</button>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Recent audit --}}
        <div class="{{ $card }} p-5">
            <p class="{{ $label }}">Recent activity</p>
            <div class="text-sm space-y-2">
                @forelse ($recentAudit as $log)
                    <div class="flex items-start gap-3 py-2 border-b border-black/5 dark:border-white/5 last:border-0">
                        <span class="shrink-0 text-xs text-woku-muted w-20">{{ $log->created_at->format('M j g:iA') }}</span>
                        <span class="shrink-0 text-xs font-mono">{{ $log->action }}</span>
                        <span class="flex-1 text-xs text-woku-muted truncate">{{ $log->description }}</span>
                    </div>
                @empty
                    <p class="text-woku-muted">No activity yet.</p>
                @endforelse
            </div>
        </div>

    </div>
</x-app-layout>