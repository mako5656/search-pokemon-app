<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\PokemonTypeEnum;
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

    public function test_名前で取得するとポケモンを返す(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonName('pikachu');

        $this->assertNotNull($pokemon);
        $this->assertSame(25, $pokemon->id);
        $this->assertSame('pikachu', $pokemon->name);
        $this->assertSame('https://pokeapi.co/api/v2/pokemon/pikachu', $this->firstRequestUri());
    }

    public function test_番号で取得するとポケモンを返す(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonId(25);

        $this->assertSame(25, $pokemon?->id);
        $this->assertSame('https://pokeapi.co/api/v2/pokemon/25', $this->firstRequestUri());
    }

    public function test_ハイフンを含む名前で取得できる(): void
    {
        $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonName('mr-mime');

        $this->assertSame('https://pokeapi.co/api/v2/pokemon/mr-mime', $this->firstRequestUri());
    }

    public function test_英数字とハイフン以外を含む名前はAPIを呼ばずにnullを返す(): void
    {
        $pokeApi = $this->pokeApi(new Response(200, [], $this->pokemonJson()));

        $this->assertNull($pokeApi->fetchPokemonName('../type/fire'));
        $this->assertNull($pokeApi->fetchPokemonName('pika chu'));
        $this->assertNull($pokeApi->fetchPokemonName('ピカチュウ'));
        $this->assertSame([], $this->history);
    }

    public function test_タイプと画像を読み取る(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonName('pikachu');

        $this->assertNotNull($pokemon);
        $this->assertCount(1, $pokemon->types);
        $this->assertSame(1, $pokemon->types[0]->slot);
        $this->assertSame('electric', $pokemon->types[0]->type->name);
        $this->assertSame('https://example.com/front_default.png', $pokemon->sprites->frontDefault);
        $this->assertSame('https://example.com/dream_world.svg', $pokemon->sprites->dreamWorld);
        $this->assertSame('https://example.com/home.png', $pokemon->sprites->home);
        $this->assertNull($pokemon->sprites->officialArtwork);
    }

    public function test_画像の項目がなければnullにする(): void
    {
        $json = $this->pokemonJson(['sprites' => ['front_default' => null]]);
        $pokemon = $this->pokeApi(new Response(200, [], $json))->fetchPokemonName('pikachu');

        $this->assertNotNull($pokemon);
        $this->assertNull($pokemon->sprites->frontDefault);
        $this->assertNull($pokemon->sprites->dreamWorld);
    }

    public function test_idが数値でなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('id が想定した形ではありません');

        $this->pokeApi(new Response(200, [], $this->pokemonJson(['id' => '25'])))->fetchPokemonName('pikachu');
    }

    public function test_タイプの形が違えば例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('types.type.name が想定した形ではありません');

        $json = $this->pokemonJson(['types' => [['slot' => 1, 'type' => ['url' => 'https://pokeapi.co/api/v2/type/13/']]]]);
        $this->pokeApi(new Response(200, [], $json))->fetchPokemonName('pikachu');
    }

    public function test_404ならnullを返す(): void
    {
        $this->assertNull($this->pokeApi(new Response(404))->fetchPokemonName('notapokemon'));
    }

    public function test_404以外のエラーなら例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('ステータス 503');

        $this->pokeApi(new Response(503))->fetchPokemonName('pikachu');
    }

    public function test_接続できなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('接続できませんでした');

        $this->pokeApi(new ConnectException('timeout', new Request('GET', 'pokemon/pikachu')))->fetchPokemonName('pikachu');
    }

    public function test_JSONでなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('JSON');

        $this->pokeApi(new Response(200, [], '<html>'))->fetchPokemonName('pikachu');
    }

    public function test_タイプで取得すると図鑑番号の一覧を返す(): void
    {
        $json = json_encode(['pokemon' => [
            ['slot' => 2, 'pokemon' => ['name' => 'dewgong', 'url' => 'https://pokeapi.co/api/v2/pokemon/87/']],
            ['slot' => 1, 'pokemon' => ['name' => 'froslass-mega', 'url' => 'https://pokeapi.co/api/v2/pokemon/10285/']],
        ]], JSON_THROW_ON_ERROR);

        $ids = $this->pokeApi(new Response(200, [], $json))->fetchPokemonIdsByType(PokemonTypeEnum::こおり);

        $this->assertSame([87, 10285], $ids);
        $this->assertSame('https://pokeapi.co/api/v2/type/ice', $this->firstRequestUri());
    }

    public function test_タイプの一覧のURLから番号を読めなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('pokemon.pokemon.url が想定した形ではありません');

        $json = json_encode(['pokemon' => [
            ['slot' => 1, 'pokemon' => ['name' => 'dewgong', 'url' => 'https://pokeapi.co/api/v2/pokemon/dewgong/']],
        ]], JSON_THROW_ON_ERROR);
        $this->pokeApi(new Response(200, [], $json))->fetchPokemonIdsByType(PokemonTypeEnum::こおり);
    }

    public function test_JSONの値が配列でなければ例外を投げる(): void
    {
        $this->expectException(PokeApiException::class);
        $this->expectExceptionMessage('レスポンスが想定した形ではありません');

        $this->pokeApi(new Response(200, [], 'null'))->fetchPokemonId(25);
    }

    public function test_タイプが404なら空の一覧を返す(): void
    {
        $this->assertSame([], $this->pokeApi(new Response(404))->fetchPokemonIdsByType(PokemonTypeEnum::こおり));
    }

    public function test_画像の途中の値が配列でなくても画像なしとして扱う(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->pokemonJson(['sprites' => 'invalid'])))->fetchPokemonId(25);

        $this->assertNotNull($pokemon);
        $this->assertNull($pokemon->sprites->frontDefault);
        $this->assertNull($pokemon->sprites->dreamWorld);
        $this->assertNull($pokemon->sprites->home);
        $this->assertNull($pokemon->sprites->officialArtwork);
    }

    private function firstRequestUri(): string
    {
        $entry = $this->history[0] ?? null;
        $this->assertNotNull($entry, 'リクエストが送られていません。');

        return (string) $entry['request']->getUri();
    }

    private function pokeApi(ResponseInterface|\Throwable $response): PokeApiClient
    {
        $handlerStack = HandlerStack::create(new MockHandler([$response]));
        $handlerStack->push(Middleware::history($this->history));

        return new PokeApiClient(new Client([
            'handler' => $handlerStack,
            'base_uri' => 'https://pokeapi.co/api/v2/',
        ]), new PokeApiResponseMapper());
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function pokemonJson(array $overrides = []): string
    {
        return json_encode(array_replace([
            'id' => 25,
            'name' => 'pikachu',
            'sprites' => [
                'front_default' => 'https://example.com/front_default.png',
                'other' => [
                    'dream_world' => ['front_default' => 'https://example.com/dream_world.svg'],
                    'home' => ['front_default' => 'https://example.com/home.png'],
                    'official-artwork' => ['front_default' => null],
                ],
            ],
            'types' => [
                ['slot' => 1, 'type' => ['name' => 'electric', 'url' => 'https://pokeapi.co/api/v2/type/13/']],
            ],
        ], $overrides), JSON_THROW_ON_ERROR);
    }
}
