<header class="sticky top-0 z-50 border-b border-shadow-700 bg-shadow-950/95 backdrop-blur">
    <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
        {{-- Logo --}}
        <a href="{{ route('home') }}"
            class="text-xl font-bold tracking-[0.2em] text-gold-300 transition hover:text-gold-200">
            SHADOWFALL
        </a>

        {{-- Main navigation --}}
        <div class="hidden items-center gap-8 md:flex">
            <a href="{{ route('home') }}" class="text-sm text-stone-300 hover:text-gold-300">
                Home
            </a>

            @auth
                <a href="{{ route('game.dashboard') }}" class="text-sm text-stone-300 transition hover:text-gold-300">
                    Dashboard
                </a>

                @php
                    $game = auth()->user()?->game;

                    $readyQuestCount = $game ? app(\App\Support\Game\ReadyQuestCount::class)->get($game) : 0;
                @endphp

                <a href="{{ route('game.tavern') }}" x-data="{ readyQuestCount: @js($readyQuestCount) }"
                    x-on:quest-count-updated.window="readyQuestCount = Number($event.detail.count)"
                    class="relative text-sm text-stone-300 transition hover:text-gold-300">
                    Tavern

                    <span x-show="readyQuestCount > 0" x-text="readyQuestCount" style="display: none;"
                        data-testid="tavern-ready-quests-count"
                        class="absolute -right-3 -top-2 inline-flex min-w-5 h-5 items-center justify-center rounded-full border border-amber-500/50 bg-amber-900/80 px-1.5 text-[10px] font-bold leading-none text-amber-200"></span>
                </a>

                <a href="{{ route('game.world-map') }}" class="text-sm text-stone-300 transition hover:text-gold-300">
                    World Map
                </a>

                <a href="{{ route('game.shop') }}" class="text-sm text-stone-300 transition hover:text-gold-300">
                    Shop
                </a>
            @endauth
        </div>

        {{-- Authentication links --}}
        <div class="flex items-center gap-3">
            @guest
                <a href="{{ route('login') }}"
                    class="rounded-lg px-4 py-2 text-sm font-medium text-stone-300 transition hover:text-gold-300"
                    wire:navigate>
                    Login
                </a>

                <a href="{{ route('register') }}"
                    class="rounded-lg bg-gold-400 px-4 py-2 text-sm font-semibold text-shadow-950 transition hover:bg-gold-300"
                    wire:navigate>
                    Register
                </a>
            @endguest

            @auth
                <a href="{{ route('game.dashboard') }}"
                    class="rounded-lg px-4 py-2 text-sm font-medium text-stone-300 transition hover:text-gold-300">
                    Dashboard
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit"
                        class="rounded-lg border border-shadow-700 px-4 py-2 text-sm font-medium text-stone-300 transition hover:border-red-400/50 hover:text-red-300">
                        Logout
                    </button>
                </form>
            @endauth
        </div>
    </nav>
</header>
