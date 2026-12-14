<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\SearchQuery\NumericRange;
use App\DTO\SearchQuery\PokemonFilters;
use App\Enum\EvolutionStage;
use App\Enum\PokemonGeneration;
use App\Enum\PokemonRarity;
use App\Enum\PokemonTypeCount;
use App\Enum\PokemonTypeEnum;
use App\Enum\TypeMatchMode;
use App\Service\PokemonFilterMatcher;
use App\Tests\Support\PokemonFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PokemonFilterMatcherTest extends TestCase
{
    public function test_条件を指定しなければ一致する(): void
    {
        $this->assertTrue($this->isMatched(new PokemonFilters()));
    }

    public function test_名前は大文字小文字を区別せず部分一致で探す(): void
    {
        $pokemon = PokemonFixture::create(name: 'pikachu');

        $this->assertTrue((new PokemonFilterMatcher())->matches($pokemon, new PokemonFilters(name: 'Pika')));
        $this->assertTrue((new PokemonFilterMatcher())->matches($pokemon, new PokemonFilters(name: 'chu')));
        $this->assertFalse((new PokemonFilterMatcher())->matches($pokemon, new PokemonFilters(name: 'raichu')));
    }

    /**
     * @return iterable<string, array{list<PokemonTypeEnum>, TypeMatchMode, bool}>
     */
    public static function typeCases(): iterable
    {
        yield '1つ：持っている' => [[PokemonTypeEnum::ひこう], TypeMatchMode::両方, true];
        yield '1つ：持っていない' => [[PokemonTypeEnum::みず], TypeMatchMode::両方, false];
        yield '両方：順番が逆でも一致' => [[PokemonTypeEnum::ひこう, PokemonTypeEnum::ほのお], TypeMatchMode::両方, true];
        yield '両方：片方だけでは不一致' => [[PokemonTypeEnum::ほのお, PokemonTypeEnum::みず], TypeMatchMode::両方, false];
        yield 'どちらか：片方で一致' => [[PokemonTypeEnum::みず, PokemonTypeEnum::ほのお], TypeMatchMode::どちらか, true];
        yield 'どちらか：どちらもなければ不一致' => [[PokemonTypeEnum::みず, PokemonTypeEnum::くさ], TypeMatchMode::どちらか, false];
    }

    /**
     * @param list<PokemonTypeEnum> $types
     */
    #[DataProvider('typeCases')]
    public function test_タイプで絞り込む(array $types, TypeMatchMode $mode, bool $expected): void
    {
        $charizard = PokemonFixture::create(types: ['fire', 'flying']);

        $this->assertSame($expected, (new PokemonFilterMatcher())->matches($charizard, new PokemonFilters(types: $types, typeMode: $mode)));
    }

    public function test_世代・タイプの数・進化で絞り込む(): void
    {
        $pokemon = PokemonFixture::create(types: ['fire', 'flying'], generation: 1, evolutionStage: EvolutionStage::最終);

        $this->assertTrue($this->isMatched(new PokemonFilters(generation: PokemonGeneration::第1世代), $pokemon));
        $this->assertFalse($this->isMatched(new PokemonFilters(generation: PokemonGeneration::第2世代), $pokemon));
        $this->assertTrue($this->isMatched(new PokemonFilters(typeCount: PokemonTypeCount::複合タイプ), $pokemon));
        $this->assertFalse($this->isMatched(new PokemonFilters(typeCount: PokemonTypeCount::単タイプ), $pokemon));
        $this->assertTrue($this->isMatched(new PokemonFilters(evolution: EvolutionStage::最終), $pokemon));
        $this->assertFalse($this->isMatched(new PokemonFilters(evolution: EvolutionStage::進化前), $pokemon));
    }

    public function test_伝説・幻・通常で絞り込む(): void
    {
        $normal = PokemonFixture::create();
        $legendary = PokemonFixture::create(legendary: true);
        $mythical = PokemonFixture::create(mythical: true);

        $this->assertTrue($this->isMatched(new PokemonFilters(rarity: PokemonRarity::通常), $normal));
        $this->assertFalse($this->isMatched(new PokemonFilters(rarity: PokemonRarity::通常), $legendary));
        $this->assertTrue($this->isMatched(new PokemonFilters(rarity: PokemonRarity::伝説), $legendary));
        $this->assertFalse($this->isMatched(new PokemonFilters(rarity: PokemonRarity::伝説), $mythical));
        $this->assertTrue($this->isMatched(new PokemonFilters(rarity: PokemonRarity::幻), $mythical));
    }

    public function test_身長と体重はmとkgで比べ境界の値を含む(): void
    {
        // 身長 1.7m・体重 90.5kg
        $charizard = PokemonFixture::create(heightDecimetres: 17, weightHectograms: 905);

        $this->assertTrue($this->isMatched(new PokemonFilters(ranges: ['height' => new NumericRange(1.7, 1.7)]), $charizard));
        $this->assertTrue($this->isMatched(new PokemonFilters(ranges: ['weight' => new NumericRange(null, 90.5)]), $charizard));
        $this->assertFalse($this->isMatched(new PokemonFilters(ranges: ['height' => new NumericRange(1.8)]), $charizard));
        $this->assertFalse($this->isMatched(new PokemonFilters(ranges: ['weight' => new NumericRange(null, 90.4)]), $charizard));
    }

    public function test_図鑑番号・種族値・種族値の合計で絞り込む(): void
    {
        $pokemon = PokemonFixture::create(id: 6, stats: ['special-attack' => 109, 'speed' => 100]);
        // 合計：50 × 4 + 109 + 100
        $total = 409;

        $this->assertTrue($this->isMatched(new PokemonFilters(ranges: ['id' => new NumericRange(1, 6)]), $pokemon));
        $this->assertFalse($this->isMatched(new PokemonFilters(ranges: ['id' => new NumericRange(7)]), $pokemon));
        $this->assertTrue($this->isMatched(new PokemonFilters(ranges: ['special_attack' => new NumericRange(109)]), $pokemon));
        $this->assertFalse($this->isMatched(new PokemonFilters(ranges: ['special_attack' => new NumericRange(110)]), $pokemon));
        $this->assertTrue($this->isMatched(new PokemonFilters(ranges: ['total' => new NumericRange($total, $total)]), $pokemon));
        $this->assertFalse($this->isMatched(new PokemonFilters(ranges: ['total' => new NumericRange($total + 1)]), $pokemon));
    }

    public function test_すべての条件に一致したときだけ一致する(): void
    {
        $pokemon = PokemonFixture::create(types: ['fire'], generation: 1);

        $this->assertFalse($this->isMatched(new PokemonFilters(types: [PokemonTypeEnum::ほのお], generation: PokemonGeneration::第2世代), $pokemon));
    }

    private function isMatched(PokemonFilters $filters, ?Pokemon $pokemon = null): bool
    {
        return (new PokemonFilterMatcher())->matches($pokemon ?? PokemonFixture::create(), $filters);
    }
}
