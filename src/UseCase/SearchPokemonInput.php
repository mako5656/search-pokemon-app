<?php

declare(strict_types=1);

namespace App\UseCase;

use App\DTO\SearchQuery\NumericRange;
use App\DTO\SearchQuery\PokemonFilters;
use App\Enum\EvolutionStage;
use App\Enum\PokemonGeneration;
use App\Enum\PokemonImageEnum;
use App\Enum\PokemonRarity;
use App\Enum\PokemonTypeCount;
use App\Enum\PokemonTypeEnum;
use App\Enum\TypeMatchMode;

final readonly class SearchPokemonInput
{
    public function __construct(
        public PokemonFilters $filters,
        public PokemonImageEnum $image,
        public int $page = 1,
    ) {
    }

    /**
     * SearchPokemonType のフォームの値（検証済み）から作る。
     *
     * @throws \InvalidArgumentException フォームの値が SearchPokemonType の形でない場合
     */
    public static function fromFormData(mixed $data): self
    {
        if (!is_array($data)) {
            throw new \InvalidArgumentException('フォームの値が配列ではありません。');
        }

        $name = $data['name'] ?? null;
        if (!is_string($name) && $name !== null) {
            throw new \InvalidArgumentException('name は文字列か null です。');
        }

        // 同じタイプを2回選んだときや、タイプ2だけを選んだときも、選んだタイプの一覧として扱う
        $types = array_values(array_unique(array_filter([
            self::enum($data, 'type', PokemonTypeEnum::class),
            self::enum($data, 'type2', PokemonTypeEnum::class),
        ]), SORT_REGULAR));

        $ranges = [];
        foreach (array_keys(PokemonFilters::RANGES) as $key) {
            $min = self::number($data, $key . '_min');
            $max = self::number($data, $key . '_max');
            if ($min !== null || $max !== null) {
                $ranges[$key] = new NumericRange($min, $max);
            }
        }

        $image = self::enum($data, 'image', PokemonImageEnum::class)
            ?? throw new \InvalidArgumentException('image は PokemonImageEnum です。');
        $page = $data['page'] ?? null;
        if (!is_int($page) && $page !== null) {
            throw new \InvalidArgumentException('page は整数か null です。');
        }

        return new self(
            new PokemonFilters(
                $name,
                $types,
                self::enum($data, 'type_mode', TypeMatchMode::class) ?? TypeMatchMode::両方,
                self::enum($data, 'generation', PokemonGeneration::class),
                self::enum($data, 'type_count', PokemonTypeCount::class),
                self::enum($data, 'rarity', PokemonRarity::class),
                self::enum($data, 'evolution', EvolutionStage::class),
                $ranges,
            ),
            $image,
            max(1, $page ?? 1),
        );
    }

    /**
     * @template T of \BackedEnum
     *
     * @param array<mixed>    $data
     * @param class-string<T> $class
     *
     * @return T|null
     */
    private static function enum(array $data, string $key, string $class): ?\BackedEnum
    {
        $value = $data[$key] ?? null;
        if ($value !== null && !$value instanceof $class) {
            throw new \InvalidArgumentException($key . ' は ' . $class . ' か null です。');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     */
    private static function number(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;
        if ($value !== null && !is_int($value) && !is_float($value)) {
            throw new \InvalidArgumentException($key . ' は数値か null です。');
        }

        return $value === null ? null : (float) $value;
    }
}
