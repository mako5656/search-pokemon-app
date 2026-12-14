<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\PokeAPI\PokemonSprites;
use App\Enum\PokemonImageEnum;
use App\Service\PokemonImageSelector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PokemonImageSelectorTest extends TestCase
{
    /**
     * @return iterable<string, array{PokemonImageEnum, string}>
     */
    public static function imageTypeProvider(): iterable
    {
        yield 'デフォルト' => [PokemonImageEnum::デフォルト, 'front_default.png'];
        yield 'ドリームワールド' => [PokemonImageEnum::ドリームワールド, 'dream_world.svg'];
        yield 'ホーム' => [PokemonImageEnum::ホーム, 'home.png'];
        yield 'アートワーク' => [PokemonImageEnum::アートワーク, 'official-artwork.png'];
    }

    #[DataProvider('imageTypeProvider')]
    public function test_指定した種類の画像のURLを返す(PokemonImageEnum $imageType, string $expected): void
    {
        $sprites = new PokemonSprites('front_default.png', 'dream_world.svg', 'home.png', 'official-artwork.png');

        $this->assertSame($expected, (new PokemonImageSelector())->select($sprites, $imageType));
    }

    public function test_画像がなければnullを返す(): void
    {
        $sprites = new PokemonSprites('front_default.png', null, null, null);

        $this->assertNull((new PokemonImageSelector())->select($sprites, PokemonImageEnum::ドリームワールド));
    }
}
