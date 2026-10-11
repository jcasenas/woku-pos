<x-app-layout>
    <x-slot name="header">Backups</x-slot>

    @php
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $actionBtn = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium transition';
    @endphp

    <div class="mb-5">
        <p class="text-sm text-woku-muted">
            A backup is a full snapshot of the database. Download the file and keep it
            somewhere safe off-site (a Google Drive folder, an external drive) in case the
            server ever has a bad day.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 border border-red-200 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-300 rounded-lg px-4 py-2.5">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('backups.store') }}">
            @csrf
            <button type="submit"
                    class="{{ $actionBtn }} bg-woku-red hover:bg-woku-red-dark text-white"
                    onclick="this.disabled=true;this.form.submit();">
                Create backup now
            </button>
        </form>
        <p class="text-xs text-woku-muted">
            Dumps are gzip-compressed <code class="font-mono">.sql.gz</code> files, importable
            through phpMyAdmin or the <code class="font-mono">mysql</code> CLI.
        </p>
    </div>

    <div class="{{ $card }} overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.04] border-b border-black/[0.08] dark:border-white/5">
                    <th class="px-4 py-3 font-medium">Filename</th>
                    <th class="px-4 py-3 font-medium text-right">Size</th>
                    <th class="px-4 py-3 font-medium hidden sm:table-cell">Created by</th>
                    <th class="px-4 py-3 font-medium">Created</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($backups as $backup)
                    <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                        <td class="px-4 py-3 font-mono text-xs">{{ $backup->filename }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $backup->humanSize() }}</td>
                        <td class="px-4 py-3 hidden sm:table-cell text-woku-muted">{{ $backup->createdBy?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-woku-muted whitespace-nowrap" title="{{ $backup->created_at->format('M j, Y g:i A') }}">
                            {{ $backup->created_at->diffForHumans() }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('backups.download', $backup) }}" class="woku-btn-neutral mr-1.5">Download</a>
                            <form method="POST" action="{{ route('backups.destroy', $backup) }}" class="inline"
                                  onsubmit="return confirm('Delete this backup? This cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="woku-btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-woku-muted">
                            No backups yet. Click <strong>Create backup now</strong> to make the first one.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($backups->hasPages())
        <div class="mt-4">
            {{ $backups->links() }}
        </div>
    @endif
</x-app-layout>