<?php

use App\Actions\Game\CreateGame;
use App\Models\Game;
use App\Models\TargetRequirement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component {
    public string $difficulty = 'normal';

    public bool $showResetConfirmation = false;

    public function createGame(): void
    {
        $validated = $this->validate([
            'difficulty' => ['required', 'in:easy,normal,hard'],
        ]);

        $user = Auth::user();

        if ($user->game()->exists()) {
            $this->showResetConfirmation = true;

            return;
        }

        app(CreateGame::class)->handle($user, $validated['difficulty']);

        $this->redirectRoute('game.tavern', navigate: true);
    }

    public function continueGame(): void
    {
        if (!Auth::user()->game()->exists()) {
            return;
        }

        $this->redirectRoute('game.tavern', navigate: true);
    }

    public function confirmReset(): void
    {
        $validated = $this->validate([
            'difficulty' => ['required', 'in:easy,normal,hard'],
        ]);

        $user = Auth::user();

        DB::transaction(function () use ($user, $validated): void {
            /** @var Game|null $game */
            $game = $user->game()->lockForUpdate()->first();

            if ($game) {
                $targetIds = $game->targets()->pluck('id');

                TargetRequirement::query()->whereIn('target_id', $targetIds)->orWhereIn('required_target_id', $targetIds)->delete();

                $game->delete();
            }

            app(CreateGame::class)->handle($user, $validated['difficulty']);
        });

        $this->showResetConfirmation = false;

        $this->redirectRoute('game.tavern', navigate: true);
    }

    public function cancelReset(): void
    {
        $this->showResetConfirmation = false;
    }
};
?>

<div class="relative min-h-screen overflow-hidden bg-[#100e0c] text-[#e8dfcf]">

    {{-- Background --}}
    <div class="absolute inset-0 bg-cover bg-center bg-no-repeat opacity-70"
        style="background-image: url('{{ asset('images/shadowfall-background.jpg') }}');"></div>

    <div class="absolute inset-0 bg-gradient-to-b from-[#100e0c]/65 via-[#100e0c]/85 to-[#100e0c]"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-[#100e0c]/40 via-transparent to-[#100e0c]/40"></div>

    <div class="relative z-10 mx-auto max-w-5xl px-6 py-12 sm:py-16">

        {{-- Header --}}
        <header class="mx-auto max-w-3xl text-center">

            <p class="text-xs font-semibold uppercase tracking-[0.45em] text-[#b99a61]">
                A world shrouded in darkness
            </p>

            <h1 class="mt-5 text-5xl font-black tracking-[0.18em] text-[#eee3ce] sm:text-7xl">
                SHADOWFALL
            </h1>

            <div class="mx-auto mt-6 h-px w-28 bg-gradient-to-r from-transparent via-[#b99a61] to-transparent"></div>

            <p class="mt-6 text-base italic leading-8 text-[#c8bba6] sm:text-lg">
                The light is fading. The old kingdoms have fallen.
                Your legend has yet to be written.
            </p>

        </header>

        {{-- World introduction --}}
        <section class="mx-auto mt-12 max-w-3xl text-center">

            <h2 class="text-lg font-semibold tracking-wide text-[#c5a66b]">
                The World Awaits
            </h2>

            <p class="mt-4 text-sm leading-7 text-[#bdb1a0]">
                Beyond the safety of the tavern lie forgotten ruins,
                hostile creatures and ancient secrets. Darkness spreads
                across the lands, and only those willing to face the unknown
                may uncover what remains of the fallen kingdoms.
            </p>

            <p class="mt-3 text-sm italic text-[#a98b59]">
                Every choice has consequences. Every journey has a cost.
            </p>

        </section>

        {{-- Game sections --}}
        <section class="mx-auto mt-14 max-w-4xl space-y-5">

            {{-- Continue Game --}}
            @if (Auth::user()->game()->exists())
                <div
                    class="grid gap-6 rounded-lg border border-[#8d7145]/35 bg-[#17130f]/85 p-6 shadow-xl backdrop-blur-sm md:grid-cols-[220px_1fr] md:items-center">

                    {{-- Action side --}}
                    <div class="md:border-r md:border-[#8d7145]/25 md:pr-6">

                        <p class="text-[10px] font-semibold uppercase tracking-[0.3em] text-[#a98b59]">
                            Existing journey
                        </p>

                        <h2 class="mt-2 text-xl font-bold text-[#e2c58b]">
                            Continue Game
                        </h2>

                        <button type="button" wire:click="continueGame"
                            class="mt-6 inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-md border border-[#d0b477] bg-[#b99a61] px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#17120c] shadow-md shadow-black/30 transition hover:border-[#e0c38a] hover:bg-[#d0b477] focus:outline-none focus:ring-2 focus:ring-[#b99a61]/50">
                            Continue Journey
                            <span aria-hidden="true">→</span>
                        </button>

                    </div>

                    {{-- Description side --}}
                    <div>
                        <h3 class="text-sm font-semibold text-[#d4c09b]">
                            Your story is not over.
                        </h3>

                        <p class="mt-2 text-sm leading-7 text-[#a99e8d]">
                            Your progress has been preserved. Return to the
                            world of Shadowfall, revisit familiar places and
                            continue your adventure from where you left off.
                        </p>
                    </div>

                </div>
            @endif

            {{-- Create New Game --}}
            <div
                class="grid gap-6 rounded-lg border border-[#8d7145]/35 bg-[#17130f]/85 p-6 shadow-xl backdrop-blur-sm md:grid-cols-[220px_1fr] md:items-center">

                {{-- Action side --}}
                <div class="md:border-r md:border-[#8d7145]/25 md:pr-6">

                    <p class="text-[10px] font-semibold uppercase tracking-[0.3em] text-[#a98b59]">
                        A new beginning
                    </p>

                    <h2 class="mt-2 text-xl font-bold text-[#e2c58b]">
                        New Journey
                    </h2>

                    <form wire:submit="createGame" class="mt-4 space-y-4">

                        <div>
                            <p class="mb-2 text-[10px] font-semibold uppercase tracking-widest text-[#8d795b]">
                                Choose difficulty
                            </p>

                            <div class="inline-flex max-w-full rounded-md border border-[#514638] bg-[#100e0c]/80 p-1">

                                <label @class([
                                    'cursor-pointer whitespace-nowrap rounded px-3 py-2 text-xs font-medium transition',
                                    'bg-[#b99a61]/20 text-[#e0c38a] shadow-inner' => $difficulty === 'easy',
                                    'text-[#8d8375] hover:text-[#c5b79e]' => $difficulty !== 'easy',
                                ])>
                                    <input type="radio" wire:model.live="difficulty" value="easy" class="sr-only">
                                    Easy

                                    @if ($difficulty === 'easy')
                                        <span class="ml-1 text-[#b99a61]">✓</span>
                                    @endif
                                </label>

                                <label @class([
                                    'cursor-pointer whitespace-nowrap rounded px-3 py-2 text-xs font-medium transition',
                                    'bg-[#b99a61]/20 text-[#e0c38a] shadow-inner' => $difficulty === 'normal',
                                    'text-[#8d8375] hover:text-[#c5b79e]' => $difficulty !== 'normal',
                                ])>
                                    <input type="radio" wire:model.live="difficulty" value="normal" class="sr-only">
                                    Normal

                                    @if ($difficulty === 'normal')
                                        <span class="ml-1 text-[#b99a61]">✓</span>
                                    @endif
                                </label>

                                <label @class([
                                    'cursor-pointer whitespace-nowrap rounded px-3 py-2 text-xs font-medium transition',
                                    'bg-[#b99a61]/20 text-[#e0c38a] shadow-inner' => $difficulty === 'hard',
                                    'text-[#8d8375] hover:text-[#c5b79e]' => $difficulty !== 'hard',
                                ])>
                                    <input type="radio" wire:model.live="difficulty" value="hard" class="sr-only">
                                    Hard

                                    @if ($difficulty === 'hard')
                                        <span class="ml-1 text-[#b99a61]">✓</span>
                                    @endif
                                </label>

                            </div>
                        </div>

                        <button type="submit"
                            class="inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-md border border-[#d0b477] bg-[#b99a61] px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#17120c] shadow-md shadow-black/30 transition hover:border-[#e0c38a] hover:bg-[#d0b477] focus:outline-none focus:ring-2 focus:ring-[#b99a61]/50">
                            Begin Journey
                            <span aria-hidden="true">→</span>
                        </button>

                    </form>

                </div>

                {{-- Description side --}}
                <div>
                    <h3 class="text-sm font-semibold text-[#d4c09b]">
                        A different fate awaits.
                    </h3>

                    <p class="mt-2 text-sm leading-7 text-[#a99e8d]">
                        Start a new adventure and shape your own path through
                        the fallen kingdoms. Choose how difficult your journey
                        will be, prepare for the dangers ahead and discover
                        what lies beyond the known world.
                    </p>

                    <p class="mt-3 text-xs italic text-[#8d795b]">
                        Easy — a forgiving journey.
                        Normal — a balanced challenge.
                        Hard — a relentless test of survival.
                    </p>
                </div>

            </div>

        </section>

        {{-- Footer --}}
        <footer class="mt-16 border-t border-[#8d7145]/25 pt-6 text-center">
            <p class="text-[10px] uppercase tracking-[0.4em] text-[#756957]">
                Your fate is your own
            </p>

            <p class="mt-2 text-xs italic text-[#625747]">
                Darkness awaits. Your legend begins.
            </p>
        </footer>

    </div>

    {{-- Reset confirmation --}}
    <x-game.confirmation-modal :show="$showResetConfirmation" eyebrow="A final warning" title="Start a New Game?"
        confirm-text="Confirm Reset" cancel-text="Cancel" confirm-action="confirmReset" cancel-action="cancelReset">
        <p>
            Starting a new game will permanently erase your current
            progress, including your Hero and all expedition data.
        </p>

        <p class="mt-3 font-semibold text-red-400">
            This action cannot be undone.
        </p>
    </x-game.confirmation-modal>

</div>
