<?php

declare(strict_types=1);

namespace App\Service\Filter;

use App\DTO\PokeAPI\Pokemon;
use App\Enum\PokemonTypeEnum;

class Filter
{
    /**
     * @return Pokemon|null タイプを指定していて、ポケモンがそのタイプを持たない場合は null
     */
    public function filterPokemon(Pokemon $pokemon, ?PokemonTypeEnum $type): ?Pokemon
    {
        if ($type === null) {
            return $pokemon;
        }

        foreach ($pokemon->types as $pokemonType) {
            if ($pokemonType->type->name === $type->value) {
                return $pokemon;
            }
        }

        return null;
    }
}
