@extends('layouts.blade')
@section('content')
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden border-b border-white/10">
        <div
            class="absolute inset-0 -z-20 bg-[url('https://images.unsplash.com/photo-1519681393784-d120267933ba?auto=format&fit=crop&w=2200&q=85')] bg-cover bg-center">
        </div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-shadow-950 via-shadow-950/85 to-shadow-950/20">
        </div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-shadow-950 via-transparent to-shadow-950/20"></div>

        <div class="mx-auto flex min-h-[580px] max-w-7xl items-center px-6 py-24 lg:min-h-[650px] lg:px-8">
            <div class="max-w-2xl">
                <p class="mb-5 text-xs font-semibold uppercase tracking-[0.35em] text-gold-300 sm:text-sm">
                    An epic adventure awaits
                </p>

                <h1
                    class="font-serif text-5xl font-medium leading-[1.05] tracking-wide text-stone-50 sm:text-7xl lg:text-8xl">
                    Enter the
                    <span class="mt-2 block text-gold-300">Shadowfall</span>
                </h1>

                <p class="mt-7 max-w-xl text-base leading-8 text-stone-300 sm:text-lg">
                    A world of forgotten kingdoms, dangerous dungeons and ancient magic awaits.
                    Create your hero, face formidable foes and forge a legend that is yours alone.
                </p>

                <div class="mt-9 flex flex-wrap gap-4">
                    @guest
                        <a href="{{ route('register') }}"
                            class="inline-flex items-center gap-3 rounded-lg bg-gold-400 px-7 py-3.5 font-semibold text-shadow-950 transition hover:bg-gold-300"
                            wire:navigate>
                            Begin your journey
                            <span aria-hidden="true">→</span>
                        </a>

                        <a href="{{ route('login') }}"
                            class="inline-flex items-center rounded-lg border border-gold-400/70 bg-black/20 px-7 py-3.5 font-medium text-stone-100 transition hover:bg-gold-400/10"
                            wire:navigate>
                            Continue your tale
                        </a>
                    @endguest

                    @auth
                        <a href="{{ route('game.dashboard') }}"
                            class="inline-flex items-center gap-3 rounded-lg bg-gold-400 px-7 py-3.5 font-semibold text-shadow-950 transition hover:bg-gold-300">
                            Enter the realm
                            <span aria-hidden="true">→</span>
                        </a>
                    @endauth
                </div>

                <div class="mt-12 flex items-center gap-4 text-xs uppercase tracking-[0.18em] text-stone-400">
                    <span class="h-px w-12 bg-gold-400/70"></span>
                    Your legend begins here
                </div>
            </div>
        </div>
    </section>

    {{-- Feature pillars --}}
    <section id="features" class="border-b border-white/10 bg-shadow-950">
        <div
            class="mx-auto grid max-w-7xl grid-cols-1 divide-y divide-white/10 px-6 py-8 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:px-8">
            <article class="px-5 py-8 text-center sm:border-r sm:border-white/10 lg:py-10">
                <span class="text-3xl text-gold-400" aria-hidden="true">⚔</span>
                <h2 class="mt-4 text-sm font-semibold uppercase tracking-[0.2em] text-stone-100">Fight</h2>
                <p class="mx-auto mt-3 max-w-xs text-sm leading-6 text-stone-400">
                    Face dangerous enemies and test your strength in battle.
                </p>
            </article>

            <article class="px-5 py-8 text-center sm:py-8 lg:py-10">
                <span class="text-3xl text-gold-400" aria-hidden="true">◇</span>
                <h2 class="mt-4 text-sm font-semibold uppercase tracking-[0.2em] text-stone-100">Explore</h2>
                <p class="mx-auto mt-3 max-w-xs text-sm leading-6 text-stone-400">
                    Discover forgotten places, hidden secrets and lost treasures.
                </p>
            </article>

            <article class="px-5 py-8 text-center sm:border-r sm:border-white/10 lg:border-l lg:border-white/10 lg:py-10">
                <span class="text-3xl text-gold-400" aria-hidden="true">♜</span>
                <h2 class="mt-4 text-sm font-semibold uppercase tracking-[0.2em] text-stone-100">Grow</h2>
                <p class="mx-auto mt-3 max-w-xs text-sm leading-6 text-stone-400">
                    Earn experience, collect gold and grow into a mighty hero.
                </p>
            </article>

            <article class="px-5 py-8 text-center sm:py-8 lg:py-10">
                <span class="text-3xl text-gold-400" aria-hidden="true">✧</span>
                <h2 class="mt-4 text-sm font-semibold uppercase tracking-[0.2em] text-stone-100">Forge your legend
                </h2>
                <p class="mx-auto mt-3 max-w-xs text-sm leading-6 text-stone-400">
                    Shape your character and decide what your journey becomes.
                </p>
            </article>
        </div>
    </section>

    {{-- World introduction --}}
    <section id="world" class="relative overflow-hidden border-b border-white/10 bg-shadow-900">
        <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-gold-400/5 blur-3xl"></div>

        <div
            class="relative mx-auto grid max-w-7xl items-center gap-12 px-6 py-20 lg:grid-cols-2 lg:gap-20 lg:px-8 lg:py-28">
            <div class="relative">
                <div class="absolute -inset-3 rounded-xl border border-gold-400/20"></div>
                <div
                    class="relative flex min-h-72 items-end overflow-hidden rounded-lg border border-white/10 bg-[url('https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1400&q=85')] bg-cover bg-center sm:min-h-96">
                    <div class="absolute inset-0 bg-gradient-to-t from-shadow-950 via-shadow-950/20 to-transparent">
                    </div>
                    <div class="relative p-6 sm:p-8">
                        <p class="text-xs uppercase tracking-[0.25em] text-gold-300">Beyond the known</p>
                        <p class="mt-2 font-serif text-2xl text-white sm:text-3xl">A world waiting to be discovered
                        </p>
                    </div>
                </div>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-gold-300">
                    The world of Shadowfall
                </p>

                <h2 class="mt-5 max-w-lg font-serif text-3xl leading-tight text-stone-50 sm:text-5xl">
                    Every legend begins in the darkness.
                </h2>

                <p class="mt-6 leading-8 text-stone-400">
                    The realm is full of challenges for those brave enough to face them.
                    Prepare your hero, strengthen your abilities and venture into a world
                    where every victory brings you one step closer to greatness.
                </p>

                <ul class="mt-7 space-y-3 text-sm text-stone-300">
                    <li class="flex items-center gap-3">
                        <span class="text-gold-400">✦</span>
                        Create your own hero
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="text-gold-400">✦</span>
                        Improve your stats and gain experience
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="text-gold-400">✦</span>
                        Collect gold and prepare for the challenges ahead
                    </li>
                </ul>

                <a href="{{ route('register') }}"
                    class="mt-8 inline-flex items-center gap-3 rounded-lg border border-gold-400/60 px-5 py-3 text-sm font-medium text-gold-300 transition hover:bg-gold-400/10"
                    wire:navigate>
                    Become an adventurer
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Closing CTA --}}
    <section class="relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-shadow-900 via-shadow-800 to-shadow-900"></div>
        <div
            class="absolute inset-0 opacity-20 [background-image:radial-gradient(circle_at_50%_50%,#d8b86c_0,transparent_45%)]">
        </div>

        <div class="relative mx-auto max-w-4xl px-6 py-20 text-center sm:py-24">
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-gold-300">
                Your story starts now
            </p>

            <h2 class="mt-5 font-serif text-3xl text-stone-50 sm:text-5xl">
                Will you answer the call?
            </h2>

            <p class="mx-auto mt-5 max-w-xl leading-7 text-stone-400">
                The realm awaits its next hero. Your adventure is only a few steps away.
            </p>

            @guest
                <a href="{{ route('register') }}"
                    class="mt-8 inline-flex items-center gap-3 rounded-lg bg-gold-400 px-7 py-3.5 font-semibold text-shadow-950 transition hover:bg-gold-300"
                    wire:navigate>
                    Create your hero
                    <span aria-hidden="true">→</span>
                </a>
            @endguest

            @auth
                <a href="{{ route('game.dashboard') }}"
                    class="mt-8 inline-flex items-center gap-3 rounded-lg bg-gold-400 px-7 py-3.5 font-semibold text-shadow-950 transition hover:bg-gold-300">
                    Return to your adventure
                    <span aria-hidden="true">→</span>
                </a>
            @endauth
        </div>
    </section>
@endsection
