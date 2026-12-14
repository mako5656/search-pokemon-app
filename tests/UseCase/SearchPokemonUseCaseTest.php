<?php

declare(strict_types=1);

namespace App\Tests\UseCase;

use App\DTO\PokeAPI\Pokemon;
use App\Enum\PokemonImageEnum;
use App\Enum\PokemonTypeEnum;
use App\Service\Filter\Filter;
use App\Service\GetImagePokemon;
use App\Service\GetTypePokemon;
use App\Service\PokeAPI;
use App\UseCase\SearchPokemonInput;
use App\UseCase\SearchPokemonUseCase;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

class SearchPokemonUseCaseTest extends TestCase
{
    use ProphecyTrait;

    /** @var ObjectProphecy<PokeAPI> */
    private ObjectProphecy $pokeApi;

    protected function setUp(): void
    {
        $this->pokeApi = $this->prophesize(PokeAPI::class);
    }

    public function test_名前で検索すると一致したポケモンを返す(): void
    {
        $this->pokeApi->fetchPokemonName('pikachu')->willReturn(self::pokemon(25, 'pikachu', 'electric'));

        $result = $this->useCase()->execute($this->input('pikachu'));

        $this->assertSame([25], $result->getId());
        $this->assertSame(['pikachu'], $result->getName());
        $this->assertSame(['https://example.com/25.png'], $result->getImage());
        $this->assertSame([['#F7D02C']], $result->getTypeColor());
    }

    public function test_存在しない名前で検索すると空の結果を返す(): void
    {
        $this->pokeApi->fetchPokemonName('notapokemon')->willReturn(null);

        $result = $this->useCase()->execute($this->input('notapokemon'));

        $this->assertSame([], $result->getId());
    }

    public function test_名前で検索してタイプが一致しなければ空の結果を返す(): void
    {
        $this->pokeApi->fetchPokemonName('pikachu')->willReturn(self::pokemon(25, 'pikachu', 'electric'));

        $result = $this->useCase()->execute($this->input('pikachu', PokemonTypeEnum::ほのお));

        $this->assertSame([], $result->getId());
    }

    public function test_名前がなければ図鑑番号順に10件を返す(): void
    {
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => self::pokemon($args[0], 'pokemon' . $args[0], 'normal')
        );

        $result = $this->useCase()->execute($this->input(null));

        $this->assertSame(range(1, 10), $result->getId());
        $this->pokeApi->fetchPokemonId(11)->shouldNotHaveBeenCalled();
    }

    public function test_名前がなくタイプを指定すると一致するポケモンだけを集める(): void
    {
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => self::pokemon($args[0], 'pokemon' . $args[0], $args[0] % 2 === 0 ? 'fire' : 'water')
        );

        $result = $this->useCase()->execute($this->input(null, PokemonTypeEnum::ほのお));

        $this->assertSame([2, 4, 6, 8, 10, 12, 14, 16, 18, 20], $result->getId());
    }

    public function test_ポケモンが取得できなくなったら集めるのをやめる(): void
    {
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => $args[0] <= 3 ? self::pokemon($args[0], 'pokemon' . $args[0], 'normal') : null
        );

        $result = $this->useCase()->execute($this->input(null));

        $this->assertSame([1, 2, 3], $result->getId());
    }

    private function useCase(): SearchPokemonUseCase
    {
        return new SearchPokemonUseCase(
            $this->pokeApi->reveal(),
            new Filter(),
            new GetImagePokemon(),
            new GetTypePokemon(),
        );
    }

    private function input(?string $name, ?PokemonTypeEnum $type = null): SearchPokemonInput
    {
        return new SearchPokemonInput($name, $type, PokemonImageEnum::デフォルト);
    }

    private static function pokemon(int $id, string $name, string $type): Pokemon
    {
        return (new Pokemon())
            ->setId($id)
            ->setName($name)
            ->setSprites(['front_default' => 'https://example.com/' . $id . '.png'])
            ->setTypes([
                [
                    'slot' => 1,
                    'type' => [
                        'name' => $type,
                        'url' => 'https://pokeapi.co/api/v2/type/1/',
                    ],
                ],
            ]);
    }
}
