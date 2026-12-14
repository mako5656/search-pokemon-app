<?php

declare(strict_types=1);

namespace App\Tests\UseCase;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\SearchQuery\NumericRange;
use App\DTO\SearchQuery\PokemonFilters;
use App\DTO\SearchResult\PokemonCard;
use App\DTO\SearchResult\PokemonSearchPage;
use App\DTO\SearchResult\PokemonTypeLabel;
use App\Enum\PokemonImageEnum;
use App\Enum\PokemonTypeEnum;
use App\Service\PokeApiClient;
use App\Service\PokemonCardFactory;
use App\Service\PokemonFilterMatcher;
use App\Service\PokemonImageSelector;
use App\Service\PokemonTypeLabeler;
use App\Tests\Support\PokemonFixture;
use App\UseCase\SearchPokemonInput;
use App\UseCase\SearchPokemonUseCase;
use PHPUnit\Framework\TestCase;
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

    public function test_一致したポケモンをカードにする(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn([
            PokemonFixture::create(id: 25, name: 'pikachu', types: ['electric']),
            PokemonFixture::create(id: 26, name: 'raichu', types: ['electric']),
        ]);

        $result = $this->execute(new PokemonFilters(name: 'pikachu'));

        $this->assertEquals(
            new PokemonSearchPage(
                [new PokemonCard(25, 'pikachu', 'https://example.com/25.png', [new PokemonTypeLabel('でんき', '#F7D02C')])],
                1,
                1,
                1,
            ),
            $result,
        );
    }

    public function test_一致しなければ0件を返す(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokemonUpTo(30));

        $result = $this->execute(new PokemonFilters(name: 'notapokemon'));

        $this->assertSame([], $result->cards);
        $this->assertSame(0, $result->total);
        $this->assertSame(1, $result->lastPage);
    }

    public function test_20番目より後のポケモンだけが一致しても見つける(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokemonUpTo(1025, static fn (int $id) => $id === 1000 ? ['ice'] : ['normal']));

        $result = $this->execute(new PokemonFilters(types: [PokemonTypeEnum::こおり]));

        $this->assertSame([1000], self::ids($result));
        $this->assertSame(1, $result->total);
    }

    public function test_一致した結果を1ページ20件に分ける(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokemonUpTo(50, static fn (int $id) => $id % 2 === 0 ? ['fire'] : ['water']));
        $filters = new PokemonFilters(types: [PokemonTypeEnum::ほのお]);

        $first = $this->execute($filters, 1);
        $second = $this->execute($filters, 2);

        $this->assertSame(25, $first->total);
        $this->assertSame(2, $first->lastPage);
        $this->assertSame(range(2, 40, 2), self::ids($first));
        $this->assertSame(range(42, 50, 2), self::ids($second));
    }

    public function test_最後のページより後を指定すると最後のページを返す(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokemonUpTo(45));

        $result = $this->execute(new PokemonFilters(), 99);

        $this->assertSame(3, $result->page);
        $this->assertSame(range(41, 45), self::ids($result));
    }

    public function test_複数の条件をすべて満たすものだけを返す(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokemonUpTo(30, static fn (int $id) => $id <= 10 ? ['fire'] : ['water']));

        $result = $this->execute(new PokemonFilters(types: [PokemonTypeEnum::ほのお], ranges: ['id' => new NumericRange(5)]));

        $this->assertSame(range(5, 10), self::ids($result));
    }

    private function execute(PokemonFilters $filters, int $page = 1): PokemonSearchPage
    {
        $useCase = new SearchPokemonUseCase(
            $this->pokeApi->reveal(),
            new PokemonFilterMatcher(),
            new PokemonCardFactory(new PokemonImageSelector(), new PokemonTypeLabeler()),
        );

        return $useCase->execute(new SearchPokemonInput($filters, PokemonImageEnum::デフォルト, $page));
    }

    /**
     * 図鑑番号 1 から $last までのポケモンを作る。
     *
     * @param (callable(int): list<string>)|null $typesOf
     *
     * @return list<Pokemon>
     */
    private static function pokemonUpTo(int $last, ?callable $typesOf = null): array
    {
        return array_map(
            static fn (int $id) => PokemonFixture::create(id: $id, types: $typesOf === null ? ['normal'] : $typesOf($id)),
            range(1, $last),
        );
    }

    /**
     * @return list<int>
     */
    private static function ids(PokemonSearchPage $page): array
    {
        return array_map(static fn (PokemonCard $card) => $card->id, $page->cards);
    }
}
