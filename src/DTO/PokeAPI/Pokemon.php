<?php

declare(strict_types=1);

namespace App\DTO\PokeAPI;

/**
 * PokeAPI のポケモン。レスポンスのうち、このアプリで使う項目だけを持つ。
 *
 * @see https://pokeapi.co/docs/v2#pokemon
 */
final readonly class Pokemon
{
    /**
     * @param list<PokemonType> $types
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $types,
        public PokemonSprites $sprites,
    ) {
    }
}
