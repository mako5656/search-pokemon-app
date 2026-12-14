<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Enum\EvolutionStage;

/**
 * テスト用の Pokemon を作る。テストで確かめたい項目だけを名前付き引数で指定する。
 */
final class PokemonFixture
{
    /**
     * @param list<string>       $types タイプ名（例：['fire', 'flying']）。slot は並び順に 1 から付ける
     * @param array<string, int> $stats 指定しなければ、6つの種族値をすべて 50 にする
     */
    public static function create(
        int $id = 25,
        ?string $name = null,
        array $types = ['electric'],
        ?PokemonSprites $sprites = null,
        int $heightDecimetres = 4,
        int $weightHectograms = 60,
        array $stats = [],
        int $generation = 1,
        bool $legendary = false,
        bool $mythical = false,
        EvolutionStage $evolutionStage = EvolutionStage::中間,
    ): Pokemon {
        $pokemonTypes = [];
        foreach ($types as $index => $type) {
            $pokemonTypes[] = new PokemonType($index + 1, $type);
        }

        return new Pokemon(
            $id,
            $name ?? 'pokemon' . $id,
            $pokemonTypes,
            $sprites ?? new PokemonSprites('https://example.com/' . $id . '.png', null, null, null),
            $heightDecimetres,
            $weightHectograms,
            $stats + array_fill_keys(['hp', 'attack', 'defense', 'special-attack', 'special-defense', 'speed'], 50),
            $generation,
            $legendary,
            $mythical,
            $evolutionStage,
        );
    }
}
