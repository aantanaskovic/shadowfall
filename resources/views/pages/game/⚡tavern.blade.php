<?php

use App\Actions\Game\Quests\ClaimQuest;
use App\Catalogs\Game\EquipmentCatalog;
use App\Models\Game;
use App\Support\Game\ReadyQuestCount;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public ?Game $game = null;

    public bool $showClaimRewardModal = false;

    public array $claimedReward = [];

    public array $levelUps = [];

    public function mount(): void
    {
        $this->game = Auth::user()
            ->game()
            ->with(['hero', 'quests.objectives'])
            ->first();

        if (!$this->game) {
            $this->redirectRoute('game.dashboard', navigate: true);
            return;
        }
    }

    public function getReadyQuestsProperty()
    {
        return $this->game?->quests->where('status', 'ready')->sortBy('sort_order')->values() ?? collect();
    }

    public function getActiveQuestsProperty()
    {
        return $this->game?->quests->where('status', 'active')->sortBy('sort_order')->values() ?? collect();
    }

    public function getCompletedQuestsProperty()
    {
        return $this->game?->quests->where('status', 'completed')->sortBy('sort_order')->values() ?? collect();
    }

    public function claimQuest(int $questId): void
    {
        $quest = $this->game->quests()->whereKey($questId)->firstOrFail();

        $this->claimedReward = [
            'experience' => (int) $quest->experience_reward,
            'gold' => (int) $quest->gold_reward,
        ];

        $this->levelUps = app(ClaimQuest::class)->execute($quest);

        $this->game->refresh()->load(['hero', 'quests.objectives']);

        $readyQuestCount = app(ReadyQuestCount::class)->refresh($this->game);

        $this->dispatch('quest-count-updated', count: $readyQuestCount);

        $this->showClaimRewardModal = true;
    }

    public function closeClaimRewardModal(): void
    {
        $this->showClaimRewardModal = false;
        $this->claimedReward = [];
        $this->levelUps = [];
    }
};
?>

<div class="relative isolate min-h-screen overflow-hidden bg-[#100e0b] text-[#e8dfcc]">
    {{-- Background --}}
    <div class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-70"
        style="background-image: url('{{ asset('images/tavern-background.jpg') }}')"></div>

    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#100e0b]/70 via-[#100e0b]/85 to-[#100e0b]">
    </div>

    <div class="relative mx-auto max-w-7xl space-y-10 px-4 py-12 sm:px-6 lg:px-8">
        {{-- Header --}}
        <header class="text-center">
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.4em] text-amber-500">
                The Adventurer's Rest
            </p>

            <h1 class="font-serif text-4xl font-bold tracking-wide text-amber-100 sm:text-5xl">
                The Tavern
            </h1>

            <p class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-stone-400 sm:text-base">
                Rest your weary soul, prepare for your next adventure, and discover
                the tales waiting beyond these walls.
            </p>
        </header>

        {{-- Main Content --}}
        <div class="grid gap-8 lg:grid-cols-2">
            {{-- Hero Section --}}
            <section class="space-y-7">
                @if ($game && !$game->hero)
                    {{-- No Hero --}}
                    <div
                        class="relative overflow-hidden rounded-xl border border-amber-900/50 bg-[#1a1510]/90 p-8 text-center shadow-2xl shadow-black/40">
                        <div
                            class="pointer-events-none absolute inset-0 bg-gradient-to-br from-amber-950/20 via-transparent to-transparent">
                        </div>

                        <div class="relative">
                            <div
                                class="mx-auto mb-6 flex size-20 items-center justify-center rounded-full border border-amber-800/60 bg-[#241b13]">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-10 text-amber-600" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m9-9H3" />
                                </svg>
                            </div>

                            <h2 class="font-serif text-2xl font-semibold text-amber-100">
                                No Hero Yet
                            </h2>

                            <p class="mx-auto mt-3 max-w-md text-sm leading-7 text-stone-400">
                                Every legend begins somewhere. Create your hero and
                                take the first step towards an unforgettable adventure.
                            </p>

                            <a href="{{ route('game.hero.create') }}"
                                class="mt-7 inline-flex items-center justify-center rounded-lg border border-amber-700 bg-amber-800/80 px-7 py-3 text-sm font-semibold uppercase tracking-wider text-amber-100 transition hover:border-amber-500 hover:bg-amber-700">
                                Create Your Hero
                            </a>
                        </div>
                    </div>
                @endif

                @if ($game?->hero)
                    @php
                        $hero = $game->hero;

                        $weapon = $hero->equipped_weapon ? EquipmentCatalog::get($hero->equipped_weapon) : null;

                        $armor = $hero->equipped_armor ? EquipmentCatalog::get($hero->equipped_armor) : null;

                        $weaponAttackBonus = $weapon['attack_bonus'] ?? 0;
                        $armorDefenseBonus = $armor['defense_bonus'] ?? 0;

                        $healthPercentage =
                            $hero->max_health > 0 ? min(100, ($hero->current_health / $hero->max_health) * 100) : 0;
                    @endphp

                    <div
                        class="relative overflow-hidden rounded-xl border border-amber-900/50 bg-[#1a1510]/95 p-5 shadow-2xl shadow-black/40 sm:p-7">
                        {{-- Hero Profile --}}
                        <div
                            class="grid gap-6 border-b border-amber-900/40 pb-7 sm:grid-cols-[180px_minmax(0,1fr)] sm:items-center">
                            {{-- Portrait --}}
                            <div
                                class="mx-auto size-40 overflow-hidden rounded-xl border-2 border-amber-700/50 bg-black/50 shadow-xl shadow-black/40 sm:mx-0 sm:size-44">
                                <img src="{{ asset($hero->portrait_path) }}" alt="{{ $hero->name }}"
                                    class="size-full object-cover">
                            </div>

                            {{-- Hero Information --}}
                            <div class="min-w-0">
                                <div class="mb-5">
                                    <p class="mb-1 text-xs font-semibold uppercase tracking-[0.25em] text-amber-600">
                                        Your Hero
                                    </p>

                                    <h2 class="text-2xl font-bold tracking-wide text-amber-100 sm:text-3xl">
                                        {{ $hero->name }}
                                    </h2>

                                    <p class="mt-1 text-sm font-semibold text-amber-500">
                                        Level {{ $hero->level }}
                                    </p>
                                </div>

                                {{-- Health --}}
                                <div class="mb-5">
                                    <div class="mb-2 flex items-center justify-between text-sm">
                                        <span class="font-semibold text-red-300">Health</span>
                                        <span class="tabular-nums text-amber-100">
                                            {{ $hero->current_health }} / {{ $hero->max_health }}
                                        </span>
                                    </div>

                                    <div class="h-3 overflow-hidden rounded-full border border-red-950/80 bg-black/60">
                                        <div class="h-full rounded-full bg-gradient-to-r from-red-800 to-red-500 transition-all"
                                            style="width: {{ $healthPercentage }}%"></div>
                                    </div>
                                </div>

                                {{-- Experience --}}
                                <div>
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-semibold text-blue-300">Experience</span>
                                        <span class="tabular-nums text-amber-100">
                                            {{ number_format($hero->experience) }} XP
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Attributes --}}
                        <div class="py-7">
                            <h3 class="mb-4 text-sm font-bold uppercase tracking-[0.2em] text-amber-500">
                                Attributes
                            </h3>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-lg border border-amber-900/40 bg-black/30 p-4 text-center">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-amber-600">
                                        Level
                                    </p>
                                    <p class="text-2xl font-bold text-amber-100">
                                        {{ $hero->level }}
                                    </p>
                                </div>

                                <div class="rounded-lg border border-amber-900/40 bg-black/30 p-4 text-center">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-amber-600">
                                        Attack
                                    </p>
                                    <p class="text-2xl font-bold text-amber-100">
                                        {{ $hero->attack }}@if ($weaponAttackBonus > 0)
                                            <span class="text-base text-green-400">(+{{ $weaponAttackBonus }})</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="rounded-lg border border-amber-900/40 bg-black/30 p-4 text-center">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-amber-600">
                                        Defense
                                    </p>
                                    <p class="text-2xl font-bold text-amber-100">
                                        {{ $hero->defense }}@if ($armorDefenseBonus > 0)
                                            <span class="text-base text-green-400">(+{{ $armorDefenseBonus }})</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="rounded-lg border border-amber-900/40 bg-black/30 p-4 text-center">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-amber-600">
                                        Gold
                                    </p>
                                    <p class="text-2xl font-bold text-yellow-400">
                                        {{ number_format($hero->gold) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Equipment --}}
                        <div class="border-t border-amber-900/40 pt-6">
                            <h3 class="mb-4 text-sm font-bold uppercase tracking-[0.2em] text-amber-500">
                                Equipped Gear
                            </h3>

                            <div class="grid gap-4 sm:grid-cols-2">
                                {{-- Weapon --}}
                                <div
                                    class="flex items-center gap-4 rounded-lg border border-amber-900/40 bg-black/30 p-4">
                                    @if ($weapon)
                                        <div
                                            class="size-20 shrink-0 overflow-hidden rounded-lg border border-amber-900/50 bg-[#100d0a] p-2">
                                            <img src="{{ asset($weapon['image']) }}" alt="{{ $weapon['name'] }}"
                                                class="h-full w-full object-contain">
                                        </div>

                                        <div class="min-w-0">
                                            <p
                                                class="mb-1 text-xs font-semibold uppercase tracking-wider text-amber-600">
                                                Weapon
                                            </p>
                                            <p class="font-bold text-amber-100">
                                                {{ $weapon['name'] }}
                                            </p>
                                            <div class="mt-1 space-y-0.5 text-xs text-green-400">
                                                @foreach ($weapon['bonuses'] as $bonus)
                                                    <p>{{ $bonus }}</p>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-sm text-stone-500">No weapon equipped</p>
                                    @endif
                                </div>

                                {{-- Armor --}}
                                <div
                                    class="flex items-center gap-4 rounded-lg border border-amber-900/40 bg-black/30 p-4">
                                    @if ($armor)
                                        <div
                                            class="size-20 shrink-0 overflow-hidden rounded-lg border border-amber-900/50 bg-[#100d0a] p-2">
                                            <img src="{{ asset($armor['image']) }}" alt="{{ $armor['name'] }}"
                                                class="h-full w-full object-contain">
                                        </div>

                                        <div class="min-w-0">
                                            <p
                                                class="mb-1 text-xs font-semibold uppercase tracking-wider text-amber-600">
                                                Armor
                                            </p>
                                            <p class="font-bold text-amber-100">
                                                {{ $armor['name'] }}
                                            </p>
                                            <div class="mt-1 space-y-0.5 text-xs text-green-400">
                                                @foreach ($armor['bonuses'] as $bonus)
                                                    <p>{{ $bonus }}</p>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-sm text-stone-500">No armor equipped</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- View Hero --}}
                        <div class="mt-7 border-t border-amber-900/40 pt-5 text-center">
                            <a href="{{ route('game.hero') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-amber-700/60 bg-amber-900/30 px-6 py-3 text-sm font-bold text-amber-200 transition hover:border-amber-500 hover:bg-amber-800/40 hover:text-amber-100">
                                View Hero
                            </a>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Quest Board --}}
            <section
                class="relative overflow-hidden rounded-xl border border-amber-900/50 bg-[#1a1510]/95 p-6 shadow-2xl shadow-black/40 sm:p-8">

                <div class="mb-7 border-b border-amber-900/40 pb-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600">
                        Seek Your Fortune
                    </p>

                    <h2 class="mt-2 font-serif text-2xl font-bold text-amber-100">
                        Quest Board
                    </h2>

                    <p class="mt-2 text-sm leading-6 text-stone-400">
                        Tales of danger, discovery, and glory await those willing to take on a quest.
                    </p>
                </div>

                {{-- Ready to Claim --}}
                <div class="mb-8">
                    <div class="mb-4 flex items-center justify-between border-b border-amber-900/30 pb-3">
                        <h3 class="font-serif text-lg font-semibold text-amber-300">
                            Ready to Claim
                        </h3>

                        <span
                            class="rounded-full border border-amber-700/60 bg-amber-950/40 px-3 py-1 text-xs font-semibold text-amber-300">
                            {{ $this->readyQuests->count() }}
                        </span>
                    </div>

                    <div class="quest-scrollbar max-h-80 space-y-3 overflow-y-auto pr-3">
                        @forelse ($this->readyQuests as $quest)
                            <div wire:key="ready-quest-{{ $quest->id }}"
                                class="rounded-lg border border-amber-700/60 bg-amber-950/20 p-4">
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                    <div>
                                        <h4 class="font-serif font-semibold text-amber-100">
                                            {{ $quest->name }}
                                        </h4>

                                        @if ($quest->description)
                                            <p class="mt-1 text-sm leading-6 text-stone-400">
                                                {{ $quest->description }}
                                            </p>
                                        @endif

                                        <p class="mt-2 text-xs text-amber-400">
                                            {{ $quest->gold_reward }} Gold
                                            <span class="mx-1 text-stone-600">|</span>
                                            {{ $quest->experience_reward }} XP
                                        </p>
                                    </div>

                                    <button type="button" wire:click="claimQuest({{ $quest->id }})"
                                        wire:loading.attr="disabled" wire:target="claimQuest({{ $quest->id }})"
                                        class="rounded-md border border-amber-700/60 bg-amber-900/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-300 transition hover:border-amber-500 hover:bg-amber-800/50 disabled:cursor-not-allowed disabled:opacity-50">
                                        <span wire:loading.remove wire:target="claimQuest({{ $quest->id }})">
                                            Claim Reward
                                        </span>

                                        <span wire:loading wire:target="claimQuest({{ $quest->id }})">
                                            Claiming...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="rounded-lg border border-amber-950/70 bg-[#100e0b] p-4 text-sm text-stone-500">
                                No quests are ready to claim.
                            </p>
                        @endforelse
                    </div>
                </div>

                {{-- In Progress --}}
                <div class="mb-8">
                    <div class="mb-4 flex items-center justify-between border-b border-amber-900/30 pb-3">
                        <h3 class="font-serif text-lg font-semibold text-amber-200">
                            In Progress
                        </h3>

                        <span
                            class="rounded-full border border-stone-700 bg-stone-950/40 px-3 py-1 text-xs text-stone-400">
                            {{ $this->activeQuests->count() }}
                        </span>
                    </div>

                    <div class="quest-scrollbar max-h-80 space-y-3 overflow-y-auto pr-3">
                        @forelse ($this->activeQuests as $quest)
                            <div wire:key="active-quest-{{ $quest->id }}"
                                class="rounded-lg border border-amber-950/70 bg-[#100e0b] p-4">
                                <h4 class="font-serif font-semibold text-amber-100">
                                    {{ $quest->name }}
                                </h4>

                                @if ($quest->description)
                                    <p class="mt-1 text-sm leading-6 text-stone-400">
                                        {{ $quest->description }}
                                    </p>
                                @endif

                                <div class="mt-4 space-y-3">
                                    @foreach ($quest->objectives as $objective)
                                        <div wire:key="objective-{{ $objective->id }}">
                                            <div class="mb-1 flex items-center justify-between gap-3">
                                                <span class="text-xs text-stone-400">
                                                    {{ str($objective->type)->replace('_', ' ')->title() }}
                                                </span>

                                                <span class="text-xs font-medium tabular-nums text-amber-300">
                                                    {{ $objective->current_quantity }} /
                                                    {{ $objective->required_quantity }}
                                                </span>
                                            </div>

                                            <div class="h-1.5 overflow-hidden rounded-full bg-[#241b13]">
                                                <div class="h-full rounded-full bg-amber-600 transition-all"
                                                    style="width: {{ $objective->required_quantity > 0 ? min(100, ($objective->current_quantity / $objective->required_quantity) * 100) : 0 }}%">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="rounded-lg border border-amber-950/70 bg-[#100e0b] p-4 text-sm text-stone-500">
                                No active quests.
                            </p>
                        @endforelse
                    </div>
                </div>

                {{-- Completed --}}
                <div>
                    <div class="mb-4 flex items-center justify-between border-b border-amber-900/30 pb-3">
                        <h3 class="font-serif text-lg font-semibold text-stone-500">
                            Completed
                        </h3>

                        <span
                            class="rounded-full border border-stone-800 bg-stone-950/40 px-3 py-1 text-xs text-stone-500">
                            {{ $this->completedQuests->count() }}
                        </span>
                    </div>

                    <div class="quest-scrollbar max-h-80 space-y-3 overflow-y-auto pr-3">
                        @forelse ($this->completedQuests as $quest)
                            <div wire:key="completed-quest-{{ $quest->id }}"
                                class="rounded-lg border border-stone-900 bg-[#100e0b]/70 p-4 opacity-50">
                                <div class="flex items-center justify-between gap-3">
                                    <h4 class="font-serif font-semibold text-stone-400">
                                        {{ $quest->name }}
                                    </h4>

                                    <span class="text-xs font-semibold uppercase tracking-wider text-green-700">
                                        Claimed
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="rounded-lg border border-stone-900 bg-[#100e0b]/70 p-4 text-sm text-stone-600">
                                No completed quests yet.
                            </p>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </div>

    <x-game.confirmation-modal :show="$showClaimRewardModal" eyebrow="Quest Completed" title="Reward Acquired"
        close-action="closeClaimRewardModal" close-text="Continue">
        <div class="relative text-center">
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-24 bg-gradient-to-b from-amber-500/10 to-transparent">
            </div>

            <div
                class="relative mx-auto flex h-20 w-20 items-center justify-center rounded-full border border-amber-500/40 bg-amber-950/40 shadow-lg shadow-amber-900/20">
                <span class="text-5xl text-amber-300">✦</span>
            </div>

            <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.35em] text-amber-500">
                Your Efforts Have Been Rewarded
            </p>

            <h2 class="mt-2 font-serif text-3xl font-bold text-amber-100">
                Reward Acquired
            </h2>

            <div class="mx-auto mt-4 h-px w-24 bg-gradient-to-r from-transparent via-amber-500/70 to-transparent">
            </div>

            <p class="mt-4 text-sm leading-6 text-stone-300">
                Your quest has been completed. Your rewards have been added to your hero.
            </p>
        </div>

        <div class="relative mt-6 grid grid-cols-2 gap-3">
            <div
                class="rounded-xl border border-sky-800/50 bg-gradient-to-b from-sky-950/50 to-black/40 p-4 text-center shadow-inner">
                <span class="text-2xl text-sky-300">✧</span>

                <p class="mt-2 text-[10px] font-bold uppercase tracking-[0.2em] text-sky-300/70">
                    Experience
                </p>

                <p class="mt-2 text-2xl font-bold tabular-nums text-sky-200">
                    +{{ $claimedReward['experience'] ?? 0 }}
                </p>

                <p class="text-xs font-semibold text-sky-400">XP</p>
            </div>

            <div
                class="rounded-xl border border-amber-700/50 bg-gradient-to-b from-amber-950/50 to-black/40 p-4 text-center shadow-inner">
                <span class="text-2xl text-amber-300">✦</span>

                <p class="mt-2 text-[10px] font-bold uppercase tracking-[0.2em] text-amber-300/70">
                    Gold
                </p>

                <p class="mt-2 text-2xl font-bold tabular-nums text-amber-200">
                    +{{ $claimedReward['gold'] ?? 0 }}
                </p>

                <p class="text-xs font-semibold text-amber-400">Gold</p>
            </div>
        </div>

        @if (count($levelUps) > 0)
            <div
                class="relative mt-6 rounded-xl border border-amber-500/50 bg-gradient-to-r from-amber-950/60 via-amber-900/30 to-amber-950/60 p-4 text-center shadow-lg shadow-amber-900/10">
                <span class="text-2xl text-amber-300">⚔</span>

                <p class="mt-2 font-serif text-lg font-bold text-amber-200">
                    Level Up!
                </p>

                <p class="mt-1 text-sm text-amber-100/70">
                    Your hero has grown stronger.
                </p>
            </div>
        @endif
    </x-game.confirmation-modal>
</div>
