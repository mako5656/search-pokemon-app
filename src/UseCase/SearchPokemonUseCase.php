<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\PokeAPI\Pokemon;
use App\Repository\ListInfoPokemon;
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

    public function execute(SearchPokemonInput $input): ListInfoPokemon
    {
        $listInfoPokemon = new ListInfoPokemon();

        if ($input->name !== null) {
            $pokemon = $this->pokeApi->fetchPokemonName($input->name);
            $this->add($listInfoPokemon, $pokemon, $input);

            return $listInfoPokemon;
        }

        // 名前の指定がない場合は、図鑑番号順に条件に合うポケモンを LIMIT 件まで集める
        for ($id = 1; count($listInfoPokemon->getId()) < self::LIMIT; $id++) {
            $pokemon = $this->pokeApi->fetchPokemonId($id);
            if ($pokemon === null) {
                break;
            }

            $this->add($listInfoPokemon, $pokemon, $input);
        }

        return $listInfoPokemon;
    }

    private function add(ListInfoPokemon $listInfoPokemon, ?Pokemon $pokemon, SearchPokemonInput $input): void
    {
        if ($pokemon === null) {
            return;
        }

        $pokemon = $this->filter->filterPokemon($pokemon, $input->type);
        if ($pokemon === null) {
            return;
        }

        $listInfoPokemon
            ->addId($pokemon->getId())
            ->addName($pokemon->getName())
            ->addImage($this->getImagePokemon->getImageUrl($pokemon->getSprites(), $input->image))
            ->addTypeColor($this->getTypePokemon->getTypeColor($pokemon->getTypes()));
    }
}
