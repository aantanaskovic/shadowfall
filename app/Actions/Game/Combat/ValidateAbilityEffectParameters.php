<?php

namespace App\Actions\Game\Combat;

use InvalidArgumentException;

class ValidateAbilityEffectParameters
{
    private const EFFECT_PARAMETERS = [
        'damage' => [
            'multiplier',
        ],
        'damage_over_time' => [
            'amount',
            'duration',
        ],
        'debuff' => [
            'stat',
            'amount',
            'duration',
        ],
        'buff' => [
            'stat',
            'amount',
        ],
        'heal' => [
            'amount',
        ],
        'lifesteal' => [
            'percentage',
        ],
        'control' => [
            'type',
            'duration',
        ],
    ];

    public function execute(string $effect, array $parameters): void
    {
        if (! array_key_exists($effect, self::EFFECT_PARAMETERS)) {
            throw new InvalidArgumentException('Unsupported ability effect.');
        }

        $this->validateRequiredParameters($effect, $parameters);
        $this->validateUnknownParameters($effect, $parameters);

        match ($effect) {
            'damage' => $this->validateDamage($parameters),
            'damage_over_time' => $this->validateDamageOverTime($parameters),
            'debuff' => $this->validateDebuff($parameters),
            'buff' => $this->validateBuff($parameters),
            'heal' => $this->validateHeal($parameters),
            'lifesteal' => $this->validateLifesteal($parameters),
            'control' => $this->validateControl($parameters),
        };
    }

    private function validateRequiredParameters(string $effect, array $parameters): void
    {
        foreach (self::EFFECT_PARAMETERS[$effect] as $parameter) {
            if (! array_key_exists($parameter, $parameters)) {
                throw new InvalidArgumentException(
                    "Missing required effect parameter [{$parameter}].",
                );
            }
        }
    }

    private function validateUnknownParameters(string $effect, array $parameters): void
    {
        $unknownParameters = array_diff(
            array_keys($parameters),
            self::EFFECT_PARAMETERS[$effect],
        );

        if ($unknownParameters !== []) {
            throw new InvalidArgumentException('Unknown ability effect parameter.');
        }
    }

    private function validateDamage(array $parameters): void
    {
        if (
            ! is_numeric($parameters['multiplier'])
            || $parameters['multiplier'] <= 0
        ) {
            throw new InvalidArgumentException('Damage multiplier must be positive.');
        }
    }

    private function validateDamageOverTime(array $parameters): void
    {
        $this->validatePositiveNumber($parameters['amount'], 'Damage amount');
        $this->validatePositiveInteger($parameters['duration'], 'Damage duration');
    }

    private function validateDebuff(array $parameters): void
    {
        if (! in_array($parameters['stat'], ['attack', 'defense'], true)) {
            throw new InvalidArgumentException('Unsupported debuff stat.');
        }

        $this->validatePositiveNumber($parameters['amount'], 'Debuff amount');
        $this->validatePositiveInteger($parameters['duration'], 'Debuff duration');
    }

    private function validateBuff(array $parameters): void
    {
        if (! in_array($parameters['stat'], ['attack', 'defense'], true)) {
            throw new InvalidArgumentException('Unsupported buff stat.');
        }

        $this->validatePositiveNumber($parameters['amount'], 'Buff amount');
    }

    private function validateHeal(array $parameters): void
    {
        $this->validatePositiveNumber($parameters['amount'], 'Heal amount');
    }

    private function validateLifesteal(array $parameters): void
    {
        if (
            ! is_int($parameters['percentage'])
            || $parameters['percentage'] < 1
            || $parameters['percentage'] > 100
        ) {
            throw new InvalidArgumentException(
                'Lifesteal percentage must be between 1 and 100.',
            );
        }
    }

    private function validateControl(array $parameters): void
    {
        if ($parameters['type'] !== 'stun') {
            throw new InvalidArgumentException('Unsupported control type.');
        }

        $this->validatePositiveInteger($parameters['duration'], 'Control duration');
    }

    private function validatePositiveNumber(mixed $value, string $field): void
    {
        if (! is_numeric($value) || $value <= 0) {
            throw new InvalidArgumentException("{$field} must be positive.");
        }
    }

    private function validatePositiveInteger(mixed $value, string $field): void
    {
        if (! is_int($value) || $value < 1) {
            throw new InvalidArgumentException("{$field} must be a positive integer.");
        }
    }
}
