<?php

declare(strict_types=1);

namespace App\DTO\PokeAPI;

/**
 * ポケモンが持つタイプ。name は PokeAPI のタイプ名（例：fire）。
 */
final readonly class PokemonType
{
    public function __construct(
        public int $slot,
        public string $name,
    ) {
    }
}
