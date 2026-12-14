<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\SearchResult\PokemonCard;
use App\Service\Filter\Filter;
use App\Service\GetImagePokemon;
use App\Service\GetTypePokemon;
use App\Service\PokeAPI;

class SearchPokemonUseCase
{
    private const int LIMIT = 10;

    public function __construct(
        private readonly PokeAPI $pokeApi,
        private readonly Filter $filter,
        private readonly GetImagePokemon $getImagePokemon,
        private readonly GetTypePokemon $getTypePokemon,
    ) {
    }

    /**
     * @return list<PokemonCard> 見つからなければ空のリスト
     */
    public function execute(SearchPokemonInput $input): array
    {
        if ($input->name !== null) {
            $card = $this->toCard($this->pokeApi->fetchPokemonName($input->name), $input);

            return $card === null ? [] : [$card];
        }

        // 名前の指定がない場合は、図鑑番号順に条件に合うポケモンを LIMIT 件まで集める
        $cards = [];
        for ($id = 1; count($cards) < self::LIMIT; $id++) {
            $pokemon = $this->pokeApi->fetchPokemonId($id);
            if ($pokemon === null) {
                break;
            }

            $card = $this->toCard($pokemon, $input);
            if ($card !== null) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * @return PokemonCard|null ポケモンがいない、または条件に合わない場合は null
     */
    private function toCard(?Pokemon $pokemon, SearchPokemonInput $input): ?PokemonCard
    {
        if ($pokemon === null) {
            return null;
        }

        $pokemon = $this->filter->filterPokemon($pokemon, $input->type);
        if ($pokemon === null) {
            return null;
        }

        return new PokemonCard(
            $pokemon->id,
            $pokemon->name,
            $this->getImagePokemon->getImageUrl($pokemon->sprites, $input->image),
            $this->getTypePokemon->getTypeLabels($pokemon->types),
        );
    }
}
