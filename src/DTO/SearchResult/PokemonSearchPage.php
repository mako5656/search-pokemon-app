<?php

declare(strict_types=1);

namespace App\DTO\SearchResult;

/**
 * 条件に一致したポケモンのうち、1ページ分の検索結果。
 */
final readonly class PokemonSearchPage
{
    /**
     * @param list<PokemonCard> $cards
     */
    public function __construct(
        public array $cards,
        public int $total,
        public int $page,
        public int $lastPage,
    ) {
    }
}
