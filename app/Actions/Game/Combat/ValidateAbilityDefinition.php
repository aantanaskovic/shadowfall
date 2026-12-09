<?php

namespace App\Actions\Game\Combat;

use InvalidArgumentException;

class ValidateAbilityDefinition
{
    private const TYPES = [
        'active',
        'passive',
    ];

    private const EFFECTS = [
        'damage',
        'damage_over_time',
        'debuff',
        'buff',
        'heal',
        'lifesteal',
        'control',
    ];

    public function execute(array $ability): void
    {
        $this->validateRequiredFields($ability);

        $this->validateString($ability, 'key');
        $this->validateString($ability, 'name');
        $this->validateString($ability, 'description');

        if (! in_array($ability['type'], self::TYPES, true)) {
            throw new InvalidArgumentException('Unsupported ability type.');
        }

        if (! in_array($ability['effect'], self::EFFECTS, true)) {
            throw new InvalidArgumentException('Unsupported ability effect.');
        }

        if (! is_array($ability['parameters'])) {
            throw new InvalidArgumentException('Ability parameters must be an array.');
        }

        $this->validateTrigger($ability['trigger']);

        if ($ability['type'] === 'active') {
            $this->validateActiveAbility($ability);
        }

        app(ValidateAbilityEffectParameters::class)->execute(
            $ability['effect'],
            $ability['parameters'],
        );
    }

    private function validateRequiredFields(array $ability): void
    {
        $required = [
            'key',
            'name',
            'type',
            'description',
            'effect',
            'parameters',
            'trigger',
        ];

        if (($ability['type'] ?? null) === 'active') {
            $required = [
                ...$required,
                'priority',
                'chance',
                'cooldown',
            ];
        }

        foreach ($required as $field) {
            if (! array_key_exists($field, $ability)) {
                throw new InvalidArgumentException(
                    "Missing required ability field [{$field}].",
                );
            }
        }
    }

    private function validateString(array $ability, string $field): void
    {
        if (! is_string($ability[$field]) || trim($ability[$field]) === '') {
            throw new InvalidArgumentException(
                "Ability field [{$field}] must be a non-empty string.",
            );
        }
    }

    private function validateTrigger(mixed $trigger): void
    {
        $supportedTypes = [
            'always',
            'health_below',
            'end_of_turn',
        ];

        if (
            ! is_array($trigger)
            || ! isset($trigger['type'])
            || ! is_string($trigger['type'])
            || ! in_array($trigger['type'], $supportedTypes, true)
        ) {
            throw new InvalidArgumentException('Invalid ability trigger.');
        }

        if ($trigger['type'] === 'health_below') {
            $percentage = $trigger['percentage'] ?? null;

            if (
                (! is_int($percentage) && ! is_float($percentage))
                || $percentage <= 0
                || $percentage > 100
            ) {
                throw new InvalidArgumentException(
                    'Health below trigger percentage must be between 1 and 100.',
                );
            }
        }
    }

    private function validateActiveAbility(array $ability): void
    {
        if (! is_int($ability['priority']) || $ability['priority'] < 1) {
            throw new InvalidArgumentException('Ability priority must be a positive integer.');
        }

        if (
            ! is_int($ability['chance'])
            || $ability['chance'] < 1
            || $ability['chance'] > 100
        ) {
            throw new InvalidArgumentException('Ability chance must be between 1 and 100.');
        }

        if (! is_int($ability['cooldown']) || $ability['cooldown'] < 0) {
            throw new InvalidArgumentException('Ability cooldown must be a non-negative integer.');
        }
    }
}
