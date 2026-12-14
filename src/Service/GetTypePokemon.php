<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\PokemonType;
use App\DTO\SearchResult\PokemonTypeLabel;
use App\Enum\PokemonTypeEnum;

class GetTypePokemon
{
    private const array TYPE_COLORS = [
        'normal' => '#A8A77A',
        'fire' => '#EE8130',
        'water' => '#6390F0',
        'electric' => '#F7D02C',
        'grass' => '#7AC74C',
        'ice' => '#96D9D6',
        'fighting' => '#C22E28',
        'poison' => '#A33EA1',
        'ground' => '#E2BF65',
        'flying' => '#A98FF3',
        'psychic' => '#F95587',
        'bug' => '#A6B91A',
        'rock' => '#B6A136',
        'ghost' => '#735797',
        'dragon' => '#6F35FC',
        'dark' => '#705746',
        'steel' => '#B7B7CE',
        'fairy' => '#D685AD',
    ];

    // TYPE_COLORS にないタイプ（stellar・unknown など）の色
    private const string UNKNOWN_TYPE_COLOR = '#68A090';

    /**
     * @param list<PokemonType> $pokemonTypes
     *
     * @return list<PokemonTypeLabel>
     */
    public function getTypeLabels(array $pokemonTypes): array
    {
        $labels = [];
        foreach ($pokemonTypes as $pokemonType) {
            $name = $pokemonType->type->name;
            $labels[] = new PokemonTypeLabel(
                PokemonTypeEnum::tryFrom($name)->name ?? $name,
                self::TYPE_COLORS[$name] ?? self::UNKNOWN_TYPE_COLOR,
            );
        }

        return $labels;
    }
}
