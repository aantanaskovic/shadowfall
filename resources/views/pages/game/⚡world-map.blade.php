<?php

use App\Actions\Game\Combat\AbandonInProgressEncounters;
use App\Actions\Game\Combat\FightEncounter;
use App\Actions\Game\Combat\RetreatFromEncounter;
use App\Actions\Game\Combat\StartEncounter;
use App\Catalogs\Game\EnemyPortraitCatalog;
use App\Catalogs\Game\EquipmentCatalog;
use App\Models\Encounter;
use App\Models\Game;
use App\Models\Hero;
use App\Models\Target;
use App\Models\WorldConnection;
use App\Models\WorldRegion;
use App\Support\Game\ReadyQuestCount;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public ?Game $game = null;

    public ?Hero $hero = null;

    public array $regions = [];

    public array $discoveredRegionIds = [];

    public ?int $selectedRegionId = null;

    public array $connections = [];

    public array $targets = [];

    public string $mapLevel = 'world';

    public ?int $selectedTargetId = null;

    public ?int $selectedEncounterId = null;

    public ?int $selectedEnemyId = null;

    public bool $isInCombat = false;

    public array $combatLog = [];

    public ?string $combatOutcome = null;

    public array $combatRewards = [];

    public array $newlyReadyQuests = [];

    public bool $isQuestReadyModalOpen = false;

    public bool $showRetreatConfirmation = false;

    public bool $showDefeatOutcome = false;

    public function mount(): void
    {
        $this->game = Game::query()->where('user_id', Auth::id())->with('hero')->first();

        if (!$this->game || !$this->game->hero) {
            $this->redirectRoute('game.tavern');

            return;
        }

        $this->hero = $this->game->hero;

        $this->loadRegions();

        $this->loadConnections();

        app(AbandonInProgressEncounters::class)->execute($this->game);

        $this->loadTargets();
    }

    public function loadRegions(): void
    {
        if (!$this->game) {
            $this->regions = [];

            return;
        }

        $this->regions = WorldRegion::query()->where('game_id', $this->game->id)->orderBy('sort_order')->get()->all();
    }

    public function loadDiscoveredRegions(): void
    {
        $firstRegion = $this->regions[0] ?? null;

        if (!$firstRegion) {
            $this->discoveredRegionIds = [];

            return;
        }

        $discoveredRegionIds = [$firstRegion->id];

        $hasNewDiscoveries = true;

        while ($hasNewDiscoveries) {
            $hasNewDiscoveries = false;

            foreach ($this->connections as $connection) {
                if (!in_array($connection->target?->status, ['available', 'completed'], true)) {
                    continue;
                }

                $encounters = $connection->target?->stages->flatMap(fn($stage) => $stage->encounters);

                if (!$encounters || $encounters->isEmpty()) {
                    continue;
                }

                if (!$encounters->every(fn($encounter) => $encounter->status === 'completed')) {
                    continue;
                }

                $fromRegionDiscovered = in_array($connection->from_region_id, $discoveredRegionIds, true);

                $toRegionDiscovered = in_array($connection->to_region_id, $discoveredRegionIds, true);

                if ($fromRegionDiscovered && !$toRegionDiscovered) {
                    $discoveredRegionIds[] = $connection->to_region_id;
                    $hasNewDiscoveries = true;
                } elseif ($toRegionDiscovered && !$fromRegionDiscovered) {
                    $discoveredRegionIds[] = $connection->from_region_id;
                    $hasNewDiscoveries = true;
                }
            }
        }

        $this->discoveredRegionIds = $discoveredRegionIds;
    }

    public function enterRegion(int $regionId): void
    {
        if ($this->isInCombat || !$this->game) {
            return;
        }

        $this->loadConnections();

        if (!in_array($regionId, $this->discoveredRegionIds, true)) {
            return;
        }

        $region = WorldRegion::query()->whereKey($regionId)->where('game_id', $this->game->id)->first();

        if (!$region) {
            return;
        }

        $this->selectedRegionId = $region->id;
        $this->selectedTargetId = null;
        $this->mapLevel = 'region';

        $this->resetEncounterSelection();

        $this->loadTargets();
    }

    public function loadConnections(): void
    {
        if (!$this->game) {
            $this->connections = [];
            $this->discoveredRegionIds = [];

            return;
        }

        $this->connections = WorldConnection::query()
            ->where('game_id', $this->game->id)
            ->with(['fromRegion', 'toRegion', 'target.stages.encounters'])
            ->get()
            ->all();

        $this->loadDiscoveredRegions();
    }

    public function enterConnection(int $connectionId): void
    {
        if ($this->isInCombat || !$this->game || !$this->selectedRegionId) {
            return;
        }

        $connection = WorldConnection::query()
            ->whereKey($connectionId)
            ->where('game_id', $this->game->id)
            ->where(function ($query) {
                $query->where('from_region_id', $this->selectedRegionId)->orWhere('to_region_id', $this->selectedRegionId);
            })
            ->with('target')
            ->first();

        if (!$connection || !$connection->target) {
            return;
        }

        if (!in_array($connection->target->status, ['available', 'completed'], true)) {
            return;
        }

        $this->selectedTargetId = $connection->target->id;
        $this->mapLevel = 'target';

        $this->resetEncounterSelection();
    }

    public function exitConnection(int $regionId): void
    {
        if ($this->isInCombat || !$this->game || !$this->selectedTargetId || !$this->selectedRegionId) {
            return;
        }

        $connection = WorldConnection::query()->where('game_id', $this->game->id)->where('target_id', $this->selectedTargetId)->first();

        if (!$connection) {
            return;
        }

        $isReturningToEntryRegion = $regionId === $this->selectedRegionId;

        $isOtherRegion = in_array($regionId, [$connection->from_region_id, $connection->to_region_id], true) && !$isReturningToEntryRegion;

        if (!$isReturningToEntryRegion && !$isOtherRegion) {
            return;
        }

        if ($isOtherRegion) {
            $encounters = Encounter::query()
                ->whereHas('targetStage', function ($query) use ($connection) {
                    $query->where('target_id', $connection->target_id);
                })
                ->get();

            $allEncountersCompleted = $encounters->isNotEmpty() && $encounters->every(fn(Encounter $encounter) => $encounter->status === 'completed');

            if (!$allEncountersCompleted) {
                return;
            }
        }

        $region = WorldRegion::query()->whereKey($regionId)->where('game_id', $this->game->id)->first();

        if (!$region) {
            return;
        }

        $this->selectedRegionId = $region->id;
        $this->selectedTargetId = null;
        $this->mapLevel = 'region';

        $this->resetEncounterSelection();
        $this->loadTargets();
    }

    public function loadTargets(): void
    {
        if (!$this->game) {
            $this->targets = [];

            return;
        }

        $this->targets = Target::query()
            ->where('game_id', $this->game->id)
            ->withCount('stages')
            ->withCount([
                'stages as completed_stages_count' => function ($query) {
                    $query->where('status', 'completed');
                },
            ])
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    public function enterLocation(int $targetId): void
    {
        if ($this->isInCombat || !$this->game) {
            return;
        }

        $targetQuery = Target::query()->whereKey($targetId)->where('game_id', $this->game->id)->where('status', 'available');

        if ($this->selectedRegionId !== null) {
            $targetQuery->where('region_id', $this->selectedRegionId);
        }

        $target = $targetQuery->first();

        if (!$target) {
            return;
        }

        $this->selectedTargetId = $target->id;
        $this->mapLevel = 'target';

        $this->resetEncounterSelection();
    }

    public function backToRegionMap(): void
    {
        if ($this->isInCombat || !$this->selectedRegionId) {
            return;
        }

        app(AbandonInProgressEncounters::class)->execute($this->game);

        $this->mapLevel = 'region';
        $this->selectedTargetId = null;

        $this->resetEncounterSelection();
        $this->loadTargets();
    }

    public function backToWorldMap(): void
    {
        if ($this->isInCombat) {
            return;
        }

        app(AbandonInProgressEncounters::class)->execute($this->game);

        $this->mapLevel = 'world';
        $this->selectedRegionId = null;
        $this->selectedTargetId = null;

        $this->resetEncounterSelection();

        $this->loadConnections();
        $this->loadTargets();
    }

    public function selectedTarget(): ?Target
    {
        if (!$this->selectedTargetId || !$this->game) {
            return null;
        }

        return Target::query()->whereKey($this->selectedTargetId)->where('game_id', $this->game->id)->with('stages.encounters.enemies')->first();
    }

    public function selectEncounter(int $encounterId): void
    {
        if (!$this->selectedTargetId || $this->isInCombat) {
            return;
        }

        $encounter = Encounter::query()
            ->whereKey($encounterId)
            ->whereHas('targetStage', function ($query) {
                $query->where('target_id', $this->selectedTargetId);
            })
            ->with('enemies')
            ->first();

        if (!$encounter || !in_array($encounter->status, ['available', 'in_progress'], true)) {
            return;
        }

        $this->selectedEncounterId = $encounter->id;
        $this->selectedEnemyId = null;

        $this->isInCombat = $encounter->status === 'in_progress';

        $this->combatLog = [];
        $this->combatOutcome = null;
        $this->combatRewards = [];

        $this->mapLevel = 'encounter';

        $this->dispatch(
            'combat-reset',
            heroHealth: $this->hero->current_health,
            heroMaxHealth: $this->hero->max_health,
            enemyHealth: $encounter->enemies
                ->mapWithKeys(
                    fn($enemy) => [
                        $enemy->id => $enemy->current_health,
                    ],
                )
                ->all(),
        );
    }

    public function selectedEncounter(): ?Encounter
    {
        if (!$this->selectedEncounterId || !$this->game) {
            return null;
        }

        return Encounter::query()
            ->whereKey($this->selectedEncounterId)
            ->whereHas('targetStage.target', function ($query) {
                $query->where('game_id', $this->game->id);
            })
            ->with('enemies')
            ->first();
    }

    public function returnToTargetMap(): void
    {
        if ($this->isInCombat) {
            return;
        }

        $this->mapLevel = 'target';

        $this->resetEncounterSelection();
    }

    public function startBattle(): void
    {
        $encounter = $this->selectedEncounter();

        if (!$encounter || $encounter->status !== 'available') {
            return;
        }

        app(StartEncounter::class)->execute($encounter);

        $encounter->refresh()->load('enemies');

        $this->selectedEnemyId = $encounter->enemies->firstWhere('status', 'alive')?->id;

        $this->isInCombat = true;
        $this->combatLog = [];
        $this->combatOutcome = null;
        $this->combatRewards = [];

        $this->mapLevel = 'combat';

        $this->dispatch(
            'combat-reset',
            heroHealth: $this->hero->current_health,
            heroMaxHealth: $this->hero->max_health,
            enemyHealth: $encounter->enemies
                ->mapWithKeys(
                    fn($enemy) => [
                        $enemy->id => $enemy->current_health,
                    ],
                )
                ->all(),
        );
    }

    public function selectEnemy(int $enemyId): void
    {
        if (!$this->isInCombat) {
            return;
        }

        $encounter = $this->selectedEncounter();

        if (!$encounter || $encounter->status !== 'in_progress') {
            return;
        }

        $enemy = $encounter->enemies()->whereKey($enemyId)->where('status', 'alive')->first();

        if (!$enemy) {
            return;
        }

        $this->selectedEnemyId = $enemy->id;
    }

    public function attack(): void
    {
        $encounter = $this->selectedEncounter();

        if (!$encounter || !$this->isInCombat || !$this->selectedEnemyId || $encounter->status !== 'in_progress') {
            return;
        }

        $enemy = $encounter->enemies()->whereKey($this->selectedEnemyId)->where('status', 'alive')->first();

        if (!$enemy) {
            $this->selectedEnemyId = $encounter->enemies()->where('status', 'alive')->first()?->id;

            return;
        }

        $activeQuestIds = $this->game->quests()->where('status', 'active')->pluck('id')->all();

        $heroHealthBefore = $this->hero->current_health;

        $enemyHealthBefore = $encounter->enemies
            ->mapWithKeys(
                fn($enemy) => [
                    $enemy->id => $enemy->current_health,
                ],
            )
            ->all();

        $result = app(FightEncounter::class)->execute($this->hero, $encounter, $this->selectedEnemyId);

        $this->hero->refresh();

        $encounter->refresh()->load('enemies');

        $this->combatLog = array_merge($this->combatLog, $result['rounds']);

        $this->combatOutcome = $result['outcome'];

        if ($result['outcome'] === 'victory') {
            $this->combatRewards = $result['rewards'];

            $this->newlyReadyQuests = $this->game->quests()->whereIn('id', $activeQuestIds)->where('status', 'ready')->orderBy('sort_order')->pluck('name')->all();

            $readyQuestCount = app(ReadyQuestCount::class)->refresh($this->game);

            $this->dispatch('quest-count-updated', count: $readyQuestCount);
        }

        $this->dispatch(
            'combat-sequence',
            rounds: $result['rounds'],
            heroHealthBefore: $heroHealthBefore,
            heroHealthAfter: $this->hero->current_health,
            enemyHealthBefore: $enemyHealthBefore,
            enemyHealthAfter: $encounter->enemies
                ->mapWithKeys(
                    fn($enemy) => [
                        $enemy->id => $enemy->current_health,
                    ],
                )
                ->all(),
            outcome: $result['outcome'],
            levelUp: !empty($result['level_ups']) ? $this->hero->level : null,
        );

        if ($result['outcome'] === 'defeat') {
            $this->isInCombat = false;

            return;
        }

        if ($result['outcome'] === 'victory') {
            $this->isInCombat = false;
            $this->selectedEnemyId = null;

            $this->loadTargets();

            return;
        }

        $selectedEnemy = $encounter->enemies->firstWhere('id', $this->selectedEnemyId);

        if (!$selectedEnemy || $selectedEnemy->status !== 'alive') {
            $this->selectedEnemyId = $encounter->enemies->firstWhere('status', 'alive')?->id;
        }
    }

    public function finishQuestReadySequence(): bool
    {
        if ($this->combatOutcome !== 'victory' || empty($this->newlyReadyQuests)) {
            return false;
        }

        $this->isQuestReadyModalOpen = true;

        return true;
    }

    public function closeQuestReadyModal(): void
    {
        $this->isQuestReadyModalOpen = false;
    }

    public function openRetreatConfirmation(): void
    {
        if (!$this->isInCombat) {
            return;
        }

        $this->showRetreatConfirmation = true;
    }

    public function cancelRetreatConfirmation(): void
    {
        $this->showRetreatConfirmation = false;
    }

    public function confirmRetreat(): void
    {
        $this->showRetreatConfirmation = false;

        $this->retreat();
    }

    public function retreat(): void
    {
        $encounter = $this->selectedEncounter();

        if (!$encounter || !$this->isInCombat || $encounter->status !== 'in_progress') {
            return;
        }

        app(RetreatFromEncounter::class)->execute($this->hero, $encounter);

        $this->resetEncounterSelection();

        $this->mapLevel = 'target';

        $this->loadTargets();
    }

    public function finishCombatSequence(): void
    {
        if ($this->combatOutcome !== 'defeat') {
            return;
        }

        $this->showDefeatOutcome = true;
    }

    public function returnToTavern(): void
    {
        if ($this->combatOutcome !== 'defeat' || !$this->showDefeatOutcome) {
            return;
        }

        $this->redirectRoute('game.tavern');
    }

    public function resetEncounterSelection(): void
    {
        $this->selectedEncounterId = null;
        $this->selectedEnemyId = null;

        $this->isInCombat = false;

        $this->combatLog = [];
        $this->combatOutcome = null;
        $this->combatRewards = [];

        $this->showRetreatConfirmation = false;

        if ($this->hero) {
            $this->dispatch('combat-reset', heroHealth: $this->hero->current_health, heroMaxHealth: $this->hero->max_health, enemyHealth: []);
        }
    }
};
?>

<div class="min-h-screen text-[#e8dfc9]" x-data="{
    heroHealth: @js($hero->current_health),
    heroMaxHealth: @js($hero->max_health),
    enemyHealth: @js(
    $this->selectedEncounter()
        ?->enemies->mapWithKeys(
            fn($enemy) => [
                $enemy->id => $enemy->current_health,
            ],
        )
        ->all() ?? [],
),
    get visibleLog() {
        return Alpine.store('combat').visibleLog;
    },
    sequenceQueue: [],
    isPlaying: false,
    sequenceVersion: 0,
    pendingLevelUp: null,
    levelUp: null,
    showLevelUpModal: false,

    async queueSequence(detail) {
        this.sequenceQueue.push(detail);

        if (this.isPlaying) {
            return;
        }

        this.isPlaying = true;

        let questReadyModalOpened = false;

        while (this.sequenceQueue.length > 0) {
            const sequence = this.sequenceQueue.shift();
            const version = this.sequenceVersion;

            await this.playSequence(sequence, version);

            if (version !== this.sequenceVersion) {
                break;
            }

            if (sequence.outcome === 'defeat') {
                await this.$wire.finishCombatSequence();
            }

            if (sequence.outcome === 'victory') {
                questReadyModalOpened = await this.$wire.finishQuestReadySequence();
            }

            if (sequence.levelUp) {
                this.pendingLevelUp = sequence.levelUp;
            }
        }

        this.isPlaying = false;

        if (this.pendingLevelUp !== null && !questReadyModalOpened) {
            this.levelUp = this.pendingLevelUp;
            this.pendingLevelUp = null;
            this.showLevelUpModal = true;
        }
    },

    async playSequence(detail, version) {
        const newRounds = detail.rounds;

        this.heroHealth = detail.heroHealthBefore;

        Object.entries(detail.enemyHealthBefore).forEach(([id, health]) => {
            this.enemyHealth[id] = health;
        });

        const finalEnemyHealth = detail.enemyHealthAfter ?? {};

        for (const entry of newRounds) {
            if (version !== this.sequenceVersion) {
                return;
            }

            console.log('Combat event:', {
                type: entry.type,
                enemy_id: entry.enemy_id,
                name: entry.name,
                outcome: entry.outcome,
            });

            Alpine.store('combat').visibleLog.push(entry);

            await this.$nextTick();

            if (this.$refs.combatLog) {
                this.$refs.combatLog.scrollTop =
                    this.$refs.combatLog.scrollHeight;
            }

            await new Promise(resolve => setTimeout(resolve, 150));

            if (version !== this.sequenceVersion) {
                return;
            }

            switch (entry.type) {
                case 'attack':
                    if (entry.attacker === 'hero' && entry.enemy_id) {
                        this.enemyHealth[entry.enemy_id] = Math.max(
                            0,
                            (this.enemyHealth[entry.enemy_id] ?? 0) - entry.damage
                        );
                    } else if (entry.attacker === 'enemy') {
                        this.heroHealth = Math.max(
                            0,
                            this.heroHealth - entry.damage
                        );
                    }
                    break;

                case 'ability':
                    this.heroHealth = Math.max(
                        0,
                        this.heroHealth - entry.damage
                    );
                    break;

                case 'passive':
                    if (entry.enemy_id && entry.heal > 0) {
                        this.enemyHealth[entry.enemy_id] =
                            finalEnemyHealth[entry.enemy_id] ??
                            this.enemyHealth[entry.enemy_id];
                    }
                    break;

                case 'effect_tick':
                    if (entry.target === 'hero') {
                        this.heroHealth = Math.max(
                            0,
                            this.heroHealth - entry.damage
                        );
                    } else if (entry.target === 'enemy' && entry.enemy_id) {
                        this.enemyHealth[entry.enemy_id] = Math.max(
                            0,
                            (this.enemyHealth[entry.enemy_id] ?? 0) - entry.damage
                        );
                    }
                    break;

                case 'effect_applied':
                case 'effect_expired':
                    // These events do not directly change health.
                    break;
            }

            await this.$nextTick();

            if (this.$refs.combatLog) {
                this.$refs.combatLog.scrollTop =
                    this.$refs.combatLog.scrollHeight;
            }

            await new Promise(resolve => setTimeout(resolve, 650));
        }

        if (version !== this.sequenceVersion) {
            return;
        }

        if (detail.outcome !== 'defeat') {
            this.heroHealth = detail.heroHealthAfter;

            Object.entries(finalEnemyHealth).forEach(([id, health]) => {
                this.enemyHealth[id] = health;
            });
        }

        await this.$nextTick();

        if (this.$refs.combatLog) {
            this.$refs.combatLog.scrollTop =
                this.$refs.combatLog.scrollHeight;
        }
    },

    resetCombat(detail) {
        this.sequenceVersion++;
        this.sequenceQueue = [];
        this.isPlaying = false;

        this.pendingLevelUp = null;
        this.levelUp = null;
        this.showLevelUpModal = false;

        this.heroHealth = detail.heroHealth;
        this.heroMaxHealth = detail.heroMaxHealth;
        this.enemyHealth = detail.enemyHealth ?? {};

        Alpine.store('combat').visibleLog = [];
    },
}" x-on:combat-sequence.window="queueSequence($event.detail)"
    x-on:combat-reset.window="resetCombat($event.detail)">

    @php
        // Temporary testing option: reveal all regions on the world map.
        $showAllRegionsForTesting = false;

        $visibleRegionIds = $showAllRegionsForTesting ? array_column($regions, 'id') : $discoveredRegionIds;
    @endphp

    <div class="mx-auto max-w-[1800px] space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        {{-- Page heading --}}
        <header
            class="flex flex-col gap-3 border-b border-[#8b6b3e]/40 pb-5 sm:flex-row sm:items-end sm:justify-between">

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-[#a98b5e]">
                    The Shadowlands
                </p>

                <h1 class="mt-2 text-3xl font-bold tracking-wide text-[#e8dfc9]">
                    World Map
                </h1>

                <p class="mt-1 text-sm text-[#a99d85]">
                    Explore forgotten lands, discover encounters and face the dangers ahead.
                </p>
            </div>

            {{-- Hero information --}}
            @php
                $experienceToNextLevel = $hero->level * 100;
                $experienceProgress =
                    $experienceToNextLevel > 0 ? min(100, ($hero->experience / $experienceToNextLevel) * 100) : 0;
            @endphp

            <div
                class="flex w-full items-center gap-4 rounded-lg border border-[#8b6b3e]/30 bg-[#171812]/90 p-3 sm:w-auto sm:min-w-[390px]">

                {{-- Hero avatar --}}
                <div
                    class="h-[88px] w-[88px] shrink-0 overflow-hidden rounded-md border border-[#8b6b3e]/50 bg-[#211f19]">
                    <img src="{{ asset('images/heroes/default.png') }}" alt="Hero avatar"
                        class="h-full w-full object-cover">
                </div>

                {{-- Hero information --}}
                <div class="flex min-w-0 flex-1 flex-col gap-2">

                    {{-- Name --}}
                    <p class="truncate text-sm font-semibold leading-tight text-[#e8dfc9]">
                        {{ $hero->name }}
                    </p>

                    {{-- Level and Gold --}}
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-[#e6c17e]">
                            Level: {{ $hero->level }}
                        </p>

                        <p class="text-[11px] font-semibold tabular-nums text-[#d6bd83]">
                            <span
                                class="mr-1 text-[10px] font-semibold uppercase tracking-wider text-[#e6c17e]">Gold:</span>
                            {{ number_format($hero->gold) }}
                        </p>
                    </div>

                    {{-- Health --}}
                    <div class="flex items-center gap-2">
                        <span class="w-3 shrink-0 text-[9px] font-semibold uppercase tracking-wider text-[#a99d85]">
                            HP:
                        </span>

                        <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-[#343126]/70">
                            <div class="h-full rounded-full bg-[#8ca878] transition-all duration-500 ease-out"
                                :style="`width: ${heroMaxHealth > 0 ? Math.max(0, Math.min(100, (heroHealth / heroMaxHealth) * 100)) : 0}%`">
                            </div>
                        </div>

                        <span
                            class="w-[58px] shrink-0 text-right text-[10px] font-semibold tabular-nums text-[#a9c58b]">
                            <span x-text="heroHealth"></span>/<span x-text="heroMaxHealth"></span>
                        </span>
                    </div>

                    {{-- Experience --}}
                    <div class="flex items-center gap-2">
                        <span class="w-3 shrink-0 text-[9px] font-semibold uppercase tracking-wider text-[#a99d85]">
                            XP:
                        </span>

                        <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-[#343126]/70"
                            role="progressbar" aria-label="Experience progress" aria-valuemin="0"
                            aria-valuemax="{{ $experienceToNextLevel }}" aria-valuenow="{{ $hero->experience }}">
                            <div class="h-full rounded-full bg-[#c5a46d] transition-all duration-500 ease-out"
                                style="width: {{ $experienceProgress }}%"></div>
                        </div>

                        <span
                            class="w-[58px] shrink-0 text-right text-[10px] font-semibold tabular-nums text-[#d6bd83]">
                            {{ $hero->experience }}/{{ $experienceToNextLevel }}
                        </span>
                    </div>

                </div>
            </div>
        </header>

        {{-- WORLD MAP / REGION MAP / TARGET MAP --}}
        @if (in_array($mapLevel, ['world', 'region', 'target'], true))

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(360px,0.8fr)]">

                {{-- Map --}}
                <section class="overflow-hidden rounded-xl border border-[#8b6b3e]/40 bg-[#171812] shadow-2xl">

                    <div class="flex items-center justify-between border-b border-[#8b6b3e]/30 bg-[#201f18] px-5 py-4">

                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                @switch($mapLevel)
                                    @case('world')
                                        World Map
                                    @break

                                    @case('region')
                                        Region Map
                                    @break

                                    @default
                                        Location Map
                                @endswitch
                            </p>

                            <h2 class="mt-1 text-lg font-bold">
                                @if ($mapLevel === 'world')
                                    The Shadowlands
                                @elseif ($mapLevel === 'region')
                                    {{ collect($regions)->firstWhere('id', $selectedRegionId)?->name }}
                                @else
                                    {{ $this->selectedTarget()?->name }}
                                @endif
                            </h2>
                        </div>

                        @if ($mapLevel === 'target' && $this->selectedTarget()?->type !== 'connection')
                            <button type="button" wire:click="backToRegionMap"
                                class="rounded border border-[#8b6b3e]/50 bg-[#29251e] px-3 py-2 text-sm font-semibold text-[#d6c39d] transition hover:bg-[#393226]">
                                ← Region Map
                            </button>
                        @elseif ($mapLevel === 'region')
                            <button type="button" wire:click="backToWorldMap"
                                class="rounded border border-[#8b6b3e]/50 bg-[#29251e] px-3 py-2 text-sm font-semibold text-[#d6c39d] transition hover:bg-[#393226]">
                                ← World Map
                            </button>
                        @else
                            <span class="text-xs uppercase tracking-wider text-[#a99d85]">
                                Explore the unknown
                            </span>
                        @endif
                    </div>

                    {{-- Map canvas --}}
                    <div class="relative aspect-[1648/928] w-full overflow-hidden bg-[#25291f]">

                        @php
                            $selectedTarget = $mapLevel === 'target' ? $this->selectedTarget() : null;

                            $selectedRegion =
                                $mapLevel === 'region' ? collect($regions)->firstWhere('id', $selectedRegionId) : null;

                            $mapImage = match ($mapLevel) {
                                'world' => 'images/shadowlands-map.png',

                                'region' => $selectedRegion
                                    ? "images/region-map-{$selectedRegion->slug}.png"
                                    : 'images/shadowlands-map.png',

                                'target' => $selectedTarget
                                    ? "images/target-map-{$selectedTarget->type}.png"
                                    : 'images/shadowlands-map.png',

                                default => 'images/shadowlands-map.png',
                            };

                            $mapAlt = match ($mapLevel) {
                                'world' => 'World map of the Shadowlands',
                                'region' => $selectedRegion
                                    ? "{$selectedRegion->name} regional map"
                                    : 'Map of the Shadowlands',
                                'target' => $selectedTarget ? "{$selectedTarget->name} map" : 'Map of the Shadowlands',

                                default => 'Map of the Shadowlands',
                            };
                        @endphp

                        {{-- Map background --}}
                        <div class="absolute inset-0">
                            <img src="{{ asset($mapImage) }}" alt="{{ $mapAlt }}"
                                class="h-full w-full object-cover">
                        </div>

                        {{-- Background overlay --}}
                        <div
                            class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_center,transparent_30%,rgba(0,0,0,0.55)_100%)]">
                        </div>

                        @if ($mapLevel === 'world')

                            {{-- Clickable world regions --}}
                            <svg class="pointer-events-none absolute inset-0 z-10 h-full w-full"
                                viewBox="0 0 1000 562.136" preserveAspectRatio="none"
                                xmlns="http://www.w3.org/2000/svg">
                                @foreach ($regions as $region)
                                    @php
                                        $isDiscovered = in_array($region->id, $visibleRegionIds, true);

                                        $regionPath = match ($region->slug) {
                                            'forsaken-coast'
                                                => 'M 40,290 L 175,200 L 330,175 L 395,270 L 625,380 L 520,415 L 275,410 L 100,355 Z',

                                            'drowned-marches'
                                                => 'M 545,330 L 645,285 L 695,215 L 785,305 L 935,305 L 915,425 L 715,455 L 530,425 L 650,380 Z',

                                            'hollowwood'
                                                => 'M 340,170 L 410,130 L 560,205 L 680,220 L 635,280 L 535,325 L 405,265 Z',

                                            'cursed-highlands' => 'M 425,125 L 560,90 L 740,140 L 685,210 L 565,195 Z',

                                            'ashen-dominion'
                                                => 'M 705,205 L 780,105 L 860,135 L 920,205 L 935,295 L 790,295 Z',

                                            default => null,
                                        };

                                        [$labelX, $labelY, $labelColor, $labelSize] = match ($region->slug) {
                                            'forsaken-coast' => [245, 320, '#ffe08a', 24],
                                            'drowned-marches' => [740, 385, '#d6a66e', 21],
                                            'hollowwood' => [505, 245, '#b5dda0', 24],
                                            'cursed-highlands' => [575, 150, '#ffffff', 20],
                                            'ashen-dominion' => [825, 235, '#ffaaa0', 21],
                                            default => [500, 280, '#f1e5ca', 22],
                                        };
                                    @endphp

                                    @if ($regionPath)
                                        <g>
                                            <path d="{{ $regionPath }}"
                                                @if ($isDiscovered) wire:click="enterRegion({{ $region->id }})"
                                                    @switch($region->slug)
                                                        @case('forsaken-coast')
                                                            class="pointer-events-auto cursor-pointer fill-transparent stroke-transparent transition-all duration-200 hover:fill-yellow-400/35 hover:stroke-yellow-300/70"
                                                            @break

                                                        @case('drowned-marches')
                                                            class="pointer-events-auto cursor-pointer fill-transparent stroke-transparent transition-all duration-200 hover:fill-amber-900/40 hover:stroke-amber-600/70"
                                                            @break

                                                        @case('hollowwood')
                                                            class="pointer-events-auto cursor-pointer fill-transparent stroke-transparent transition-all duration-200 hover:fill-green-700/40 hover:stroke-green-400/70"
                                                            @break

                                                        @case('cursed-highlands')
                                                            class="pointer-events-auto cursor-pointer fill-transparent stroke-transparent transition-all duration-200 hover:fill-slate-100/35 hover:stroke-white/70"
                                                            @break

                                                        @case('ashen-dominion')
                                                            class="pointer-events-auto cursor-pointer fill-transparent stroke-transparent transition-all duration-200 hover:fill-red-700/40 hover:stroke-red-400/70"
                                                            @break
                                                    @endswitch
                                                @else
                                                    class="pointer-events-none fill-transparent stroke-transparent" @endif
                                                stroke-width="5" stroke-linejoin="round"
                                                wire:key="world-region-hit-area-{{ $region->id }}" />

                                            @if ($isDiscovered)
                                                <text x="{{ $labelX }}" y="{{ $labelY }}"
                                                    text-anchor="middle" dominant-baseline="middle"
                                                    fill="{{ $labelColor }}" font-size="{{ $labelSize }}"
                                                    font-family="Cinzel, serif" font-weight="700" letter-spacing="2"
                                                    paint-order="stroke" stroke="#17120f" stroke-width="4"
                                                    stroke-linejoin="round" class="pointer-events-none">
                                                    {{ strtoupper($region->name) }}
                                                </text>
                                            @endif
                                        </g>
                                    @endif
                                @endforeach
                            </svg>

                            {{-- Known regions counter --}}
                            <div
                                class="pointer-events-none absolute bottom-4 left-4 z-10 rounded-lg border border-[#8b6b3e]/40 bg-[#171812]/90 px-4 py-3 shadow-xl">
                                <p class="text-[10px] uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Known Regions
                                </p>

                                <p class="mt-1 text-sm font-bold text-[#e8dfc9]">
                                    {{ count($visibleRegionIds) }} known regions
                                </p>
                            </div>
                        @elseif ($mapLevel === 'region')
                            {{-- Regional target markers --}}
                            @foreach ($targets as $target)
                                @if ($target->region_id === $selectedRegionId)
                                    @php
                                        $isAvailable = $target->status === 'available';
                                        $isCompleted = $target->status === 'completed';
                                        $isLocked = $target->status === 'locked';
                                        $isBoss = (bool) $target->is_main;
                                    @endphp

                                    <div style="left: {{ $target->x }}%; top: {{ $target->y }}%;"
                                        class="group absolute z-20 -translate-x-1/2 -translate-y-1/2 hover:z-50">
                                        <button type="button" data-target-id="{{ $target->id }}"
                                            data-status="{{ $target->status }}"
                                            @if ($isAvailable) wire:click="enterLocation({{ $target->id }})" @endif
                                            aria-disabled="{{ !$isAvailable ? 'true' : 'false' }}"
                                            class="flex min-w-[100px] flex-col items-center gap-1.5 transition duration-200 {{ $isAvailable ? ($isBoss ? 'cursor-pointer hover:scale-115' : 'cursor-pointer hover:scale-110') : 'cursor-not-allowed' }}">
                                            @if ($isBoss)
                                                {{-- Boss fortress marker --}}
                                                <svg viewBox="0 0 64 64"
                                                    class="h-20 w-20 overflow-visible drop-shadow-[0_0_15px_rgba(168,75,72,0.55)]"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M8 56V24H16V12H25V20H39V12H48V24H56V56H8Z"
                                                        @class([
                                                            'stroke-[2.5]' => true,
                                                            'fill-[#481d1d] stroke-[#a84b48]' => $isAvailable,
                                                            'fill-[#263723] stroke-[#c5a75b]' => $isCompleted,
                                                            'fill-[#292923] stroke-[#8a887d]' => $isLocked,
                                                        ]) stroke-linejoin="round" />

                                                    <path d="M8 24H16V12H25V24H39V12H48V24H56" fill="none"
                                                        @class([
                                                            'stroke-[#d77d72]' => $isAvailable,
                                                            'stroke-[#b5d49c]' => $isCompleted,
                                                            'stroke-[#a09d90]' => $isLocked,
                                                        ]) stroke-width="2"
                                                        stroke-linejoin="round" />

                                                    <path d="M25 56V42C25 37.5 28 34 32 34C36 34 39 37.5 39 42V56"
                                                        @class([
                                                            'fill-[#241313] stroke-[#a84b48]' => $isAvailable,
                                                            'fill-[#182419] stroke-[#c5a75b]' => $isCompleted,
                                                            'fill-[#1d1d19] stroke-[#8a887d]' => $isLocked,
                                                        ]) stroke-width="2" />

                                                    <path d="M20 31H22M42 31H44" @class([
                                                        'stroke-[#ffb0a5]' => $isAvailable,
                                                        'stroke-[#b5d49c]' => $isCompleted,
                                                        'stroke-[#a09d90]' => $isLocked,
                                                    ])
                                                        stroke-width="3" stroke-linecap="round" />
                                                </svg>
                                            @else
                                                {{-- Regular target marker --}}
                                                <span @class([
                                                    'flex h-12 w-12 items-center justify-center rounded-full border-[3px] text-xl font-bold shadow-[0_4px_15px_rgba(0,0,0,0.8)]',
                                                    'border-[#e0bd78] bg-[#49351e] text-[#ffe3a8]' => $isAvailable,
                                                    'border-[#c5a75b] bg-[#263723] text-[#b5d49c]' => $isCompleted,
                                                    'border-[#8a887d] bg-[#292923] text-[#a09d90]' => $isLocked,
                                                ])>
                                                    @if ($isCompleted)
                                                        ✓
                                                    @elseif ($isLocked)
                                                        🔒
                                                    @else
                                                        ⌖
                                                    @endif
                                                </span>
                                            @endif

                                            <span @class([
                                                'rounded px-2 py-1 text-xs font-semibold',
                                                'bg-[#301919]/95 text-[#f0b2a8]' => $isBoss,
                                                'bg-[#171812]/90 text-[#e8dfc9]' => !$isBoss,
                                            ])>
                                                {{ $target->name }}
                                            </span>
                                        </button>

                                        {{-- Target tooltip --}}
                                        <x-game.map-tooltip :x="$target->x" :y="$target->y"
                                            @class([
                                                'w-64 rounded-lg bg-[#171812]/[0.97] p-3',
                                                'border border-[#a84b48]/80' => $isBoss,
                                                'border border-[#9b8052]' => !$isBoss,
                                            ])>
                                            @if ($isBoss)
                                                <p
                                                    class="mb-1 text-[9px] font-bold uppercase tracking-[0.2em] text-[#d77d72]">
                                                    Boss Target
                                                </p>
                                            @endif

                                            <div class="flex items-center justify-between gap-3">
                                                <h3 class="font-serif text-sm font-bold text-[#f1e5ca]">
                                                    {{ $target->name }}
                                                </h3>

                                                <span
                                                    class="shrink-0 text-[10px] font-bold uppercase tracking-wider {{ $isAvailable ? ($isBoss ? 'text-[#e18a7e]' : 'text-[#e6c17e]') : ($isCompleted ? 'text-[#b5d49c]' : 'text-[#aaa79a]') }}">
                                                    {{ str_replace('_', ' ', $target->status) }}
                                                </span>
                                            </div>

                                            <p class="mt-2 text-xs leading-relaxed text-[#b9ad95]">
                                                {{ $target->description }}
                                            </p>

                                            @if (isset($target->stages_count))
                                                <div class="mt-3 border-t border-[#746044]/50 pt-2">
                                                    <div class="flex items-center justify-between text-[11px]">
                                                        <span class="text-[#8f8776]">
                                                            Completed Stages
                                                        </span>

                                                        <span class="font-semibold text-[#d8c49e]">
                                                            {{ $target->completed_stages_count ?? 0 }}/{{ $target->stages_count }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        </x-game.map-tooltip>
                                    </div>
                                @endif
                            @endforeach

                            {{-- World connection markers --}}
                            @foreach ($connections as $connection)
                                @if ($connection->from_region_id === $selectedRegionId || $connection->to_region_id === $selectedRegionId)
                                    @php
                                        $isAshenGate = $connection->target->slug === 'ashen-gate';

                                        $regionalBossSlugs = [
                                            'bandit-fortress',
                                            'ancient-dungeon',
                                            'crystal-caverns',
                                            'abandoned-mine',
                                        ];

                                        $completedRegionalBosses = collect($targets)
                                            ->whereIn('slug', $regionalBossSlugs)
                                            ->where('status', 'completed')
                                            ->count();

                                        $selectedRegionSlug =
                                            $connection->from_region_id === $selectedRegionId
                                                ? $connection->fromRegion->slug
                                                : $connection->toRegion->slug;

                                        $position = $connection->region_positions[$selectedRegionSlug];
                                    @endphp

                                    <div style="left: {{ $position['x'] }}%; top: {{ $position['y'] }}%;"
                                        class="group absolute z-20 -translate-x-1/2 -translate-y-1/2 hover:z-50">

                                        <button type="button" wire:click="enterConnection({{ $connection->id }})"
                                            class="flex min-w-[130px] flex-col items-center gap-2 transition duration-300 hover:scale-110">

                                            <span
                                                class="flex h-24 w-24 items-center justify-center rounded-full border-[3px] border-[#d5a64e] bg-[#171b19] shadow-[0_0_18px_rgba(230,174,75,0.4),0_5px_20px_rgba(0,0,0,0.9)] transition duration-300 hover:border-[#ffe3a0] hover:shadow-[0_0_32px_rgba(255,190,75,0.75)]">

                                                <svg viewBox="0 0 96 96" class="h-20 w-20"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <defs>
                                                        <radialGradient id="caveGlow" cx="50%" cy="45%"
                                                            r="55%">
                                                            <stop offset="0%" stop-color="#fff9d6" />
                                                            <stop offset="45%" stop-color="#ffd477" />
                                                            <stop offset="100%" stop-color="#e99a35"
                                                                stop-opacity="0" />
                                                        </radialGradient>

                                                        <linearGradient id="lightBeam" x1="45%" y1="40%"
                                                            x2="100%" y2="100%">
                                                            <stop offset="0%" stop-color="#fff0b0"
                                                                stop-opacity="0.8" />
                                                            <stop offset="100%" stop-color="#f5b94e"
                                                                stop-opacity="0" />
                                                        </linearGradient>

                                                        <linearGradient id="caveRock" x1="0%" y1="0%"
                                                            x2="100%" y2="100%">
                                                            <stop offset="0%" stop-color="#777567" />
                                                            <stop offset="50%" stop-color="#494a40" />
                                                            <stop offset="100%" stop-color="#242a26" />
                                                        </linearGradient>
                                                    </defs>

                                                    <!-- Light spreading out of the cave -->
                                                    <path d="M53 48 L91 28 L91 88 L53 65 Z" fill="url(#lightBeam)"
                                                        opacity="0.75" />

                                                    <path d="M54 51 L91 47 L91 78 L54 62 Z" fill="#ffdf91"
                                                        opacity="0.16" />

                                                    <!-- Light rays -->
                                                    <g stroke="#ffe4a1" stroke-width="2" stroke-linecap="round"
                                                        opacity="0.85">
                                                        <path d="M57 40 L78 15" />
                                                        <path d="M63 47 L91 35" />
                                                        <path d="M64 57 L91 65" />
                                                        <path d="M55 64 L77 86" />
                                                    </g>

                                                    <!-- Cave mountain silhouette -->
                                                    <path
                                                        d="M9 74 L12 47 L21 34 L31 19 L45 11 L60 15 L74 28 L85 49 L88 75 L78 82 L18 82 Z"
                                                        fill="url(#caveRock)" stroke="#91856c" stroke-width="2"
                                                        stroke-linejoin="round" />

                                                    <!-- Side wall, giving the entrance depth -->
                                                    <path d="M61 30 L74 39 L79 56 L77 77 L63 82 L59 68 L64 49 Z"
                                                        fill="#30352f" stroke="#686958" stroke-width="1.5" />

                                                    <!-- Dark cave opening -->
                                                    <path d="M23 75 C23 54 28 35 45 27 C58 31 65 48 65 75 Z"
                                                        fill="#111713" stroke="#a08a60" stroke-width="2" />

                                                    <!-- Inner illuminated cave -->
                                                    <ellipse cx="46" cy="52" rx="17"
                                                        ry="24" fill="url(#caveGlow)" />

                                                    <path d="M34 74 C34 53 37 39 46 33 C55 39 58 53 58 74 Z"
                                                        fill="#f7c66d" />

                                                    <path d="M40 73 C40 53 42 43 46 39 C51 45 53 56 53 73 Z"
                                                        fill="#fff3c2" />

                                                    <!-- Foreground rocks -->
                                                    <path d="M12 73 L25 65 L33 76 L59 76 L69 65 L86 75 L80 85 L18 85 Z"
                                                        fill="#343a32" stroke="#77745e" stroke-width="2"
                                                        stroke-linejoin="round" />

                                                    <!-- Bright light at the entrance -->
                                                    <path d="M34 73 L46 49 L59 73 Z" fill="#fff6d5" opacity="0.65" />

                                                    <!-- Small rocky details -->
                                                    <path d="M17 48 L25 38 L29 48 M68 34 L75 44" stroke="#aaa087"
                                                        stroke-width="2" stroke-linecap="round" fill="none" />
                                                </svg>
                                            </span>

                                            <span
                                                class="rounded bg-[#171812]/90 px-2 py-1 text-xs font-semibold text-[#e8dfc9]">
                                                {{ $connection->target->name }}
                                            </span>
                                        </button>

                                        {{-- Connection tooltip --}}
                                        <x-game.map-tooltip :x="$position['x']" :y="$position['y']"
                                            class="w-64 rounded-lg border border-[#9b8052] bg-[#171812]/[0.97] p-3">
                                            <h3 class="font-serif text-sm font-bold text-[#c5e6f5]">
                                                {{ $connection->target->name }}
                                            </h3>

                                            <p class="mt-2 text-xs leading-relaxed text-[#b9ad95]">
                                                {{ $connection->target->description }}
                                            </p>

                                            @if ($isAshenGate && $connection->target->status === 'locked')
                                                <div class="mt-3 border-t border-[#746044]/50 pt-2">
                                                    <p class="text-xs font-semibold text-[#e6c17e]">
                                                        Defeat all four regional bosses to unlock this gate.
                                                    </p>

                                                    <div class="mt-2 flex items-center justify-between text-[11px]">
                                                        <span class="text-[#8f8776]">
                                                            Regional Bosses Defeated
                                                        </span>

                                                        <span class="font-bold text-[#e6c17e]">
                                                            {{ $completedRegionalBosses }}/4
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        </x-game.map-tooltip>
                                    </div>
                                @endif
                            @endforeach

                            <div
                                class="pointer-events-none absolute bottom-4 left-4 z-10 rounded-lg border border-[#8b6b3e]/40 bg-[#171812]/90 px-4 py-3 shadow-xl">

                                <p class="text-[10px] uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Regional Territories
                                </p>

                                <p class="mt-1 text-sm font-bold text-[#e8dfc9]">
                                    {{ collect($targets)->where('region_id', $selectedRegionId)->count() }} territories
                                </p>
                            </div>
                        @elseif ($mapLevel === 'target' && $selectedTarget)
                            {{-- Target map header --}}
                            <div
                                class="absolute left-5 top-5 z-30 max-w-[70%] rounded-lg border border-[#8b6b3e]/50 bg-[#171812]/95 p-4 shadow-xl">

                                <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Explored Region
                                </p>

                                <h3 class="mt-1 text-xl font-bold">
                                    {{ $selectedTarget->name }}
                                </h3>

                                <p class="mt-1 text-sm text-[#b9ad95]">
                                    {{ $selectedTarget->description }}
                                </p>
                            </div>

                            @if ($selectedTarget->type === 'connection')
                                @php
                                    $connection = collect($connections)->firstWhere('target_id', $selectedTarget->id);

                                    $bridgeEncounters = $selectedTarget->stages->flatMap(
                                        fn($stage) => $stage->encounters,
                                    );

                                    $canEnterNextRegion =
                                        $bridgeEncounters->isNotEmpty() &&
                                        $bridgeEncounters->every(fn($encounter) => $encounter->status === 'completed');

                                    $originRegion = collect($regions)->firstWhere('id', $connection?->from_region_id);

                                    $nextRegion = collect($regions)->firstWhere('id', $connection?->to_region_id);

                                    $returnRegion =
                                        $selectedRegionId === $connection?->from_region_id
                                            ? $originRegion
                                            : $nextRegion;

                                    $destinationRegion =
                                        $selectedRegionId === $connection?->from_region_id
                                            ? $nextRegion
                                            : $originRegion;
                                @endphp

                                @if ($connection && $returnRegion && $destinationRegion)
                                    <div
                                        class="pointer-events-none absolute inset-0 z-40 flex items-center justify-between px-3 sm:px-5">
                                        <button type="button" wire:click="exitConnection({{ $returnRegion->id }})"
                                            class="pointer-events-auto max-w-[42%] rounded-lg border border-[#8b6b3e] bg-[#49351e]/95 px-3 py-3 text-xs font-semibold text-[#ffe3a8] shadow-xl backdrop-blur-sm transition hover:bg-[#604729] sm:px-4 sm:py-4 sm:text-sm">
                                            <span class="block text-lg">←</span>
                                            <span class="block">Return to</span>
                                            <span class="block">{{ $returnRegion->name }}</span>
                                        </button>

                                        <button type="button"
                                            wire:click="exitConnection({{ $destinationRegion->id }})"
                                            @disabled(!$canEnterNextRegion)
                                            class="pointer-events-auto max-w-[42%] rounded-lg border px-3 py-3 text-xs font-semibold shadow-xl backdrop-blur-sm transition sm:px-4 sm:py-4 sm:text-sm {{ $canEnterNextRegion
                                                ? 'border-[#78a9c5] bg-[#203746]/95 text-[#c5e6f5] hover:bg-[#2c4d61]'
                                                : 'cursor-not-allowed border-[#777367] bg-[#292923]/95 text-[#888477]' }}">
                                            <span class="block text-lg">→</span>

                                            @if ($canEnterNextRegion)
                                                <span class="block">Travel to</span>
                                                <span class="block">{{ $destinationRegion->name }}</span>
                                            @else
                                                <span class="block">Bridge locked</span>
                                                <span class="block">{{ $destinationRegion->name }}</span>
                                            @endif
                                        </button>
                                    </div>
                                @endif
                            @endif

                            {{-- Encounter markers --}}
                            @foreach ($selectedTarget->stages as $stage)
                                @foreach ($stage->encounters as $encounter)
                                    @php
                                        $enemyCount = $encounter->enemies->count();
                                        $isAvailable = in_array($encounter->status, ['available', 'in_progress'], true);
                                        $isCompleted = $encounter->status === 'completed';
                                        $isLocked = $encounter->status === 'locked';
                                    @endphp

                                    <div style="left: {{ $encounter->x }}%; top: {{ $encounter->y }}%;"
                                        class="group absolute z-20 -translate-x-1/2 -translate-y-1/2 hover:z-50">
                                        <button type="button" data-status="{{ $encounter->status }}"
                                            data-stage="{{ $stage->name }}"
                                            wire:click="selectEncounter({{ $encounter->id }})"
                                            @disabled($isLocked || $isInCombat)
                                            class="flex flex-col items-center gap-1.5 transition hover:scale-110 disabled:cursor-not-allowed disabled:hover:scale-100">
                                            <span
                                                class="flex h-10 w-10 items-center justify-center rounded-full border-2 text-lg shadow-[0_4px_15px_rgba(0,0,0,0.8)] {{ $isAvailable ? 'border-[#c5a46d] bg-[#49351e] text-[#ffe3a8]' : ($isLocked ? 'border-[#777367] bg-[#24241f] text-[#777367]' : 'border-[#8ca878] bg-[#20291d] text-[#b5d49c]') }}">
                                                @if ($isCompleted)
                                                    ✓
                                                @elseif ($isLocked)
                                                    🔒
                                                @else
                                                    ⚔
                                                @endif
                                            </span>
                                        </button>

                                        {{-- Encounter hover information --}}
                                        <x-game.map-tooltip :x="$encounter->x" :y="$encounter->y"
                                            class="w-[280px] rounded-lg border border-[#9b8052] bg-[#171812]/[0.97] p-3">
                                            <div class="mb-1 flex items-center justify-between gap-3">
                                                <h3 class="font-serif text-sm font-bold tracking-wide text-[#f1e5ca]">
                                                    {{ $encounter->name }}
                                                </h3>

                                                <span @class([
                                                    'shrink-0 text-[10px] font-bold uppercase tracking-wider',
                                                    'text-[#e6c17e]' => $isAvailable,
                                                    'text-[#b5d49c]' => $isCompleted,
                                                    'text-[#aaa79a]' => $isLocked,
                                                ])>
                                                    {{ str_replace('_', ' ', $encounter->status) }}
                                                </span>
                                            </div>

                                            <p
                                                class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-[#9d8a69]">
                                                {{ $stage->name }}
                                            </p>

                                            <p class="text-xs leading-relaxed text-[#b9ad95]">
                                                {{ $encounter->description }}
                                            </p>

                                            <div class="mt-3 border-t border-[#746044]/50 pt-2">
                                                <div class="flex items-center justify-between text-[11px]">
                                                    <span class="text-[#8f8776]">
                                                        Opponents
                                                    </span>

                                                    <span class="font-semibold text-[#d8c49e]">
                                                        {{ $enemyCount . ' ' . ($enemyCount === 1 ? 'enemy' : 'enemies') }}
                                                    </span>
                                                </div>
                                            </div>
                                        </x-game.map-tooltip>
                                    </div>
                                @endforeach
                            @endforeach

                        @endif
                    </div>

                    {{-- Map legend --}}
                    <div
                        class="flex flex-wrap items-center gap-5 border-t border-[#8b6b3e]/30 bg-[#201f18] px-5 py-3 text-xs text-[#b9ad95]">

                        <span class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded-full border border-[#e0bd78] bg-[#49351e]"></span>
                            Available
                        </span>

                        <span class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded-full border border-[#8a887d] bg-[#292923]"></span>
                            Locked
                        </span>

                        <span class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded-full border border-[#8ca878] bg-[#263723]"></span>
                            Completed
                        </span>
                    </div>
                </section>

                {{-- Right panel --}}
                <aside class="space-y-6">

                    @if ($mapLevel === 'world')

                        {{-- World regions --}}
                        <section class="rounded-xl border border-[#8b6b3e]/40 bg-[#171812] p-5 shadow-xl">

                            <div class="border-b border-[#8b6b3e]/30 pb-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Exploration
                                </p>

                                <h2 class="mt-1 text-xl font-bold">
                                    Known Regions
                                </h2>

                                <p class="mt-1 text-sm text-[#a99d85]">
                                    Choose a region to begin your exploration.
                                </p>
                            </div>

                            <div class="mt-4 space-y-3">
                                @forelse (collect($regions)->whereIn('id', $discoveredRegionIds) as $region)
                                    <button type="button" wire:click="enterRegion({{ $region->id }})"
                                        class="w-full rounded-lg border border-[#8b6b3e]/40 bg-[#201f18] p-4 text-left transition hover:border-[#c5a46d] hover:bg-[#30291e]">

                                        <h3 class="font-bold text-[#e8dfc9]">
                                            {{ $region->name }}
                                        </h3>

                                        <p class="mt-2 text-sm leading-relaxed text-[#a99d85]">
                                            {{ $region->description }}
                                        </p>
                                    </button>

                                @empty
                                    <p class="text-sm text-[#a99d85]">
                                        No regions have been discovered yet.
                                    </p>
                                @endforelse
                            </div>
                        </section>

                        {{-- Ashen Gate unlock requirements --}}
                        @php
                            $ashenGate = collect($targets)->firstWhere('slug', 'ashen-gate');

                            $regionalBossSlugs = [
                                'bandit-fortress',
                                'ancient-dungeon',
                                'crystal-caverns',
                                'abandoned-mine',
                            ];

                            $completedRegionalBosses = collect($targets)
                                ->whereIn('slug', $regionalBossSlugs)
                                ->where('status', 'completed')
                                ->count();
                        @endphp

                        @if ($ashenGate && $ashenGate->status === 'locked')
                            <section class="rounded-xl border border-[#8b6b3e]/40 bg-[#171812] p-5 shadow-xl">

                                <div class="flex items-center gap-3 border-b border-[#8b6b3e]/30 pb-4">
                                    <span
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-[#8b6b3e]/50 bg-[#30251d] text-xl text-[#d6b477]">
                                        🔒
                                    </span>

                                    <div>
                                        <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                            Locked Location
                                        </p>

                                        <h2 class="mt-1 text-xl font-bold text-[#e8dfc9]">
                                            Ashen Gate
                                        </h2>
                                    </div>
                                </div>

                                <p class="mt-4 text-sm leading-relaxed text-[#b9ad95]">
                                    Defeat all four regional bosses to unlock Ashen Gate.
                                </p>

                                <div class="mt-4">
                                    <div class="mb-2 flex items-center justify-between gap-3">
                                        <span class="text-xs uppercase tracking-wider text-[#a99d85]">
                                            Regional Bosses Defeated
                                        </span>

                                        <span class="text-sm font-bold tabular-nums text-[#e6c17e]">
                                            {{ $completedRegionalBosses }}/4
                                        </span>
                                    </div>

                                    <div class="h-2 overflow-hidden rounded-full bg-[#11120f]">
                                        <div class="h-full rounded-full bg-[#a98b5e] transition-all duration-500"
                                            style="width: {{ ($completedRegionalBosses / 4) * 100 }}%">
                                        </div>
                                    </div>
                                </div>

                            </section>
                        @endif
                    @elseif ($mapLevel === 'region')
                        @php
                            $selectedRegion = collect($regions)->firstWhere('id', $selectedRegionId);
                            $regionTargets = collect($targets)->where('region_id', $selectedRegionId);
                        @endphp

                        {{-- Region overview --}}
                        <section class="rounded-xl border border-[#8b6b3e]/40 bg-[#171812] p-5 shadow-xl">

                            <div class="border-b border-[#8b6b3e]/30 pb-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Region
                                </p>

                                <h2 class="mt-1 text-xl font-bold">
                                    {{ $selectedRegion?->name }}
                                </h2>

                                <p class="mt-2 text-sm leading-relaxed text-[#a99d85]">
                                    {{ $selectedRegion?->description }}
                                </p>
                            </div>

                            <div class="mt-4 space-y-3">

                                @forelse ($regionTargets as $target)
                                    @php
                                        $isAvailable = $target->status === 'available';
                                        $isCompleted = $target->status === 'completed';
                                    @endphp

                                    <button type="button" data-target-id="{{ $target->id }}"
                                        data-status="{{ $target->status }}"
                                        @if ($isAvailable) wire:click="enterLocation({{ $target->id }})" @endif
                                        @disabled(!$isAvailable)
                                        class="w-full rounded-lg border p-3 text-left transition {{ $isAvailable ? 'border-[#c5a46d]/60 bg-[#30291e] hover:border-[#e0bd78] hover:bg-[#393226]' : ($isCompleted ? 'border-[#8ca878]/40 bg-[#20291d]' : 'border-[#55534b]/50 bg-[#1e1e19] cursor-not-allowed opacity-75') }}">

                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-sm font-bold text-[#e8dfc9]">
                                                {{ $target->name }}
                                            </span>

                                            <span class="text-[10px] uppercase tracking-wider text-[#a99d85]">
                                                {{ str_replace('_', ' ', $target->status) }}
                                            </span>
                                        </div>

                                        <p class="mt-1 text-xs text-[#a99d85]">
                                            {{ $target->description }}
                                        </p>

                                        @if ($isAvailable)
                                            <p
                                                class="mt-2 text-[10px] font-semibold uppercase tracking-wider text-[#e6c17e]">
                                                Explore location →
                                            </p>
                                        @elseif ($isCompleted)
                                            <p
                                                class="mt-2 text-[10px] font-semibold uppercase tracking-wider text-[#b5d49c]">
                                                Location completed
                                            </p>
                                        @endif

                                    </button>

                                @empty
                                    <p class="text-sm text-[#a99d85]">
                                        No territories have been discovered in this region.
                                    </p>
                                @endforelse
                            </div>
                        </section>
                    @elseif ($mapLevel === 'target' && $selectedTarget)
                        {{-- Location overview --}}
                        <section class="rounded-xl border border-[#8b6b3e]/40 bg-[#171812] p-5 shadow-xl">

                            <div class="border-b border-[#8b6b3e]/30 pb-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Location
                                </p>

                                <h2 class="mt-1 text-xl font-bold">
                                    {{ $selectedTarget->name }}
                                </h2>

                                <p class="mt-2 text-sm leading-relaxed text-[#a99d85]">
                                    {{ $selectedTarget->description }}
                                </p>
                            </div>

                            <div class="mt-5 space-y-4">
                                @foreach ($selectedTarget->stages as $stage)
                                    <div class="rounded-lg border border-[#8b6b3e]/30 bg-[#201f18] p-4">

                                        <div class="flex items-center justify-between gap-3">
                                            <h3 class="font-semibold text-[#e8dfc9]">
                                                {{ $stage->name }}
                                            </h3>

                                            <span class="text-[10px] uppercase tracking-wider text-[#a99d85]">
                                                {{ str_replace('_', ' ', $stage->status) }}
                                            </span>
                                        </div>

                                        <div class="mt-3 space-y-2">
                                            @foreach ($stage->encounters as $encounter)
                                                <div class="flex items-center justify-between gap-3 text-sm">
                                                    <span class="text-[#c8bea9]">
                                                        {{ $encounter->name }}
                                                    </span>

                                                    <span @class([
                                                        'text-xs uppercase tracking-wider',
                                                        'text-[#e6c17e]' => $encounter->status === 'available',
                                                        'text-[#b5d49c]' => $encounter->status === 'completed',
                                                        'text-[#8f8776]' => $encounter->status === 'locked',
                                                        'text-[#d6c39d]' => $encounter->status === 'in_progress',
                                                    ])>
                                                        {{ str_replace('_', ' ', $encounter->status) }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <p class="mt-5 text-xs leading-relaxed text-[#8f8776]">
                                Select an available encounter on the map to inspect its enemies and begin your battle.
                            </p>
                        </section>
                    @endif
                </aside>
            </div>

            {{-- ENCOUNTER SCREEN --}}
        @elseif ($mapLevel === 'encounter')
            @php
                $encounter = $this->selectedEncounter();
            @endphp

            @if ($encounter)

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(300px,0.8fr)]">

                    {{-- Main encounter panel --}}
                    <section
                        class="relative isolate overflow-hidden rounded-xl border border-[#8b6b3e]/40 bg-[#171812] shadow-xl">

                        {{-- Battlefield background --}}
                        <div class="pointer-events-none absolute inset-0 z-0 bg-cover bg-center"
                            style="background-image: url('{{ asset('images/combat/battlefield.png') }}')">
                        </div>

                        {{-- Dark overlay --}}
                        <div class="pointer-events-none absolute inset-0 z-0 bg-[#171812]/75"></div>

                        {{-- Encounter content --}}
                        <div class="relative z-10">

                            {{-- Header --}}
                            <div
                                class="flex items-center justify-between border-b border-[#8b6b3e]/30 bg-[#201f18] px-5 py-4">

                                <div>
                                    <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                        Encounter
                                    </p>

                                    <h2 class="mt-1 text-2xl font-bold">
                                        {{ $encounter->name }}
                                    </h2>
                                </div>

                                <button type="button" wire:click="returnToTargetMap"
                                    class="shrink-0 rounded-lg border border-[#8b6b3e]/50 bg-[#29251e] px-4 py-2 text-sm font-semibold text-[#d6c39d] transition hover:bg-[#393226]">
                                    ← Return to Map
                                </button>
                            </div>

                            {{-- Main content --}}
                            <div class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-[minmax(0,2fr)_minmax(170px,0.75fr)]">

                                {{-- Enemy list --}}
                                <div class="min-w-0">

                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                                Threat Assessment
                                            </p>

                                            <h3 class="mt-1 text-lg font-bold">
                                                Enemies
                                            </h3>
                                        </div>

                                        <span class="text-xs text-[#a99d85]">
                                            {{ $encounter->enemies->count() }} detected
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 2xl:grid-cols-3">
                                        @foreach ($encounter->enemies as $enemy)
                                            <div wire:key="encounter-enemy-{{ $enemy->id }}"
                                                class="rounded-lg border border-[#8b6b3e]/30 bg-[#211f19] p-3">

                                                <div class="flex items-center gap-3">

                                                    {{-- Enemy portrait --}}
                                                    <div
                                                        class="h-20 w-20 shrink-0 overflow-hidden rounded-md border border-[#9e4940]/40 bg-[#171812]">
                                                        <img src="{{ asset(EnemyPortraitCatalog::get($enemy->enemy_key)) }}"
                                                            alt="{{ $enemy->name }}"
                                                            class="h-full w-full object-cover">
                                                    </div>

                                                    {{-- Enemy information --}}
                                                    <div class="min-w-0 flex-1">

                                                        <div class="flex items-center justify-between gap-2">
                                                            <span
                                                                class="truncate text-sm font-semibold text-[#e8dfc9]">
                                                                {{ $enemy->name }}
                                                            </span>

                                                            <span class="shrink-0 text-[10px] text-[#a99d85]">
                                                                Lv. {{ $enemy->level }}
                                                            </span>
                                                        </div>

                                                        <div
                                                            class="mt-2 flex items-center justify-between gap-2 text-[10px] text-[#a99d85]">
                                                            <span>HP</span>

                                                            <span class="tabular-nums">
                                                                {{ $enemy->current_health }} /
                                                                {{ $enemy->max_health }}
                                                            </span>
                                                        </div>

                                                        <div
                                                            class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#11120f]">
                                                            <div class="h-full rounded-full bg-[#9e4940]"
                                                                style="width: {{ $enemy->max_health > 0 ? ($enemy->current_health / $enemy->max_health) * 100 : 0 }}%">
                                                            </div>
                                                        </div>

                                                        <span class="text-[9px] uppercase tracking-wider"
                                                            x-bind:class="(enemyHealth[{{ $enemy->id }}] ??
                                                                {{ $enemy->current_health }}) <= 0 ?
                                                                '!text-[#8f8776]' :
                                                                'text-[#d6c39d]'">
                                                            <span
                                                                x-text="(enemyHealth[{{ $enemy->id }}] ?? {{ $enemy->current_health }}) <= 0 ? 'Defeated' : 'Alive'">
                                                            </span>
                                                        </span>

                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($encounter->description)
                                        <p
                                            class="mt-4 border-t border-[#8b6b3e]/20 pt-3 text-xs leading-relaxed text-[#a99d85]">
                                            {{ $encounter->description }}
                                        </p>
                                    @endif
                                </div>

                                {{-- Encounter actions --}}
                                <div
                                    class="flex flex-col border-t border-[#8b6b3e]/30 pt-4 lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">

                                    <div>
                                        <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                            Actions
                                        </p>

                                        <h3 class="mt-1 text-lg font-bold">
                                            Encounter
                                        </h3>
                                    </div>

                                    <div class="mt-4 flex flex-col gap-2">

                                        @if ($encounter->status === 'available')
                                            <button type="button" wire:click="startBattle"
                                                wire:loading.attr="disabled" wire:target="startBattle"
                                                class="w-full rounded-lg border border-[#a98b5e] bg-[#6d382e] px-4 py-3 text-sm font-bold text-[#f1dfc3] transition hover:bg-[#824438] disabled:cursor-not-allowed disabled:opacity-50">

                                                <span wire:loading.remove wire:target="startBattle">
                                                    ⚔ Start Battle
                                                </span>

                                                <span wire:loading wire:target="startBattle">
                                                    Preparing...
                                                </span>
                                            </button>

                                            <button type="button" wire:click="returnToTargetMap"
                                                class="w-full rounded-lg border border-[#8b6b3e]/50 bg-[#29251e] px-4 py-2.5 text-sm font-semibold text-[#d6c39d] transition hover:bg-[#393226]">
                                                Return to Map
                                            </button>
                                        @elseif ($encounter->status === 'in_progress')
                                            <div
                                                class="rounded-lg border border-[#a98b5e]/40 bg-[#30291e] p-3 text-xs leading-relaxed text-[#d6c39d]">
                                                This encounter is currently in progress.
                                            </div>
                                        @elseif ($encounter->status === 'completed')
                                            <div
                                                class="rounded-lg border border-[#8ca878]/40 bg-[#20291d] p-3 text-xs leading-relaxed text-[#b5d49c]">
                                                This encounter has been completed.
                                            </div>

                                            <button type="button" wire:click="returnToTargetMap"
                                                class="w-full rounded-lg border border-[#8b6b3e]/50 bg-[#29251e] px-4 py-2.5 text-sm font-semibold text-[#d6c39d] transition hover:bg-[#393226]">
                                                Return to Map
                                            </button>
                                        @endif
                                    </div>

                                    <div class="mt-auto pt-5">
                                        <p class="text-[10px] uppercase tracking-wider text-[#8f8776]">
                                            Encounter Status
                                        </p>

                                        <p class="mt-1 text-sm font-semibold uppercase tracking-wider text-[#d6c39d]">
                                            {{ str_replace('_', ' ', $encounter->status) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                    </section>

                    {{-- Right sidebar --}}
                    <aside>
                        <section class="overflow-hidden rounded-xl border border-[#8b6b3e]/40 bg-[#171812] shadow-xl">

                            <div class="border-b border-[#8b6b3e]/30 bg-[#201f18] px-5 py-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Overview
                                </p>

                                <h3 class="mt-1 text-xl font-bold">
                                    Encounter Overview
                                </h3>
                            </div>

                            <div class="space-y-4 p-5">

                                <div>
                                    <p class="text-xs uppercase tracking-wider text-[#a99d85]">
                                        Encounter
                                    </p>

                                    <p class="mt-1 font-semibold text-[#e8dfc9]">
                                        {{ $encounter->name }}
                                    </p>
                                </div>

                                @if ($encounter->description)
                                    <div>
                                        <p class="text-xs uppercase tracking-wider text-[#a99d85]">
                                            Description
                                        </p>

                                        <p class="mt-2 text-sm leading-relaxed text-[#b9ad95]">
                                            {{ $encounter->description }}
                                        </p>
                                    </div>
                                @endif

                                <div class="border-t border-[#8b6b3e]/30 pt-4">

                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-sm text-[#a99d85]">
                                            Status
                                        </span>

                                        <span @class([
                                            'text-xs font-semibold uppercase tracking-wider',
                                            'text-[#e6c17e]' => $encounter->status === 'available',
                                            'text-[#b5d49c]' => $encounter->status === 'completed',
                                            'text-[#d6c39d]' => $encounter->status === 'in_progress',
                                            'text-[#8f8776]' => $encounter->status === 'locked',
                                        ])>
                                            {{ str_replace('_', ' ', $encounter->status) }}
                                        </span>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between gap-3">
                                        <span class="text-sm text-[#a99d85]">
                                            Enemies
                                        </span>

                                        <span class="text-sm font-semibold text-[#e8dfc9]">
                                            {{ $encounter->enemies->count() }}
                                        </span>
                                    </div>
                                </div>

                                <div class="border-t border-[#8b6b3e]/30 pt-4">
                                    <p class="text-xs uppercase tracking-wider text-[#a99d85]">
                                        Threats
                                    </p>

                                    <div class="mt-3 space-y-3">
                                        @foreach ($encounter->enemies as $enemy)
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-sm text-[#c8bea9]">
                                                    {{ $enemy->name }}
                                                </span>

                                                <span class="text-xs text-[#a99d85]">
                                                    Lv. {{ $enemy->level }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </section>
                    </aside>
                </div>
            @else
                <section class="rounded-xl border border-[#8b6b3e]/40 bg-[#171812] p-8 text-center shadow-xl">

                    <h2 class="text-xl font-bold">
                        No Encounter Selected
                    </h2>

                    <p class="mt-2 text-sm text-[#a99d85]">
                        Return to the location map and select an available encounter.
                    </p>

                    <button type="button" wire:click="returnToTargetMap"
                        class="mt-5 rounded-lg border border-[#8b6b3e]/50 bg-[#29251e] px-5 py-3 font-semibold text-[#d6c39d] transition hover:bg-[#393226]">
                        Return to Map
                    </button>
                </section>

            @endif

            {{-- COMBAT SCREEN --}}
        @elseif ($mapLevel === 'combat')
            @php
                $encounter = $this->selectedEncounter();
            @endphp

            @if ($encounter)

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(300px,0.8fr)]">

                    {{-- Main combat panel --}}
                    <section
                        class="relative isolate overflow-hidden rounded-xl border border-[#8b6b3e]/40 bg-[#171812] shadow-xl">

                        {{-- Battlefield background --}}
                        <div class="pointer-events-none absolute inset-0 z-0 bg-cover bg-center"
                            style="background-image: url('{{ asset('images/combat/battlefield.png') }}')">
                        </div>

                        {{-- Dark overlay --}}
                        <div class="pointer-events-none absolute inset-0 z-0 bg-[#171812]/75"></div>

                        {{-- Combat content --}}
                        <div class="relative z-10">

                            {{-- Header --}}
                            <div
                                class="flex items-center justify-between border-b border-[#8b6b3e]/30 bg-[#201f18] px-5 py-4">

                                <div>
                                    <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                        Combat
                                    </p>

                                    <h2 class="mt-1 text-2xl font-bold">
                                        {{ $encounter->name }}
                                    </h2>
                                </div>

                                @if ($combatOutcome === 'victory')
                                    <span
                                        class="rounded-full border border-[#8ca878]/50 bg-[#263723] px-4 py-2 text-xs font-bold uppercase tracking-wider text-[#b5d49c]">
                                        Victory
                                    </span>
                                @elseif ($combatOutcome === 'defeat' && $showDefeatOutcome)
                                    <span
                                        class="rounded-full border border-[#a94d40]/50 bg-[#46251f] px-4 py-2 text-xs font-bold uppercase tracking-wider text-[#e7a59a]">
                                        Defeat
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-2 rounded-full border border-[#a94d40]/50 bg-[#46251f] px-4 py-2 text-xs font-bold uppercase tracking-wider text-[#e7a59a]">
                                        <span class="h-2 w-2 animate-pulse rounded-full bg-[#c75a4b]"></span>
                                        Battle in Progress
                                    </span>
                                @endif
                            </div>

                            {{-- Battlefield and actions --}}
                            <div class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-[minmax(0,2fr)_minmax(170px,0.75fr)]">

                                {{-- Enemy list --}}
                                <div class="relative z-10 min-w-0">

                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                                Battlefield
                                            </p>

                                            <h3 class="mt-1 text-lg font-bold">
                                                Enemies
                                            </h3>
                                        </div>

                                        <span class="text-xs text-[#a99d85]">
                                            {{ $encounter->enemies->where('status', 'alive')->count() }} remaining
                                        </span>
                                    </div>

                                    @if ($combatOutcome === 'victory')
                                        <div
                                            class="flex min-h-0 flex-col items-center justify-center rounded-lg border border-[#8ca878]/40 bg-[#20291d] px-4 py-4 text-center">

                                            <span class="text-3xl text-[#b5d49c]">
                                                ✓
                                            </span>

                                            <h3 class="mt-2 text-lg font-bold text-[#e8dfc9]">
                                                Battle Won
                                            </h3>

                                            <p class="mt-1 text-xs text-[#b9c9a7]">
                                                All enemies have been defeated.
                                            </p>

                                            <div
                                                class="mt-4 w-full rounded-lg border border-[#8ca878]/30 bg-[#171f16] p-3">
                                                <h4
                                                    class="text-xs font-semibold uppercase tracking-wider text-[#b5d49c]">
                                                    Rewards Earned
                                                </h4>

                                                <div class="mt-3 flex flex-wrap items-center justify-center gap-6">

                                                    {{-- Experience --}}
                                                    <div class="text-center">
                                                        <p class="text-lg font-bold text-[#e8dfc9]">
                                                            +{{ $combatRewards['experience'] }} XP
                                                        </p>
                                                        <p class="text-[10px] text-[#b9c9a7]">
                                                            Experience
                                                        </p>
                                                    </div>

                                                    {{-- Gold --}}
                                                    <div class="text-center">
                                                        <p class="text-lg font-bold text-[#e8dfc9]">
                                                            +{{ $combatRewards['gold'] }} Gold
                                                        </p>
                                                        <p class="text-[10px] text-[#b9c9a7]">
                                                            Gold
                                                        </p>
                                                    </div>

                                                    {{-- Equipment --}}
                                                    @if (!empty($combatRewards['equipment']))
                                                        @php
                                                            $rewardEquipment = isset($combatRewards['equipment'])
                                                                ? EquipmentCatalog::get($combatRewards['equipment'])
                                                                : null;
                                                        @endphp

                                                        @if ($rewardEquipment)
                                                            <div
                                                                class="flex items-center gap-3 border-l border-[#8ca878]/30 pl-6">
                                                                <div
                                                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-md border border-[#8ca878]/40 bg-[#100d0a] p-2">
                                                                    <img src="{{ asset('images/equipment/' . $combatRewards['equipment'] . '.png') }}"
                                                                        alt="{{ $rewardEquipment['name'] }}"
                                                                        class="h-full w-full object-contain">
                                                                </div>

                                                                <div class="text-left">
                                                                    <p
                                                                        class="text-[10px] uppercase tracking-wider text-[#b9c9a7]">
                                                                        Equipment Unlocked
                                                                    </p>

                                                                    <p class="text-sm font-bold text-[#e8dfc9]">
                                                                        {{ $rewardEquipment['name'] }}
                                                                    </p>

                                                                    <div class="text-xs text-green-400">
                                                                        @foreach ($rewardEquipment['bonuses'] as $bonus)
                                                                            <p>{{ $bonus }}</p>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    @endif

                                                </div>
                                            </div>
                                        </div>
                                    @elseif ($combatOutcome === 'defeat' && $showDefeatOutcome)
                                        <div
                                            class="flex min-h-0 flex-col items-center justify-center rounded-lg border border-[#a94d40]/40 bg-[#30201d] px-4 py-3 text-center">

                                            <span class="text-3xl text-[#e7a59a]">
                                                ✕
                                            </span>

                                            <h3 class="mt-2 text-lg font-bold text-[#e7a59a]">
                                                Battle Lost
                                            </h3>

                                            <p class="mt-1 text-xs text-[#c99a91]">
                                                Your hero has been defeated.
                                            </p>
                                        </div>
                                    @else
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 2xl:grid-cols-3">

                                            @foreach ($encounter->enemies as $enemy)
                                                <button type="button" wire:key="combat-enemy-{{ $enemy->id }}"
                                                    wire:click="selectEnemy({{ $enemy->id }})"
                                                    @disabled($enemy->status !== 'alive' || !$isInCombat)
                                                    class="w-full rounded-lg border p-3 text-left transition {{ $selectedEnemyId === $enemy->id ? 'border-[#c5a46d] bg-[#30291e] ring-1 ring-[#c5a46d]/30' : 'border-[#8b6b3e]/30 bg-[#211f19] hover:border-[#a98b5e]/60 hover:bg-[#29251e]' }}"
                                                    x-bind:class="(enemyHealth[{{ $enemy->id }}] ??
                                                        {{ $enemy->current_health }}) <=
                                                    0 ? '!border-[#55534b] !bg-[#1b1b17] !ring-0 !opacity-50' : ''">

                                                    <div class="flex items-center gap-3">

                                                        {{-- Enemy portrait --}}
                                                        <div
                                                            class="h-20 w-20 shrink-0 overflow-hidden rounded-md border border-[#9e4940]/40 bg-[#171812]">
                                                            <img src="{{ asset(EnemyPortraitCatalog::get($enemy->enemy_key)) }}"
                                                                alt="{{ $enemy->name }}"
                                                                class="h-full w-full object-cover">
                                                        </div>

                                                        {{-- Enemy information --}}
                                                        <div class="min-w-0 flex-1">

                                                            <div class="flex items-center justify-between gap-2">
                                                                <span
                                                                    class="truncate text-sm font-semibold text-[#e8dfc9]">
                                                                    {{ $enemy->name }}
                                                                </span>

                                                                <span class="shrink-0 text-[10px] text-[#a99d85]">
                                                                    Lv. {{ $enemy->level }}
                                                                </span>
                                                            </div>

                                                            <div
                                                                class="mt-2 flex items-center justify-between gap-2 text-[10px] text-[#a99d85]">
                                                                <span>HP</span>

                                                                <span class="tabular-nums">
                                                                    <span
                                                                        x-text="enemyHealth[{{ $enemy->id }}] ?? {{ $enemy->current_health }}"></span>
                                                                    / {{ $enemy->max_health }}
                                                                </span>
                                                            </div>

                                                            <div
                                                                class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#11120f]">
                                                                <div class="h-full rounded-full bg-[#9e4940] transition-all duration-500 ease-out"
                                                                    x-bind:style="`width: ${Math.max(0, Math.min(100, ((enemyHealth[{{ $enemy->id }}] ?? {{ $enemy->current_health }}) / {{ $enemy->max_health > 0 ? $enemy->max_health : 1 }}) * 100))}%`">
                                                                </div>
                                                            </div>

                                                            <div class="mt-2 flex items-center justify-between gap-2">

                                                                <span class="text-[9px] uppercase tracking-wider"
                                                                    x-bind:class="(enemyHealth[{{ $enemy->id }}] ??
                                                                        {{ $enemy->current_health }}) <= 0 ?
                                                                        '!text-[#8f8776]' : 'text-[#d6c39d]'">
                                                                    <span
                                                                        x-text="(enemyHealth[{{ $enemy->id }}] ?? {{ $enemy->current_health }}) <= 0 ? 'Defeated' : 'Alive'">
                                                                    </span>
                                                                </span>

                                                                @if ($selectedEnemyId === $enemy->id)
                                                                    <span
                                                                        class="text-[9px] font-bold uppercase tracking-wider text-[#e6c17e]">
                                                                        Selected
                                                                    </span>
                                                                @endif

                                                            </div>
                                                        </div>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>

                                        <p class="mt-4 text-[11px] leading-relaxed text-[#8f8776]">
                                            Select an enemy and attack. Each round is resolved automatically.
                                        </p>

                                    @endif
                                </div>

                                {{-- Battle controls --}}
                                <div
                                    class="relative z-10 flex flex-col border-t border-[#8b6b3e]/30 pt-4 lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">

                                    <div class="mb-3">
                                        <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                            Actions
                                        </p>

                                        <h3 class="mt-1 text-lg font-bold">
                                            Hero
                                        </h3>
                                    </div>

                                    @if ($combatOutcome === 'victory')
                                        <button type="button" wire:click="returnToTargetMap"
                                            class="mt-3 w-full rounded-lg border border-[#a9c58b] bg-[#365c35] px-4 py-3 text-sm font-bold text-[#e5f4ce] transition hover:bg-[#477345]">
                                            Return to Map
                                        </button>
                                    @elseif ($combatOutcome === 'defeat' && $showDefeatOutcome)
                                        <div
                                            class="flex flex-1 flex-col items-center justify-center rounded-lg border border-[#a94d40]/40 bg-[#30201d] p-4 text-center">

                                            <p class="text-sm leading-relaxed text-[#d6b1a8]">
                                                Your journey is not over. Return to the tavern and prepare for another
                                                attempt.
                                            </p>

                                            <button type="button" wire:click="returnToTavern"
                                                class="mt-5 w-full rounded-lg border border-[#c47b6e] bg-[#71372f] px-4 py-3 text-sm font-bold text-[#f1d6ce] transition hover:bg-[#87463c]">
                                                Return to Tavern
                                            </button>
                                        </div>
                                    @else
                                        {{-- Hero combat panel and actions --}}
                                        <div class="rounded-lg border border-[#8ca878]/40 bg-[#20291d]/70 p-3">

                                            {{-- Hero information --}}
                                            <div class="flex items-center gap-3">

                                                {{-- Hero portrait --}}
                                                <div
                                                    class="flex h-20 w-20 shrink-0 items-center justify-center rounded-md border border-[#8ca878]/40 bg-[#171812]">

                                                    <div
                                                        class="h-20 w-20 shrink-0 overflow-hidden rounded-md border border-[#8ca878]/40 bg-[#171812]">
                                                        <img src="{{ asset('images/heroes/default.png') }}"
                                                            alt="Hero avatar" class="h-full w-full object-cover">
                                                    </div>
                                                </div>

                                                {{-- Hero information --}}
                                                <div class="min-w-0 flex-1">

                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="truncate text-sm font-semibold text-[#e8dfc9]">
                                                            {{ $hero->name }}
                                                        </span>

                                                        <span class="shrink-0 text-[10px] text-[#a99d85]">
                                                            Lv. {{ $hero->level }}
                                                        </span>
                                                    </div>

                                                    <div
                                                        class="mt-2 flex items-center justify-between gap-2 text-[10px] text-[#a99d85]">
                                                        <span>HP</span>

                                                        <span class="tabular-nums">
                                                            <span x-text="heroHealth"></span>
                                                            / {{ $hero->max_health }}
                                                        </span>
                                                    </div>

                                                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#11120f]">
                                                        <div class="h-full rounded-full bg-[#8ca878] transition-all duration-500 ease-out"
                                                            x-bind:style="`width: ${Math.max(0, Math.min(100, (heroHealth / {{ $hero->max_health > 0 ? $hero->max_health : 1 }}) * 100))}%`">
                                                        </div>
                                                    </div>

                                                    <div class="mt-2 flex items-center justify-between gap-2">
                                                        <span
                                                            class="text-[9px] uppercase tracking-wider text-[#b5d49c]">
                                                            Hero
                                                        </span>

                                                        <span
                                                            class="text-[9px] font-bold uppercase tracking-wider text-[#b5d49c]">
                                                            Attacker
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Combat actions --}}
                                            <div class="mt-3 flex gap-2 border-t border-[#8ca878]/25 pt-3">

                                                <button type="button" wire:click="attack"
                                                    wire:loading.attr="disabled" wire:target="attack"
                                                    @disabled(!$selectedEnemyId || !$isInCombat) x-bind:disabled="isPlaying"
                                                    class="flex-1 rounded-lg border border-[#a98b5e] bg-[#6d382e] px-3 py-2 text-xs font-bold text-[#f1dfc3] transition hover:bg-[#824438] disabled:cursor-not-allowed disabled:opacity-40">

                                                    <span wire:loading.remove wire:target="attack">
                                                        ⚔ Attack
                                                    </span>

                                                    <span wire:loading wire:target="attack">
                                                        Resolving...
                                                    </span>
                                                </button>

                                                <button type="button" wire:click="openRetreatConfirmation"
                                                    wire:loading.attr="disabled" wire:target="attack"
                                                    @disabled(!$isInCombat) x-bind:disabled="isPlaying"
                                                    class="flex-1 rounded-lg border border-[#777367]/50 bg-[#292822] px-3 py-2 text-xs font-bold text-[#c8bea9] transition hover:bg-[#38352d] disabled:cursor-not-allowed disabled:opacity-40">

                                                    Retreat
                                                </button>

                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Combat log --}}
                            <div class="border-t border-[#8b6b3e]/30">

                                <div class="flex items-center justify-between bg-[#201f18] px-5 py-3">
                                    <div>
                                        <p class="text-[10px] uppercase tracking-[0.2em] text-[#a98b5e]">
                                            Journal
                                        </p>

                                        <h3 class="mt-0.5 text-base font-bold">
                                            Combat Log
                                        </h3>
                                    </div>

                                    <span class="text-[10px] uppercase tracking-wider text-[#8f8776]">
                                        Battle events
                                    </span>
                                </div>

                                <div x-ref="combatLog"
                                    class="max-h-52 space-y-2 overflow-y-auto px-5 py-4 text-xs scrollbar-thin [scrollbar-color:#8b6b3e_#171812] [&::-webkit-scrollbar]:w-2 [&::-webkit-scrollbar-track]:rounded-full [&::-webkit-scrollbar-track]:bg-[#11120f] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#8b6b3e] [&::-webkit-scrollbar-thumb:hover]:bg-[#c5a46d]">

                                    <template x-for="(entry, index) in visibleLog"
                                        :key="`${index}-${entry.type}-${entry.enemy_id ?? 'none'}`">

                                        <div class="rounded-r-md border-l-2 px-3 py-2 leading-relaxed transition-colors"
                                            :class="{
                                                'border-[#8ca878] bg-[#263326]/50': entry.attacker === 'hero',
                                                'border-[#b96b60] bg-[#382522]/50': entry.attacker === 'enemy',
                                                'border-[#a98b5e] bg-[#30291e]/50': entry.attacker === 'effect'
                                            }">

                                            {{-- Normal attack --}}
                                            <template x-if="entry.type === 'attack'">

                                                <div class="flex items-start gap-2.5">

                                                    <div class="h-9 w-9 shrink-0 overflow-hidden rounded-md border"
                                                        :class="entry.attacker === 'hero' ?
                                                            'border-[#8ca878]/40 bg-[#20291d]' :
                                                            'border-[#9e4940]/40 bg-[#2b1c19]'">

                                                        <template x-if="entry.attacker === 'hero'">
                                                            <img src="{{ asset('images/heroes/default.png') }}"
                                                                alt="Hero" class="h-full w-full object-cover">
                                                        </template>

                                                        <template x-if="entry.attacker === 'enemy'">
                                                            <img :src="entry.portrait" :alt="entry.name"
                                                                class="h-full w-full object-cover">
                                                        </template>
                                                    </div>

                                                    <div class="min-w-0 flex-1">

                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold"
                                                                :class="entry.attacker === 'hero' ?
                                                                    'text-[#d6bd83]' :
                                                                    'text-[#d58b83]'"
                                                                x-text="entry.attacker === 'hero' ? 'Hero' : entry.name">
                                                            </span>

                                                            <span class="text-[#8f8776]">·</span>

                                                            <span
                                                                class="rounded px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider"
                                                                :class="{
                                                                    'bg-[#80652d]/25 text-[#f0d58c]': entry
                                                                        .outcome === 'critical_hit',
                                                                    'bg-[#80652d]/20 text-[#d9bd79]': entry
                                                                        .outcome === 'perfect_strike',
                                                                    'bg-[#9b592d]/20 text-[#e6a36e]': entry
                                                                        .outcome === 'heavy_strike',
                                                                    'bg-[#77715f]/15 text-[#c2b9a5]': entry
                                                                        .outcome === 'normal_hit',
                                                                    'bg-[#805b3b]/20 text-[#c49a76]': entry
                                                                        .outcome === 'awkward_attack',
                                                                    'bg-[#53616a]/25 text-[#aabac3]': entry
                                                                        .outcome === 'deflected_attack',
                                                                    'bg-[#55534b]/30 text-[#96938a]': entry
                                                                        .outcome === 'miss'
                                                                }"
                                                                x-text="{
                                        critical_hit: '✦ Critical',
                                        perfect_strike: '✦ Perfect',
                                        heavy_strike: '⚔ Heavy',
                                        normal_hit: 'Hit',
                                        awkward_attack: 'Awkward',
                                        deflected_attack: 'Deflected',
                                        miss: 'Miss'
                                    }[entry.outcome] ?? entry.outcome.replaceAll('_', ' ')">
                                                            </span>
                                                        </div>

                                                        <div
                                                            class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                            <span class="text-[#b9ad95]"
                                                                x-text="entry.attacker === 'hero'
                                        ? `attacked ${entry.name}`
                                        : 'attacked you'">
                                                            </span>

                                                            <template x-if="entry.damage > 0">
                                                                <span class="font-semibold tabular-nums text-[#e6a36e]"
                                                                    x-text="`${entry.damage} damage`">
                                                                </span>
                                                            </template>

                                                            <template x-if="entry.outcome === 'miss'">
                                                                <span class="font-semibold text-[#96938a]">
                                                                    No damage
                                                                </span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- Active ability --}}
                                            <template x-if="entry.type === 'ability'">

                                                <div class="flex items-start gap-2.5">

                                                    {{-- Enemy portrait --}}
                                                    <div
                                                        class="h-9 w-9 shrink-0 overflow-hidden rounded-md border border-[#9e4940]/40 bg-[#2b1c19]">
                                                        <img :src="entry.portrait" :alt="entry.name"
                                                            class="h-full w-full object-cover">
                                                    </div>

                                                    <div class="min-w-0 flex-1">

                                                        {{-- Enemy name --}}
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-[#d58b83]"
                                                                x-text="entry.name">
                                                            </span>

                                                            <span
                                                                class="rounded bg-[#80513e]/25 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#e6a36e]">
                                                                Uses ability
                                                            </span>
                                                        </div>

                                                        {{-- Ability information --}}
                                                        <div class="mt-1 flex items-center gap-2">

                                                            <div
                                                                class="h-7 w-7 shrink-0 overflow-hidden rounded border border-[#b96b60]/40 bg-[#2b1c19]">
                                                                <template x-if="entry.ability_portrait">
                                                                    <img :src="entry.ability_portrait"
                                                                        :alt="entry.ability_name"
                                                                        class="h-full w-full object-cover">
                                                                </template>

                                                                <template x-if="!entry.ability_portrait">
                                                                    <div
                                                                        class="flex h-full w-full items-center justify-center text-sm text-[#d58b83]">
                                                                        ✦
                                                                    </div>
                                                                </template>
                                                            </div>

                                                            <div class="min-w-0 flex-1">
                                                                <p class="font-semibold text-[#e0c58d]"
                                                                    x-text="entry.ability_name ?? entry.name">
                                                                </p>

                                                                <p class="text-[10px] text-[#8f8776]"
                                                                    x-show="entry.ability_description"
                                                                    x-text="entry.ability_description">
                                                                </p>
                                                            </div>
                                                        </div>

                                                        {{-- Ability result --}}
                                                        <div
                                                            class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">

                                                            <span class="text-[#b9ad95]">
                                                                used against you
                                                            </span>

                                                            <template x-if="entry.damage > 0">
                                                                <span class="font-semibold tabular-nums text-[#e6a36e]"
                                                                    x-text="`${entry.damage} damage`">
                                                                </span>
                                                            </template>

                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- Passive ability --}}
                                            <template x-if="entry.type === 'passive'">

                                                <div class="flex items-start gap-2.5">

                                                    {{-- Enemy portrait --}}
                                                    <div
                                                        class="h-9 w-9 shrink-0 overflow-hidden rounded-md border border-[#8ca878]/40 bg-[#20291d]">
                                                        <img :src="entry.portrait" :alt="entry.name"
                                                            class="h-full w-full object-cover">
                                                    </div>

                                                    <div class="min-w-0 flex-1">

                                                        {{-- Enemy name --}}
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-[#b5c99a]"
                                                                x-text="entry.enemy_name ?? entry.name">
                                                            </span>

                                                            <span
                                                                class="rounded bg-[#536b42]/25 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#b5c99a]">
                                                                Passive
                                                            </span>
                                                        </div>

                                                        {{-- Passive ability information --}}
                                                        <div class="mt-1 flex items-center gap-2">

                                                            <div
                                                                class="h-7 w-7 shrink-0 overflow-hidden rounded border border-[#8ca878]/40 bg-[#20291d]">
                                                                <template x-if="entry.ability_portrait">
                                                                    <img :src="entry.ability_portrait"
                                                                        :alt="entry.ability_name"
                                                                        class="h-full w-full object-cover">
                                                                </template>

                                                                <template x-if="!entry.ability_portrait">
                                                                    <div
                                                                        class="flex h-full w-full items-center justify-center text-sm text-[#a9c28d]">
                                                                        ◈
                                                                    </div>
                                                                </template>
                                                            </div>

                                                            <div class="min-w-0 flex-1">
                                                                <p class="font-semibold text-[#b5c99a]"
                                                                    x-text="entry.ability_name ?? entry.name">
                                                                </p>

                                                                <p class="text-[10px] text-[#8f8776]"
                                                                    x-show="entry.ability_description"
                                                                    x-text="entry.ability_description">
                                                                </p>
                                                            </div>
                                                        </div>

                                                        {{-- Passive ability result --}}
                                                        <div
                                                            class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                            <span class="text-[#b9ad95]">
                                                                activated
                                                            </span>

                                                            <template x-if="entry.heal > 0">
                                                                <span class="font-semibold tabular-nums text-[#a9c98a]"
                                                                    x-text="`restored ${entry.heal} health`">
                                                                </span>
                                                            </template>

                                                            <template x-if="!entry.heal">
                                                                <span class="text-[#b9ad95]">
                                                                    passive effect activated
                                                                </span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- Effect applied --}}
                                            <template x-if="entry.type === 'effect_applied'">

                                                <div class="flex items-start gap-2.5">
                                                    <div
                                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-[#9c8050]/40 bg-[#30291e] text-lg text-[#d2b477]">
                                                        ⟡
                                                    </div>

                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-[#d2b477]"
                                                                x-text="entry.name">
                                                            </span>

                                                            <span
                                                                class="rounded bg-[#80652d]/25 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#e0c58d]">
                                                                Effect applied
                                                            </span>
                                                        </div>

                                                        <div
                                                            class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                            <span class="text-[#b9ad95]"
                                                                x-text="`${entry.effect.replaceAll('_', ' ')} applied to ${entry.target}`">
                                                            </span>

                                                            <template x-if="entry.amount !== undefined">
                                                                <span class="text-[#d2b477]"
                                                                    x-text="`${entry.amount} strength`">
                                                                </span>
                                                            </template>

                                                            <template x-if="entry.duration !== undefined">
                                                                <span class="text-[#8f8776]"
                                                                    x-text="`${entry.duration} turns`">
                                                                </span>
                                                            </template>

                                                            <template x-if="entry.stat">
                                                                <span class="text-[#d2b477]" x-text="entry.stat">
                                                                </span>
                                                            </template>

                                                            <template x-if="entry.control_type">
                                                                <span class="text-[#d2b477]"
                                                                    x-text="entry.control_type">
                                                                </span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- Effect tick --}}
                                            <template x-if="entry.type === 'effect_tick'">

                                                <div class="flex items-start gap-2.5">
                                                    <div
                                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-[#9e4940]/40 bg-[#2b1c19] text-lg text-[#d58b83]">
                                                        ☠
                                                    </div>

                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-[#d58b83]"
                                                                x-text="entry.name.replaceAll('_', ' ')">
                                                            </span>

                                                            <span
                                                                class="rounded bg-[#80513e]/25 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#e6a36e]">
                                                                Effect tick
                                                            </span>
                                                        </div>

                                                        <div
                                                            class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                            <span class="text-[#b9ad95]"
                                                                x-text="`dealt damage to ${entry.target}`">
                                                            </span>

                                                            <span class="font-semibold tabular-nums text-[#e6a36e]"
                                                                x-text="`${entry.damage} damage`">
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- Effect expired --}}
                                            <template x-if="entry.type === 'effect_expired'">

                                                <div class="flex items-start gap-2.5">
                                                    <div
                                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-[#77715f]/40 bg-[#25241f] text-lg text-[#aaa18d]">
                                                        ◌
                                                    </div>

                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-semibold text-[#c2b9a5]"
                                                                x-text="entry.name.replaceAll('_', ' ')">
                                                            </span>

                                                            <span
                                                                class="rounded bg-[#55534b]/30 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#aaa18d]">
                                                                Effect expired
                                                            </span>
                                                        </div>

                                                        <div class="mt-1 text-[11px] text-[#b9ad95]"
                                                            x-text="`${entry.effect.replaceAll('_', ' ')} effect expired on ${entry.target}`">
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                        </div>
                                    </template>

                                    <p x-show="visibleLog.length === 0" class="text-[#8f8776]">
                                        No recent events. Your journey awaits.
                                    </p>
                                </div>
                            </div>

                    </section>

                    {{-- Right sidebar --}}
                    <aside>
                        <section class="overflow-hidden rounded-xl border border-[#8b6b3e]/40 bg-[#171812] shadow-xl">

                            <div class="border-b border-[#8b6b3e]/30 bg-[#201f18] px-5 py-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-[#a98b5e]">
                                    Overview
                                </p>

                                <h3 class="mt-1 text-xl font-bold">
                                    Encounter Overview
                                </h3>
                            </div>

                            <div class="space-y-4 p-5">

                                <div>
                                    <p class="text-xs uppercase tracking-wider text-[#a99d85]">
                                        Encounter
                                    </p>

                                    <p class="mt-1 font-semibold text-[#e8dfc9]">
                                        {{ $encounter->name }}
                                    </p>
                                </div>

                                @if ($encounter->description)
                                    <div>
                                        <p class="text-xs uppercase tracking-wider text-[#a99d85]">
                                            Description
                                        </p>

                                        <p class="mt-2 text-sm leading-relaxed text-[#b9ad95]">
                                            {{ $encounter->description }}
                                        </p>
                                    </div>
                                @endif

                                <div class="border-t border-[#8b6b3e]/30 pt-4">

                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-sm text-[#a99d85]">
                                            Status
                                        </span>

                                        <span @class([
                                            'text-xs font-semibold uppercase tracking-wider',
                                            'text-[#e6c17e]' => $encounter->status === 'available',
                                            'text-[#b5d49c]' => $encounter->status === 'completed',
                                            'text-[#d6c39d]' => $encounter->status === 'in_progress',
                                            'text-[#8f8776]' => $encounter->status === 'locked',
                                        ])>
                                            {{ str_replace('_', ' ', $encounter->status) }}
                                        </span>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between gap-3">
                                        <span class="text-sm text-[#a99d85]">
                                            Enemies
                                        </span>

                                        <span class="text-sm font-semibold text-[#e8dfc9]">
                                            {{ $encounter->enemies->count() }}
                                        </span>
                                    </div>
                                </div>

                                <div class="border-t border-[#8b6b3e]/30 pt-4">

                                    <p class="text-xs uppercase tracking-wider text-[#a99d85]">
                                        Threats
                                    </p>

                                    <div class="mt-3 space-y-3">
                                        @foreach ($encounter->enemies as $enemy)
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-sm text-[#c8bea9]">
                                                    {{ $enemy->name }}
                                                </span>

                                                <span class="text-xs text-[#a99d85]">
                                                    Lv. {{ $enemy->level }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </section>
                    </aside>
                </div>
            @else
                <section class="rounded-xl border border-[#8b6b3e]/40 bg-[#171812] p-8 text-center shadow-xl">

                    <h2 class="text-xl font-bold">
                        No Encounter Selected
                    </h2>

                    <p class="mt-2 text-sm text-[#a99d85]">
                        No active encounter could be found.
                    </p>
                </section>

            @endif

        @endif
    </div>

    {{-- Retreat confirmation --}}
    <x-game.confirmation-modal :show="$showRetreatConfirmation" eyebrow="A dangerous decision" title="Retreat from Battle?"
        confirm-text="Confirm Retreat" cancel-text="Continue Battle" confirm-action="confirmRetreat"
        cancel-action="cancelRetreatConfirmation">

        <p>
            Are you sure you want to abandon this encounter?
            All enemies will recover their health and the encounter
            progress will be lost.
        </p>

        <p class="mt-3 font-semibold text-red-400">
            Your Hero's current health will not be restored.
        </p>
    </x-game.confirmation-modal>

    {{-- Ready quests info --}}
    <x-game.confirmation-modal :show="$isQuestReadyModalOpen" eyebrow="A New Opportunity" title="Quest Ready"
        close-text="Continue"
        close-alpine-action="$wire.closeQuestReadyModal().then(() => {
        if (pendingLevelUp !== null) {
            levelUp = pendingLevelUp;
            pendingLevelUp = null;
            showLevelUpModal = true;
        }
    })">
        <x-slot:header>
            <div class="text-center">
                <div
                    class="mx-auto flex h-20 w-20 items-center justify-center rounded-full border border-amber-500/40 bg-amber-950/40 shadow-lg shadow-amber-900/20">
                    <span class="text-5xl text-amber-300">✦</span>
                </div>

                <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.35em] text-amber-500">
                    A New Opportunity
                </p>

                <h2 class="mt-2 font-serif text-3xl font-bold text-amber-100">
                    Quest Ready
                </h2>

                <div class="mx-auto mt-4 h-px w-24 bg-gradient-to-r from-transparent via-amber-500/70 to-transparent">
                </div>

                <p class="mt-4 text-sm leading-6 text-stone-300">
                    Your deeds have brought new opportunities.
                    The following quests are ready to claim at the Tavern.
                </p>
            </div>
        </x-slot:header>

        <div class="space-y-3">
            @foreach ($newlyReadyQuests as $questName)
                <div
                    class="flex items-center gap-3 rounded-lg border border-amber-700/40 bg-black/25 px-4 py-3 shadow-inner">
                    <span class="text-lg text-amber-400">✧</span>

                    <span class="text-sm font-semibold text-amber-100">
                        {{ $questName }}
                    </span>

                    <span class="ml-auto text-xs text-amber-500">
                        Ready
                    </span>
                </div>
            @endforeach
        </div>

        <x-slot:footer>
            <p class="mt-4 text-center text-[10px] uppercase tracking-[0.2em] text-stone-600">
                Your journey continues
            </p>
        </x-slot:footer>
    </x-game.confirmation-modal>

    {{-- Level up modal --}}
    <x-game.confirmation-modal :show="true" alpine-show="showLevelUpModal" close-text="Continue"
        close-alpine-action="showLevelUpModal = false">
        <x-slot:header>
            <div class="text-center">
                <div
                    class="mx-auto flex h-20 w-20 items-center justify-center rounded-full border border-amber-500/40 bg-amber-950/40 shadow-lg shadow-amber-900/20">
                    <span class="text-5xl text-amber-300">⚔</span>
                </div>

                <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.35em] text-amber-500">
                    A New Chapter Begins
                </p>

                <h2 class="mt-2 font-serif text-3xl font-bold text-amber-100">
                    Level Up!
                </h2>

                <div class="mx-auto mt-4 h-px w-24 bg-gradient-to-r from-transparent via-amber-500/70 to-transparent">
                </div>

                <p class="mt-4 text-sm leading-6 text-stone-300">
                    Your hero has grown stronger.
                    A new level has been achieved!
                </p>
            </div>
        </x-slot:header>

        <div class="rounded-xl border border-amber-600/40 bg-black/25 px-5 py-6 text-center shadow-inner">
            <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-amber-500">
                New Level
            </p>

            <p class="mt-3 font-serif text-5xl font-bold tabular-nums text-amber-200">
                <span x-text="levelUp"></span>
            </p>

            <p class="mt-2 text-xs uppercase tracking-wider text-stone-500">
                Your journey continues
            </p>
        </div>
    </x-game.confirmation-modal>
</div>
