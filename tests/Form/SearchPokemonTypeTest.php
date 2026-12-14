<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\DTO\SearchQuery\NumericRange;
use App\DTO\SearchQuery\PokemonFilters;
use App\Enum\EvolutionStage;
use App\Enum\PokemonGeneration;
use App\Enum\PokemonImageEnum;
use App\Enum\PokemonRarity;
use App\Enum\PokemonTypeCount;
use App\Enum\PokemonTypeEnum;
use App\Enum\TypeMatchMode;
use App\Form\SearchPokemonType;
use App\UseCase\SearchPokemonInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;

class SearchPokemonTypeTest extends TestCase
{
    public function test_すべての条件を検索条件に変換できる(): void
    {
        $form = $this->submit([
            'name' => ' Pika ',
            'type' => 'fire',
            'type2' => 'flying',
            'type_mode' => 'any',
            'generation' => '1',
            'type_count' => '2',
            'rarity' => 'legendary',
            'evolution' => 'final',
            'height_min' => '1',
            'weight_max' => '90.5',
            'total_min' => '500',
            'total_max' => '600',
            'image' => 'Home',
            'page' => '3',
        ]);

        $this->assertTrue($form->isValid());
        $this->assertEquals(
            new SearchPokemonInput(
                new PokemonFilters(
                    'Pika',
                    [PokemonTypeEnum::ほのお, PokemonTypeEnum::ひこう],
                    TypeMatchMode::どちらか,
                    PokemonGeneration::第1世代,
                    PokemonTypeCount::複合タイプ,
                    PokemonRarity::伝説,
                    EvolutionStage::最終,
                    [
                        'height' => new NumericRange(1.0, null),
                        'weight' => new NumericRange(null, 90.5),
                        'total' => new NumericRange(500.0, 600.0),
                    ],
                ),
                PokemonImageEnum::ホーム,
                3,
            ),
            SearchPokemonInput::fromFormData($form->getData()),
        );
    }

    public function test_空の条件は未指定として扱う(): void
    {
        $form = $this->submit(['name' => '   ', 'type' => '', 'type2' => '', 'height_min' => '']);

        $this->assertTrue($form->isValid());
        $this->assertEquals(
            new SearchPokemonInput(new PokemonFilters(), PokemonImageEnum::デフォルト, 1),
            SearchPokemonInput::fromFormData($form->getData()),
        );
    }

    public function test_同じタイプを2回選ぶと1つとして扱いタイプ2だけでも指定できる(): void
    {
        $same = SearchPokemonInput::fromFormData($this->submit(['type' => 'fire', 'type2' => 'fire'])->getData());
        $secondOnly = SearchPokemonInput::fromFormData($this->submit(['type2' => 'water'])->getData());

        $this->assertSame([PokemonTypeEnum::ほのお], $same->filters->types);
        $this->assertSame([PokemonTypeEnum::みず], $secondOnly->filters->types);
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function invalidQueries(): iterable
    {
        yield '選択肢にないタイプ' => [['type' => 'invalid']];
        yield '選択肢にない世代' => [['generation' => '10']];
        yield '負の数' => [['height_min' => '-1']];
        yield '下限が上限より大きい' => [['weight_min' => '10', 'weight_max' => '5']];
        yield '身長が小数第2位まで' => [['height_min' => '1.25']];
        yield '種族値が小数' => [['hp_min' => '50.5']];
        yield '数値でない' => [['attack_max' => 'abc']];
        yield 'ページが0' => [['page' => '0']];
        yield 'ページが数値でない' => [['page' => 'next']];
    }

    /**
     * @param array<string, string> $data
     */
    #[DataProvider('invalidQueries')]
    public function test_不正な値は検索に渡さない(array $data): void
    {
        $this->assertFalse($this->submit($data)->isValid());
    }

    public function test_境界が同じ範囲は正しい(): void
    {
        $this->assertTrue($this->submit(['height_min' => '1.7', 'height_max' => '1.7'])->isValid());
    }

    /**
     * @param array<string, string> $data
     *
     * @return FormInterface<array<string, mixed>|null>
     */
    private function submit(array $data): FormInterface
    {
        $form = Forms::createFormFactory()->create(SearchPokemonType::class);
        $form->submit($data);

        return $form;
    }
}
