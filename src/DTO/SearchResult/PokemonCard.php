<?php

declare(strict_types=1);

namespace App\DTO\SearchResult;

/**
 * 検索結果に表示するポケモン1匹分のデータ。
 */
final readonly class PokemonCard
{
    /**
     * @param string|null            $imageUrl 指定した種類の画像がないポケモンは null
     * @param list<PokemonTypeLabel> $types
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $imageUrl,
        public array $types,
    ) {
    }
}
