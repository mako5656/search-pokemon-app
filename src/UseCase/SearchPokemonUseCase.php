<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\SearchResult\PokemonSearchPage;
use App\Exception\PokeApiException;
use App\Service\PokeApiClient;
use App\Service\PokemonCardFactory;
use App\Service\PokemonFilterMatcher;

class SearchPokemonUseCase
{
    public const int PER_PAGE = 20;

    public function __construct(
        private readonly PokeApiClient $pokeApi,
        private readonly PokemonFilterMatcher $filterMatcher,
        private readonly PokemonCardFactory $cardFactory,
    ) {
    }

    /**
     * 全ポケモンに条件を当てはめ、一致したものを図鑑番号順に並べて、指定したページの分だけ返す。
     * 最後のページより後を指定したときは、最後のページを返す。
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    public function execute(SearchPokemonInput $input): PokemonSearchPage
    {
        $matched = array_values(array_filter(
            $this->pokeApi->fetchAllPokemon(),
            fn ($pokemon) => $this->filterMatcher->matches($pokemon, $input->filters),
        ));

        $total = count($matched);
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($input->page, $lastPage);

        $cards = [];
        foreach (array_slice($matched, ($page - 1) * self::PER_PAGE, self::PER_PAGE) as $pokemon) {
            $cards[] = $this->cardFactory->create($pokemon, $input->image);
        }

        return new PokemonSearchPage($cards, $total, $page, $lastPage);
    }
}
