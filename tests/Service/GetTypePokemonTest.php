<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\PokemonType;
use App\Service\GetTypePokemon;
use PHPUnit\Framework\TestCase;

class GetTypePokemonTest extends TestCase
{
    public function test_タイプの色を順に返す(): void
    {
        $types = [self::type(1, 'fire'), self::type(2, 'flying')];

        $this->assertSame(['#EE8130', '#A98FF3'], (new GetTypePokemon())->getTypeColor($types));
    }

    public function test_色が決まっていないタイプは既定の色を返す(): void
    {
        $this->assertSame(['#68A090'], (new GetTypePokemon())->getTypeColor([self::type(1, 'stellar')]));
    }

    private static function type(int $slot, string $name): PokemonType
    {
        return new PokemonType($slot, new NamedAPIResource($name, 'https://pokeapi.co/api/v2/type/' . $name . '/'));
    }
}
