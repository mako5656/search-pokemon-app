<?php

declare(strict_types=1);

namespace App\Tests\UseCase;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\DTO\SearchResult\PokemonCard;
use App\DTO\SearchResult\PokemonTypeLabel;
use App\Enum\PokemonImageEnum;
use App\Enum\PokemonTypeEnum;
use App\Service\PokemonTypeMatcher;
use App\Service\PokemonCardFactory;
use App\Exception\PokeApiException;
use App\Service\PokemonImageSelector;
use App\Service\PokemonTypeLabeler;
use App\Service\PokeApiClient;
use App\UseCase\SearchPokemonInput;
use App\UseCase\SearchPokemonUseCase;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

class SearchPokemonUseCaseTest extends TestCase
{
    use ProphecyTrait;

    /** @var ObjectProphecy<PokeApiClient> */
    private ObjectProphecy $pokeApi;

    protected function setUp(): void
    {
        $this->pokeApi = $this->prophesize(PokeApiClient::class);
    }

    public function test_名前で検索すると一致したポケモンを返す(): void
    {
        $this->pokeApi->fetchPokemonName('pikachu')->willReturn(self::pokemon(25, 'pikachu', 'electric'));

        $result = $this->useCase()->execute($this->input('pikachu'));

        $this->assertEquals(
            [new PokemonCard(25, 'pikachu', 'https://example.com/25.png', [new PokemonTypeLabel('でんき', '#F7D02C')])],
            $result,
        );
    }

    public function test_存在しない名前で検索すると空の結果を返す(): void
    {
        $this->pokeApi->fetchPokemonName('notapokemon')->willReturn(null);

        $result = $this->useCase()->execute($this->input('notapokemon'));

        $this->assertSame([], $result);
    }

    public function test_名前で検索してタイプが一致しなければ空の結果を返す(): void
    {
        $this->pokeApi->fetchPokemonName('pikachu')->willReturn(self::pokemon(25, 'pikachu', 'electric'));

        $result = $this->useCase()->execute($this->input('pikachu', PokemonTypeEnum::ほのお));

        $this->assertSame([], $result);
    }

    public function test_名前がなければ図鑑番号順に10件を返す(): void
    {
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => self::pokemonWithId($args, static fn (int $id) => 'normal')
        );

        $result = $this->useCase()->execute($this->input(null));

        $this->assertSame(range(1, 10), self::ids($result));
        $this->pokeApi->fetchPokemonId(11)->shouldNotHaveBeenCalled();
    }

    public function test_名前がなくタイプを指定するとタイプの一覧から図鑑番号順に10件を返す(): void
    {
        $this->pokeApi->fetchPokemonIdsByType(PokemonTypeEnum::こおり)->willReturn(
            [10285, 124, 87, 91, 131, 144, 215, 220, 221, 225, 238, 361, 362]
        );
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => self::pokemonWithId($args, static fn (int $id) => 'ice')
        );

        $result = $this->useCase()->execute($this->input(null, PokemonTypeEnum::こおり));

        $this->assertSame([87, 91, 124, 131, 144, 215, 220, 221, 225, 238], self::ids($result));
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->shouldHaveBeenCalledTimes(10);
        $this->pokeApi->fetchPokemonId(10285)->shouldNotHaveBeenCalled();
    }

    public function test_タイプの一覧が10件未満ならあるだけ返す(): void
    {
        $this->pokeApi->fetchPokemonIdsByType(PokemonTypeEnum::フェアリー)->willReturn([35, 36, 10001]);
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => self::pokemonWithId($args, static fn (int $id) => 'fairy')
        );

        $result = $this->useCase()->execute($this->input(null, PokemonTypeEnum::フェアリー));

        $this->assertSame([35, 36], self::ids($result));
    }

    public function test_取得できなかったポケモンは結果に含めない(): void
    {
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->will(
            static fn (array $args) => self::pokemonWithId($args, static fn (int $id) => $id === 3 ? null : 'normal')
        );

        $result = $this->useCase()->execute($this->input(null));

        $this->assertSame([1, 2, 4, 5, 6, 7, 8, 9, 10], self::ids($result));
    }

    public function test_APIの障害を呼び出し元に伝える(): void
    {
        $this->pokeApi->fetchPokemonName('pikachu')->willThrow(new PokeApiException('接続失敗'));

        $this->expectException(PokeApiException::class);
        $this->useCase()->execute($this->input('pikachu'));
    }

    public function test_タイプの候補が空なら個別取得しない(): void
    {
        $this->pokeApi->fetchPokemonIdsByType(PokemonTypeEnum::こおり)->willReturn([]);
        $this->pokeApi->fetchPokemonId(Argument::any())->shouldNotBeCalled();

        $this->assertSame([], $this->useCase()->execute($this->input(null, PokemonTypeEnum::こおり)));
    }

    /**
     * @param list<PokemonCard> $cards
     *
     * @return list<int>
     */
    private static function ids(array $cards): array
    {
        return array_map(static fn (PokemonCard $card) => $card->id, $cards);
    }

    private function useCase(): SearchPokemonUseCase
    {
        return new SearchPokemonUseCase(
            $this->pokeApi->reveal(),
            new PokemonTypeMatcher(),
            new PokemonCardFactory(new PokemonImageSelector(), new PokemonTypeLabeler()),
        );
    }

    private function input(?string $name, ?PokemonTypeEnum $type = null): SearchPokemonInput
    {
        return new SearchPokemonInput($name, $type, PokemonImageEnum::デフォルト);
    }

    /**
     * fetchPokemonId() に渡された図鑑番号のポケモンを作る。$typeOf が null を返したら、ポケモンが存在しないものとする。
     *
     * @param array<mixed> $args
     * @param callable(int): ?string $typeOf
     */
    private static function pokemonWithId(array $args, callable $typeOf): ?Pokemon
    {
        $id = $args[0] ?? null;
        self::assertIsInt($id);
        $type = $typeOf($id);

        return $type === null ? null : self::pokemon($id, 'pokemon' . $id, $type);
    }

    private static function pokemon(int $id, string $name, string $type): Pokemon
    {
        return new Pokemon(
            $id,
            $name,
            [new PokemonType(1, new NamedAPIResource($type, 'https://pokeapi.co/api/v2/type/' . $type . '/'))],
            new PokemonSprites('https://example.com/' . $id . '.png', null, null, null),
        );
    }
}
