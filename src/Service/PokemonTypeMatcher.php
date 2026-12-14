<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\Enum\PokemonTypeEnum;

class PokemonTypeMatcher
{
    /**
     * ポケモンが指定したタイプを持つかを返す。タイプを指定しなければ true を返す。
     */
    public function matches(Pokemon $pokemon, ?PokemonTypeEnum $type): bool
    {
        if ($type === null) {
            return true;
        }

        foreach ($pokemon->types as $pokemonType) {
            if ($pokemonType->type->name === $type->value) {
                return true;
            }
        }

        return false;
    }
}
