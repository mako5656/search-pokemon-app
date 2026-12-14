<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Enum\PokemonImageEnum;
use App\Enum\PokemonTypeEnum;
use App\Form\SearchPokemonType;
use App\UseCase\SearchPokemonInput;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;

class SearchPokemonTypeTest extends TestCase
{
    public function test_フォームの値を検索条件に変換できる(): void
    {
        $form = Forms::createFormFactory()->create(SearchPokemonType::class);
        $form->submit(['name' => ' pikachu ', 'type' => 'electric', 'image' => 'Home']);

        $this->assertTrue($form->isSynchronized());
        $this->assertTrue($form->isValid());
        $this->assertEquals(
            new SearchPokemonInput('pikachu', PokemonTypeEnum::でんき, PokemonImageEnum::ホーム),
            SearchPokemonInput::fromFormData($form->getData()),
        );
    }

    public function test_空の名前とタイプは未指定として扱う(): void
    {
        $form = Forms::createFormFactory()->create(SearchPokemonType::class);
        $form->submit(['name' => '   ', 'type' => '', 'image' => 'Front-Default']);

        $this->assertTrue($form->isValid());
        $this->assertEquals(
            new SearchPokemonInput(null, null, PokemonImageEnum::デフォルト),
            SearchPokemonInput::fromFormData($form->getData()),
        );
    }

    public function test_選択肢にない値は検索に渡さない(): void
    {
        $form = Forms::createFormFactory()->create(SearchPokemonType::class);
        $form->submit(['name' => '', 'type' => 'invalid', 'image' => 'invalid']);

        $this->assertFalse($form->isValid());
    }
}
