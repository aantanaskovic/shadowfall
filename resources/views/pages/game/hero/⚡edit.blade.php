<?php

use App\Models\Game;
use App\Models\Hero;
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

        $hero = $game->hero;

        if (!$hero) {
            $this->redirectRoute('game.hero.create', navigate: true);

            return;
        }

        $this->name = $hero->name;
    }

    public function updatedName(): void
    {
        $this->validateOnly('name', NameRules::rules());
    }

    public function updateHero(): void
    {
        $user = Auth::user();

        /** @var Game|null $game */
        $game = $user->game()->first();

        if (!$game) {
            $this->redirectRoute('game.dashboard', navigate: true);
            return;
        }

        /** @var Hero|null $game */
        $hero = $game->hero()->first();

        if (!$hero) {
            $this->redirectRoute('game.hero.create', navigate: true);
            return;
        }

        $validated = $this->validate(NameRules::rules());

        $hero->update([
            'name' => $validated['name'],
        ]);

        $this->redirectRoute('game.tavern', navigate: true);
    }
};
?>

<div class="mx-auto max-w-3xl px-6 py-12">
    <div class="mb-8">
        <a href="{{ route('game.tavern') }}" wire:navigate class="text-sm text-gold-400 transition hover:text-gold-300">
            &larr; Back to tavern
        </a>

        <h1 class="mt-4 text-3xl font-bold tracking-wide text-gold-300">
            Edit Your Hero
        </h1>

        <p class="mt-2 text-stone-400">
            Change your hero's name. Their level, attributes, experience, and gold will remain unchanged.
        </p>
    </div>

    <div class="rounded-2xl border border-shadow-700 bg-shadow-900 p-6 shadow-xl sm:p-8">
        <form wire:submit="updateHero" class="space-y-6">
            <div>
                <label for="name" class="mb-2 block text-sm font-medium text-stone-200">
                    Hero name
                </label>

                <input id="name" type="text" wire:model.live.debounce.300ms="name" required autofocus
                    maxlength="30" autocomplete="off"
                    aria-describedby="{{ $errors->has('name') ? 'name-help name-error' : 'name-help' }}"
                    class="w-full rounded-lg border bg-shadow-950 px-4 py-3 text-stone-100 outline-none transition placeholder:text-stone-600 focus:border-gold-400 focus:ring-1 focus:ring-gold-400 {{ $errors->has('name') ? 'border-red-500' : 'border-shadow-700' }}"
                    placeholder="Enter your hero's name">

                <div class="mt-2 flex items-start justify-between gap-4">
                    <p id="name-help" class="text-xs text-stone-500">
                        Choose a name between 2 and 30 characters.
                    </p>

                    <span class="shrink-0 text-xs text-stone-500">
                        <span x-data="{ name: $wire.entangle('name') }" x-text="name.length"></span>/30
                    </span>
                </div>

                @error('name')
                    <p id="name-error" class="mt-3 flex items-start gap-2 text-sm text-red-400" role="alert">
                        <span aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="rounded-xl border border-shadow-700 bg-shadow-950/70 p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gold-400">
                    Hero attributes
                </h2>

                <p class="mt-2 text-sm text-stone-400">
                    Editing your name won't affect your character's progress or stats.
                </p>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('game.tavern') }}" wire:navigate
                    class="inline-flex items-center justify-center rounded-lg border border-shadow-700 px-5 py-3 text-sm font-medium text-stone-300 transition hover:border-shadow-600 hover:bg-shadow-800">
                    Cancel
                </a>

                <button type="submit" wire:loading.attr="disabled" wire:target="updateHero"
                    class="inline-flex items-center justify-center rounded-lg bg-gold-400 px-5 py-3 text-sm font-semibold text-shadow-950 transition hover:bg-gold-300 disabled:cursor-not-allowed disabled:opacity-60">
                    <span wire:loading.remove wire:target="updateHero">
                        Save Changes
                    </span>

                    <span wire:loading wire:target="updateHero">
                        Saving...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>
