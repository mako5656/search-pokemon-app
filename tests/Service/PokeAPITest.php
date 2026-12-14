<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Exception\PokeApiException;
use App\Service\PokeAPI;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

class PokeAPITest extends TestCase
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    public function test_名前で取得するとポケモンを返す(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonName('pikachu');

        $this->assertNotNull($pokemon);
        $this->assertSame(25, $pokemon->getId());
        $this->assertSame('pikachu', $pokemon->getName());
        $this->assertSame('https://pokeapi.co/api/v2/pokemon/pikachu', (string) $this->history[0]['request']->getUri());
    }

    public function test_番号で取得するとポケモンを返す(): void
    {
        $pokemon = $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonId(25);

        $this->assertSame(25, $pokemon?->getId());
        $this->assertSame('https://pokeapi.co/api/v2/pokemon/25', (string) $this->history[0]['request']->getUri());
    }

    public function test_ハイフンを含む名前で取得できる(): void
    {
        $this->pokeApi(new Response(200, [], $this->pokemonJson()))->fetchPokemonName('mr-mime');

        $this->assertSame('https://pokeapi.co/api/v2/pokemon/mr-mime', (string) $this->history[0]['request']->getUri());
    }

    public function test_英数字とハイフン以外を含む名前はAPIを呼ばずにnullを返す(): void
    {
        $pokeApi = $this->pokeApi(new Response(200, [], $this->pokemonJson()));

        $this->assertNull($pokeApi->fetchPokemonName('../type/fire'));
        $this->assertNull($pokeApi->fetchPokemonName('pika chu'));
        $this->assertNull($pokeApi->fetchPokemonName('ピカチュウ'));
        $this->assertSame([], $this->history);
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

    private function pokeApi(ResponseInterface|\Throwable $response): PokeAPI
    {
        $handlerStack = HandlerStack::create(new MockHandler([$response]));
        $handlerStack->push(Middleware::history($this->history));

        return new PokeAPI(new Client([
            'handler' => $handlerStack,
            'base_uri' => 'https://pokeapi.co/api/v2/',
        ]));
    }

    private function pokemonJson(): string
    {
        return json_encode([
            'id' => 25,
            'name' => 'pikachu',
            'base_experience' => 112,
            'height' => 4,
            'is_default' => true,
            'order' => 35,
            'weight' => 60,
            'abilities' => [],
            'forms' => [],
            'game_indices' => [],
            'held_items' => [],
            'location_area_encounters' => 'https://pokeapi.co/api/v2/pokemon/25/encounters',
            'moves' => [],
            'past_types' => [],
            'sprites' => ['front_default' => 'https://example.com/25.png'],
            'species' => ['name' => 'pikachu', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/25/'],
            'stats' => [],
            'types' => [['slot' => 1, 'type' => ['name' => 'electric', 'url' => 'https://pokeapi.co/api/v2/type/13/']]],
        ], JSON_THROW_ON_ERROR);
    }
}
