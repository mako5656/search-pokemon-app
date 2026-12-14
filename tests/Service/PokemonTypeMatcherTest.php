<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Enum\PokemonTypeEnum;
use App\Service\PokemonTypeMatcher;
use PHPUnit\Framework\TestCase;

class PokemonTypeMatcherTest extends TestCase
{
    public function test_タイプを指定しなければtrueを返す(): void
    {
        $this->assertTrue((new PokemonTypeMatcher())->matches(self::pokemon('fire'), null));
    }

    public function test_どれかのタイプが一致すればtrueを返す(): void
    {
        $this->assertTrue((new PokemonTypeMatcher())->matches(self::pokemon('fire', 'flying'), PokemonTypeEnum::ひこう));
    }

    public function test_タイプが一致しなければfalseを返す(): void
    {
        $this->assertFalse((new PokemonTypeMatcher())->matches(self::pokemon('fire', 'flying'), PokemonTypeEnum::みず));
    }

    private static function pokemon(string ...$typeNames): Pokemon
    {
        $types = [];
        $slot = 1;
        foreach ($typeNames as $typeName) {
            $types[] = new PokemonType($slot++, new NamedAPIResource($typeName, 'https://pokeapi.co/api/v2/type/' . $typeName . '/'));
        }

        return new Pokemon(6, 'charizard', $types, new PokemonSprites(null, null, null, null));
    }
}
