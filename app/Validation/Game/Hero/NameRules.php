<?php

namespace App\Validation\Game\Hero;

class NameRules
{
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:30'],
        ];
    }
}
