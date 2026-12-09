<?php

use App\Actions\Game\Hero\CreateHero;
use App\Models\Game;
use App\Validation\Game\Hero\NameRules;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public string $name = '';

    public function mount(): void
    {
        $game = Auth::user()->game;

        if (!$game) {
            $this->redirectRoute('game.dashboard', navigate: true);

            return;
        }

        if ($game->hero) {
            $this->redirectRoute('game.tavern', navigate: true);
        }
    }

    public function updatedName(): void
    {
        $this->validateOnly('name', NameRules::rules());
    }

    public function createHero(): void
    {
        $user = Auth::user();

        /** @var Game|null $game */
        $game = $user->game()->first();

        if (!$game) {
            $this->redirectRoute('game.dashboard', navigate: true);
            return;
        }

        if ($game->hero()->exists()) {
            $this->redirectRoute('game.tavern', navigate: true);
            return;
        }

        $validated = $this->validate(NameRules::rules());

        app(CreateHero::class)->handle($game, $validated['name']);

        $this->redirectRoute('game.tavern', navigate: true);
    }
};
?>

<div
    class="relative isolate flex min-h-[calc(100vh-8rem)] items-center justify-center overflow-hidden px-4 py-12 sm:px-6 lg:py-16">
    {{-- Atmospheric background --}}
    <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute left-1/2 top-0 h-96 w-96 -translate-x-1/2 rounded-full bg-gold-500/5 blur-3xl"></div>
        <div class="absolute bottom-0 left-0 h-80 w-80 rounded-full bg-purple-950/10 blur-3xl"></div>
        <div class="absolute bottom-0 right-0 h-80 w-80 rounded-full bg-gold-500/5 blur-3xl"></div>
    </div>

    <div class="w-full max-w-xl">
        {{-- Heading --}}
        <header class="mb-8 text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-gold-400">
                Your legend begins
            </p>

            <h1 class="mt-4 text-3xl font-bold tracking-tight text-stone-100 sm:text-4xl">
                Create Your Hero
            </h1>

            <p class="mx-auto mt-4 max-w-md text-sm leading-6 text-stone-400 sm:text-base">
                Every great adventure begins with a name.
                Choose yours and step into the world of Shadowfall.
            </p>

            <div class="mx-auto mt-6 flex items-center justify-center gap-3">
                <span class="h-px w-12 bg-gold-500/30"></span>
                <span class="text-lg text-gold-400" aria-hidden="true">✦</span>
                <span class="h-px w-12 bg-gold-500/30"></span>
            </div>
        </header>

        {{-- Creation card --}}
        <section class="overflow-hidden rounded-2xl border border-shadow-700 bg-shadow-900 shadow-2xl shadow-black/20">
            <div class="border-b border-shadow-700 bg-shadow-800/50 px-6 py-5 sm:px-8">
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-gold-500/25 bg-gold-500/10 text-2xl text-gold-300">
                        ⚔
                    </div>

                    <div>
                        <h2 class="font-semibold text-stone-100">
                            Your Journey
                        </h2>

                        <p class="mt-1 text-sm text-stone-400">
                            Your identity in the realm starts here.
                        </p>
                    </div>
                </div>
            </div>

            <form wire:submit="createHero" class="space-y-6 p-6 sm:p-8">
                {{-- Hero name --}}
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-stone-200">
                        Hero Name
                    </label>

                    <p class="mb-3 text-sm text-stone-500">
                        Choose a name between 2 and 30 characters.
                    </p>

                    <input id="name" type="text" wire:model.live.debounce.300ms="name" maxlength="30" required
                        autofocus autocomplete="off" placeholder="Enter your hero's name..."
                        aria-describedby="name-hint name-error" @class([
                            'w-full rounded-xl border bg-shadow-950 px-4 py-3.5 text-sm text-stone-100 outline-none transition',
                            'border-red-500/70 focus:border-red-400 focus:ring-2 focus:ring-red-400/10' => $errors->has(
                                'name'),
                            'border-shadow-700 placeholder:text-stone-600 focus:border-gold-400 focus:ring-2 focus:ring-gold-400/20' => !$errors->has(
                                'name'),
                        ])>

                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p id="name-hint" class="text-xs text-stone-500">
                            Your name will represent you throughout the realm.
                        </p>

                        <span class="shrink-0 text-xs tabular-nums text-stone-500">
                            <span x-data="{ length: $wire.entangle('name').live }" x-text="length.length"></span>/30
                        </span>
                    </div>

                    @error('name')
                        <p id="name-error" class="mt-3 flex items-start gap-2 text-sm text-red-400" role="alert">
                            <span aria-hidden="true">!</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- Starting attributes --}}
                <div class="rounded-xl border border-shadow-700 bg-shadow-950/60 p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">
                        Starting Attributes
                    </p>

                    <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div>
                            <p class="text-xs text-stone-500">Level</p>
                            <p class="mt-1 text-lg font-bold text-gold-300">1</p>
                        </div>

                        <div>
                            <p class="text-xs text-stone-500">Health</p>
                            <p class="mt-1 text-lg font-bold text-green-400">100</p>
                        </div>

                        <div>
                            <p class="text-xs text-stone-500">Attack</p>
                            <p class="mt-1 text-lg font-bold text-stone-100">10</p>
                        </div>

                        <div>
                            <p class="text-xs text-stone-500">Defense</p>
                            <p class="mt-1 text-lg font-bold text-stone-100">5</p>
                        </div>
                    </div>
                </div>

                {{-- Submit --}}
                <button type="submit" wire:loading.attr="disabled" wire:target="createHero"
                    class="flex w-full items-center justify-center gap-3 rounded-xl bg-gold-400 px-5 py-3.5 text-sm font-bold tracking-wide text-shadow-950 shadow-lg shadow-gold-500/10 transition hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-gold-300 focus:ring-offset-2 focus:ring-offset-shadow-900 disabled:cursor-wait disabled:opacity-60">
                    <span wire:loading.remove wire:target="createHero">
                        Begin Adventure
                    </span>

                    <span wire:loading wire:target="createHero">
                        Creating Hero...
                    </span>

                    <span wire:loading.remove wire:target="createHero" aria-hidden="true">
                        →
                    </span>
                </button>
            </form>
        </section>

        <p class="mt-6 text-center text-xs leading-5 text-stone-500">
            Your adventure is just beginning.
            <span class="text-gold-400/80">The realm awaits.</span>
        </p>
    </div>
</div>
