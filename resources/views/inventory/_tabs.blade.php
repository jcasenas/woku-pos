{{-- Switches between the two halves of Inventory --}}
<div class="flex gap-6 border-b border-black/5 dark:border-white/10 mb-8">
    @foreach (['inventory.index' => 'Ingredients', 'products.index' => 'Products'] as $routeName => $tabLabel)
        <a href="{{ route($routeName) }}"
           class="pb-2 -mb-px text-sm font-medium border-b-2 {{ request()->routeIs($routeName) ? 'border-woku-red text-woku-red' : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-woku-cream' }}">
            {{ $tabLabel }}
        </a>
    @endforeach
</div>
