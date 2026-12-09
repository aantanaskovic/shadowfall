<footer class="border-t border-white/10 bg-shadow-950">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-6 py-8 sm:flex-row sm:items-center sm:justify-between lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2" wire:navigate>
            <span class="text-2xl text-gold-400">✦</span>
            <span class="font-serif tracking-[0.12em] text-gold-300">SHADOWFALL</span>
        </a>

        <div class="flex flex-wrap items-center gap-6 text-sm text-stone-400">
            <a href="{{ route('home') }}" class="transition hover:text-gold-300" wire:navigate>Home</a>

            @guest
                <a href="{{ route('login') }}" class="transition hover:text-gold-300" wire:navigate>Login</a>
                <a href="{{ route('register') }}" class="transition hover:text-gold-300" wire:navigate>Register</a>
            @endguest

            @auth
                <a href="{{ route('game.dashboard') }}" class="transition hover:text-gold-300">Game</a>
            @endauth
        </div>

        <p class="text-xs text-stone-500">
            © {{ date('Y') }} Shadowfall. All rights reserved.
        </p>
    </div>
</footer>
