<?php

declare(strict_types=1);

namespace App\Tests\Service\Filter;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Enum\PokemonTypeEnum;
use App\Service\Filter\Filter;
use PHPUnit\Framework\TestCase;

class FilterTest extends TestCase
{
    public function test_タイプを指定しなければそのまま返す(): void
    {
        $pokemon = self::pokemon('fire');

        $this->assertSame($pokemon, (new Filter())->filterPokemon($pokemon, null));
    }

    public function test_どれかのタイプが一致すれば返す(): void
    {
        $pokemon = self::pokemon('fire', 'flying');

        $this->assertSame($pokemon, (new Filter())->filterPokemon($pokemon, PokemonTypeEnum::ひこう));
    }

    public function test_タイプが一致しなければnullを返す(): void
    {
        $this->assertNull((new Filter())->filterPokemon(self::pokemon('fire', 'flying'), PokemonTypeEnum::みず));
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
