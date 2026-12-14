<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\SearchResult\PokemonCard;
use App\Enum\PokemonTypeEnum;
use App\Exception\PokeApiException;
use App\Service\Filter\Filter;
use App\Service\GetImagePokemon;
use App\Service\GetTypePokemon;
use App\Service\PokeAPI;

class SearchPokemonUseCase
{
    private const int LIMIT = 10;

    /** PokeAPI では、メガシンカなどのフォルム違いに 10001 以降の番号が付いている */
    private const int FIRST_FORM_ID = 10001;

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

        $cards = [];
        foreach ($this->candidateIds($input->type) as $id) {
            $card = $this->toCard($this->pokeApi->fetchPokemonId($id), $input);
            if ($card !== null) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * 名前の指定がない場合に表示するポケモンの図鑑番号を、図鑑番号順に LIMIT 件まで返す。
     * タイプの指定があれば、PokeAPI の /type から番号を取り、フォルム違いを除く。
     *
     * @return list<int>
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    private function candidateIds(?PokemonTypeEnum $type): array
    {
        if ($type === null) {
            return range(1, self::LIMIT);
        }

        $ids = array_filter(
            $this->pokeApi->fetchPokemonIdsByType($type),
            static fn (int $id) => $id < self::FIRST_FORM_ID,
        );
        sort($ids);

        return array_slice($ids, 0, self::LIMIT);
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
