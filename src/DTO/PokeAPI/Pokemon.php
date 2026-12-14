<?php

declare(strict_types=1);

namespace App\DTO\PokeAPI;

use App\Enum\EvolutionStage;

/**
 * PokeAPI のポケモン。レスポンスのうち、このアプリで使う項目だけを持つ。
 *
 * @see https://pokeapi.co/docs/graphql
 */
final readonly class Pokemon
{
    /**
     * @param list<PokemonType>  $types
     * @param array<string, int> $stats  種族値。キーは PokeAPI の名前（hp・attack・defense・special-attack・special-defense・speed）
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $types,
        public PokemonSprites $sprites,
        public int $heightDecimetres,
        public int $weightHectograms,
        public array $stats,
        public int $generation,
        public bool $legendary,
        public bool $mythical,
        public EvolutionStage $evolutionStage,
    ) {
    }

    public function heightMetres(): float
    {
        return $this->heightDecimetres / 10;
    }

    public function weightKilograms(): float
    {
        return $this->weightHectograms / 10;
    }

    public function statTotal(): int
    {
        return array_sum($this->stats);
    }
}
