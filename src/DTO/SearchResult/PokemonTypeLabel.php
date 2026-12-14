<?php

declare(strict_types=1);

namespace App\DTO\SearchResult;

/**
 * 検索結果に表示するタイプ。name は日本語のタイプ名（日本語名がないタイプは PokeAPI の名前）。
 */
final readonly class PokemonTypeLabel
{
    public function __construct(
        public string $name,
        public string $color,
    ) {
    }
}
