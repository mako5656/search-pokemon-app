<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\PokemonType;
use App\DTO\SearchResult\PokemonTypeLabel;
use App\Service\PokemonTypeLabeler;
use PHPUnit\Framework\TestCase;

class PokemonTypeLabelerTest extends TestCase
{
    public function test_タイプの日本語名と色を順に返す(): void
    {
        $types = [self::type(1, 'fire'), self::type(2, 'flying')];

        $this->assertEquals(
            [new PokemonTypeLabel('ほのお', '#EE8130'), new PokemonTypeLabel('ひこう', '#A98FF3')],
            (new PokemonTypeLabeler())->toLabels($types),
        );
    }

    public function test_日本語名と色が決まっていないタイプはPokeAPIの名前と既定の色を返す(): void
    {
        $this->assertEquals(
            [new PokemonTypeLabel('stellar', '#68A090')],
            (new PokemonTypeLabeler())->toLabels([self::type(1, 'stellar')]),
        );
    }

    private static function type(int $slot, string $name): PokemonType
    {
        return new PokemonType($slot, new NamedAPIResource($name, 'https://pokeapi.co/api/v2/type/' . $name . '/'));
    }
}
