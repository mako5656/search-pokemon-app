<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\EvolutionStage;
use App\Exception\PokeApiException;
use App\Service\PokeApiClient;
use App\Service\PokeApiResponseMapper;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * @phpstan-type HistoryEntry array{request: RequestInterface, response: ResponseInterface|null, error: mixed, options: array<mixed>}
 */
class PokeApiClientTest extends TestCase
{
    /**
     * Guzzle が送ったリクエストの記録（Middleware::history() が書き込む）
     *
     * @var array<HistoryEntry>|\ArrayAccess<int, HistoryEntry>
     */
    private array|\ArrayAccess $history = [];

    public function test_GraphQLのクエリをPOSTで送る(): void
    {
        $this->pokeApi(new Response(200, [], $this->json([self::row(1)])))->fetchAllPokemon();

        $request = $this->request(0);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://graphql.pokeapi.co/v1beta2', (string) $request->getUri());
        $body = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($body);
        $this->assertIsString($body['query'] ?? null);
        $this->assertStringContainsString('is_default: {_eq: true}', $body['query']);
    }

    public function test_ポケモンの項目を読み取る(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->json([self::row(6)])))->fetchAllPokemon()[0];

        $this->assertSame(6, $pokemon->id);
        $this->assertSame('pokemon6', $pokemon->name);
        $this->assertSame(['fire', 'flying'], array_map(static fn ($type) => $type->name, $pokemon->types));
        $this->assertSame(1.7, $pokemon->heightMetres());
        $this->assertSame(90.5, $pokemon->weightKilograms());
        $this->assertSame(78, $pokemon->stats['hp']);
        $this->assertSame(534, $pokemon->statTotal());
        $this->assertSame(1, $pokemon->generation);
        $this->assertFalse($pokemon->legendary);
        $this->assertTrue($pokemon->mythical);
        $this->assertSame('https://example.com/6.png', $pokemon->sprites->frontDefault);
        $this->assertNull($pokemon->sprites->dreamWorld);
        $this->assertSame('https://example.com/6-artwork.png', $pokemon->sprites->officialArtwork);
    }

    public function test_進化の段階を進化前と進化先の有無から決める(): void
    {
        $rows = [
            self::row(1),
            self::row(2, evolvesFrom: 1),
            self::row(3, evolvesFrom: 2),
            self::row(128),
            self::row(172),
            self::row(25, evolvesFrom: 172),
        ];

        $stages = [];
        foreach ($this->pokeApi(new Response(200, [], $this->json($rows)))->fetchAllPokemon() as $pokemon) {
            $stages[$pokemon->id] = $pokemon->evolutionStage;
        }

        $this->assertSame([
            1 => EvolutionStage::進化前,
            2 => EvolutionStage::中間,
            3 => EvolutionStage::最終,
            128 => EvolutionStage::進化しない,
            172 => EvolutionStage::進化前,
            25 => EvolutionStage::最終,
        ], $stages);
    }

    public function test_画像がなければnullにする(): void
    {
        $row = self::row(1);
        $row['pokemonsprites'] = [];

        $pokemon = $this->pokeApi(new Response(200, [], $this->json([$row])))->fetchAllPokemon()[0];

        $this->assertNull($pokemon->sprites->frontDefault);
        $this->assertNull($pokemon->sprites->officialArtwork);
    }

    public function test_取得した結果をキャッシュして2回目は送らない(): void
    {
        $pokeApi = $this->pokeApi(new Response(200, [], $this->json([self::row(1)])));

        $pokeApi->fetchAllPokemon();
        $second = $pokeApi->fetchAllPokemon();

        $this->assertSame(1, $this->requestCount());
        $this->assertSame(1, $second[0]->id);
    }

    public function test_失敗した結果はキャッシュしない(): void
    {
        $pokeApi = $this->pokeApi(new Response(503), new Response(200, [], $this->json([self::row(1)])));

        try {
            $pokeApi->fetchAllPokemon();
            $this->fail('例外が投げられていません。');
        } catch (PokeApiException) {
        }

        $this->assertSame(1, $pokeApi->fetchAllPokemon()[0]->id);
        $this->assertSame(2, $this->requestCount());
    }

    public function test_GraphQLのerrorsがあればdataがあっても例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('field not found');

        $json = json_encode([
            'data' => ['pokemon' => [self::row(1)]],
            'errors' => [['message' => 'field not found']],
        ], JSON_THROW_ON_ERROR);
        $this->pokeApi(new Response(200, [], $json))->fetchAllPokemon();
    }

    public function test_200以外なら例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('ステータス 503');

        $this->pokeApi(new Response(503))->fetchAllPokemon();
    }

    public function test_接続できなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('接続できませんでした');

        $this->pokeApi(new ConnectException('timeout', new Request('POST', '')))->fetchAllPokemon();
    }

    public function test_JSONでなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('JSON');

        $this->pokeApi(new Response(200, [], '<html>'))->fetchAllPokemon();
    }

    public function test_dataがなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('data が想定した形ではありません');

        $this->pokeApi(new Response(200, [], '{"data":null}'))->fetchAllPokemon();
    }

    public function test_項目の型が違えば例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('pokemonspecy.is_legendary が想定した形ではありません');

        $row = self::row(1);
        $row['pokemonspecy']['is_legendary'] = 'false';
        $this->pokeApi(new Response(200, [], $this->json([$row])))->fetchAllPokemon();
    }

    /**
     * GraphQL が返す pokemon の1行。id 6 だけ、リザードンに近い値にしている。
     *
     * @return array{id: int, name: string, height: int, weight: int, pokemonspecy: array<string, mixed>, pokemontypes: list<mixed>, pokemonstats: list<mixed>, pokemonsprites: list<mixed>}
     */
    private static function row(int $id, ?int $evolvesFrom = null): array
    {
        $stats = $id === 6
            ? ['hp' => 78, 'attack' => 84, 'defense' => 78, 'special-attack' => 109, 'special-defense' => 85, 'speed' => 100]
            : ['hp' => 50, 'attack' => 50, 'defense' => 50, 'special-attack' => 50, 'special-defense' => 50, 'speed' => 50];

        return [
            'id' => $id,
            'name' => 'pokemon' . $id,
            'height' => $id === 6 ? 17 : 4,
            'weight' => $id === 6 ? 905 : 60,
            'pokemonspecy' => [
                'id' => $id,
                'generation_id' => 1,
                'is_legendary' => false,
                'is_mythical' => $id === 6,
                'evolves_from_species_id' => $evolvesFrom,
            ],
            'pokemontypes' => $id === 6
                ? [['slot' => 1, 'type' => ['name' => 'fire']], ['slot' => 2, 'type' => ['name' => 'flying']]]
                : [['slot' => 1, 'type' => ['name' => 'normal']]],
            'pokemonstats' => array_map(
                static fn (string $name, int $value) => ['base_stat' => $value, 'stat' => ['name' => $name]],
                array_keys($stats),
                array_values($stats),
            ),
            'pokemonsprites' => [[
                'front_default' => 'https://example.com/' . $id . '.png',
                'dream_world' => null,
                'home' => null,
                'official_artwork' => 'https://example.com/' . $id . '-artwork.png',
            ]],
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function json(array $rows): string
    {
        return json_encode(['data' => ['pokemon' => $rows]], JSON_THROW_ON_ERROR);
    }

    private function requestCount(): int
    {
        $count = 0;
        while (isset($this->history[$count])) {
            ++$count;
        }

        return $count;
    }

    private function request(int $index): RequestInterface
    {
        $entry = $this->history[$index] ?? null;
        $this->assertNotNull($entry, 'リクエストが送られていません。');

        return $entry['request'];
    }

    private function pokeApi(ResponseInterface|\Throwable ...$responses): PokeApiClient
    {
        $handlerStack = HandlerStack::create(new MockHandler($responses));
        $handlerStack->push(Middleware::history($this->history));

        return new PokeApiClient(
            new Client([
                'handler' => $handlerStack,
                'base_uri' => 'https://graphql.pokeapi.co/v1beta2',
            ]),
            new PokeApiResponseMapper(),
            new ArrayAdapter(),
        );
    }
}
