<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\SearchResult\PokemonCard;
use App\Enum\PokemonImageEnum;

/** 検索結果の表示用データを組み立てる。 */
class PokemonCardFactory
{
    public function __construct(
        private readonly PokemonImageSelector $imageSelector,
        private readonly PokemonTypeLabeler $typeLabeler,
    ) {
    }

    public function create(Pokemon $pokemon, PokemonImageEnum $image): PokemonCard
    {
        return new PokemonCard(
            $pokemon->id,
            $pokemon->name,
            $this->imageSelector->select($pokemon->sprites, $image),
            $this->typeLabeler->toLabels($pokemon->types),
        );
    }
}
