<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Exception\PokeApiException;
use App\Service\PokeApiClient;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * 検索画面をリクエストから描画まで通して確かめる。PokeApiClient はモックに差し替え、PokeAPI は呼ばない。
 */
class SearchPokemonControllerTest extends WebTestCase
{
    use ProphecyTrait;

    private KernelBrowser $client;

    /** @var ObjectProphecy<PokeApiClient> */
    private ObjectProphecy $pokeApi;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->pokeApi = $this->prophesize(PokeApiClient::class);
        static::getContainer()->set(PokeApiClient::class, $this->pokeApi->reveal());
    }

    public function test_検索フォームを表示する(): void
    {
        $crawler = $this->client->request('GET', '/search_pokemon');

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $crawler->filter('form[name="search_pokemon"]'));
        $this->assertSelectorTextContains('main h2', 'どんなポケモンに出会えるかな？');
        $this->assertSelectorExists('link[rel="stylesheet"][href^="/assets/styles/app-"]');
        $this->assertSelectorNotExists('script[src*="cdn.tailwindcss.com"]');
    }

    public function test_名前で検索すると画像とタイプを表示する(): void
    {
        $this->pokeApi->fetchPokemonName('charizard')->willReturn(self::charizard());

        $crawler = $this->search('charizard');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'ポケモンが見つかりました！');
        $this->assertSelectorTextContains('article h3', 'charizard');
        $this->assertSame(
            'https://example.com/charizard-artwork.png',
            $crawler->filter('img[alt="charizardの画像"]')->attr('src'),
        );
        $this->assertSame(['ほのお', 'ひこう'], $crawler->filter('span[style*="background-color"]')->each(
            static fn (Crawler $badge) => $badge->text()
        ));
    }

    public function test_見つからなければメッセージを表示する(): void
    {
        $this->pokeApi->fetchPokemonName('notapokemon')->willReturn(null);

        $this->search('notapokemon');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'ポケモンが見つかりませんでした。');
    }

    public function test_PokeAPIから取得できなければメッセージを表示する(): void
    {
        $this->pokeApi->fetchPokemonName('charizard')->willThrow(new PokeApiException('timeout'));

        $this->search('charizard');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'PokeAPI からデータを取得できませんでした。');
    }

    private function search(string $name): Crawler
    {
        $this->client->request('GET', '/search_pokemon');

        return $this->client->submitForm('検索', [
            'search_pokemon[name]' => $name,
            'search_pokemon[image]' => 'Official-Artwork',
        ], 'POST', ['HTTP_ORIGIN' => 'http://localhost']);
    }

    private static function charizard(): Pokemon
    {
        return new Pokemon(
            6,
            'charizard',
            [
                new PokemonType(1, new NamedAPIResource('fire', 'https://pokeapi.co/api/v2/type/10/')),
                new PokemonType(2, new NamedAPIResource('flying', 'https://pokeapi.co/api/v2/type/3/')),
            ],
            new PokemonSprites(null, null, null, 'https://example.com/charizard-artwork.png'),
        );
    }
}
