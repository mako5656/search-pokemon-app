<?php

declare(strict_types=1);

namespace App\DTO\SearchQuery;

use App\Enum\EvolutionStage;
use App\Enum\PokemonGeneration;
use App\Enum\PokemonRarity;
use App\Enum\PokemonTypeCount;
use App\Enum\PokemonTypeEnum;
use App\Enum\TypeMatchMode;

/**
 * 覚えている特徴での絞り込み条件。どれも任意で、指定しない条件は絞り込みに使わない。
 */
final readonly class PokemonFilters
{
    /**
     * 範囲で絞り込める項目と、画面に出す名前。キーは URL のパラメーター名（{キー}_min・{キー}_max）にも使う。
     */
    public const array RANGES = [
        'id' => '図鑑番号',
        'height' => '身長（m）',
        'weight' => '体重（kg）',
        'hp' => 'HP',
        'attack' => 'こうげき',
        'defense' => 'ぼうぎょ',
        'special_attack' => 'とくこう',
        'special_defense' => 'とくぼう',
        'speed' => 'すばやさ',
        'total' => '種族値の合計',
    ];

    /** 小数第1位まで入力できる項目。ほかの項目は整数 */
    public const array DECIMAL_RANGES = ['height', 'weight'];

    /**
     * @param list<PokemonTypeEnum>       $types  1つなら「そのタイプを持つ」、2つなら $typeMode に従う
     * @param array<string, NumericRange> $ranges キーは RANGES のキー
     */
    public function __construct(
        public ?string $name = null,
        public array $types = [],
        public TypeMatchMode $typeMode = TypeMatchMode::両方,
        public ?PokemonGeneration $generation = null,
        public ?PokemonTypeCount $typeCount = null,
        public ?PokemonRarity $rarity = null,
        public ?EvolutionStage $evolution = null,
        public array $ranges = [],
    ) {
    }

    public function range(string $key): NumericRange
    {
        return $this->ranges[$key] ?? new NumericRange();
    }
}
