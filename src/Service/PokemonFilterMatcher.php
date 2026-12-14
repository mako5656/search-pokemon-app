<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\SearchQuery\PokemonFilters;
use App\Enum\PokemonRarity;
use App\Enum\TypeMatchMode;

/**
 * ポケモンが絞り込み条件のすべてに一致するかを判定する。
 */
class PokemonFilterMatcher
{
    public function matches(Pokemon $pokemon, PokemonFilters $filters): bool
    {
        return $this->matchesName($pokemon, $filters->name)
            && $this->matchesTypes($pokemon, $filters)
            && ($filters->generation === null || $pokemon->generation === $filters->generation->value)
            && ($filters->typeCount === null || count($pokemon->types) === $filters->typeCount->value)
            && $this->matchesRarity($pokemon, $filters->rarity)
            && ($filters->evolution === null || $pokemon->evolutionStage === $filters->evolution)
            && $this->matchesRanges($pokemon, $filters);
    }

    /**
     * 名前は、大文字・小文字を区別せずに部分一致で探す（例：pika で pikachu が見つかる）。
     */
    private function matchesName(Pokemon $pokemon, ?string $name): bool
    {
        return $name === null || str_contains($pokemon->name, strtolower($name));
    }

    private function matchesTypes(Pokemon $pokemon, PokemonFilters $filters): bool
    {
        if ($filters->types === []) {
            return true;
        }

        $pokemonTypes = array_map(static fn ($pokemonType) => $pokemonType->name, $pokemon->types);
        $matched = array_filter($filters->types, static fn ($type) => in_array($type->value, $pokemonTypes, true));

        return $filters->typeMode === TypeMatchMode::両方
            ? count($matched) === count($filters->types)
            : $matched !== [];
    }

    private function matchesRarity(Pokemon $pokemon, ?PokemonRarity $rarity): bool
    {
        return match ($rarity) {
            null => true,
            PokemonRarity::通常 => !$pokemon->legendary && !$pokemon->mythical,
            PokemonRarity::伝説 => $pokemon->legendary,
            PokemonRarity::幻 => $pokemon->mythical,
        };
    }

    private function matchesRanges(Pokemon $pokemon, PokemonFilters $filters): bool
    {
        foreach ($filters->ranges as $key => $range) {
            $value = match ($key) {
                'id' => $pokemon->id,
                'height' => $pokemon->heightMetres(),
                'weight' => $pokemon->weightKilograms(),
                'total' => $pokemon->statTotal(),
                default => $pokemon->stats[str_replace('_', '-', $key)] ?? null,
            };
            if ($value === null || !$range->contains($value)) {
                return false;
            }
        }

        return true;
    }
}
