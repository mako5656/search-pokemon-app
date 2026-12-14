<?php

declare(strict_types=1);

namespace App\DTO\PokeAPI;

// https://pokeapi.co/docs/v2#pokemontype
final readonly class PokemonType
{
    public function __construct(
        public int $slot,
        public NamedAPIResource $type,
    ) {
    }
}
