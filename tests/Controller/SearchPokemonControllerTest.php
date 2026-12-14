<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Enum\PokemonTypeEnum;
use App\Exception\PokeApiException;
use App\Service\PokeApiClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Prophecy\Argument;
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
        $this->assertCount(1, $crawler->filter('form[method="get"]'));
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

    public function test_初めて開いたときはPokeAPIを呼ばない(): void
    {
        $this->client->request('GET', '/search_pokemon?utm_source=share');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('main h2', 'どんなポケモンに出会えるかな？');
        $this->pokeApi->fetchPokemonName(Argument::any())->shouldNotHaveBeenCalled();
        $this->pokeApi->fetchPokemonId(Argument::any())->shouldNotHaveBeenCalled();
        $this->pokeApi->fetchPokemonIdsByType(Argument::any())->shouldNotHaveBeenCalled();
    }

    public function test_検索すると条件がURLに載りCSRFトークンは載らない(): void
    {
        $this->pokeApi->fetchPokemonName('charizard')->willReturn(self::charizard());

        $this->search('charizard');

        $query = $this->client->getRequest()->query->all();
        $this->assertSame(['name' => 'charizard', 'type' => '', 'image' => 'Official-Artwork'], $query);
    }

    public function test_URLを直接開くと入力欄と結果を再現する(): void
    {
        $this->pokeApi->fetchPokemonName('charizard')->willReturn(self::charizard());

        $crawler = $this->client->request('GET', '/search_pokemon?name=charizard&type=fire&image=Official-Artwork');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('article h3', 'charizard');
        $this->assertInputValueSame('name', 'charizard');
        $this->assertSame('fire', $crawler->filter('select[name="type"] option[selected]')->attr('value'));
        $this->assertSame('Official-Artwork', $crawler->filter('select[name="image"] option[selected]')->attr('value'));
    }

    public function test_画像の指定がないURLはデフォルトの画像で表示する(): void
    {
        $this->pokeApi->fetchPokemonIdsByType(PokemonTypeEnum::ほのお)->willReturn([6]);
        $this->pokeApi->fetchPokemonId(6)->willReturn(self::charizard());

        $crawler = $this->client->request('GET', '/search_pokemon?type=fire');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('article h3', 'charizard');
        $this->assertSelectorTextContains('article', '画像なし');
        $this->assertSame('Front-Default', $crawler->filter('select[name="image"] option[selected]')->attr('value'));
    }

    public function test_条件を指定せずに検索できる(): void
    {
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->willReturn(self::charizard());

        $this->search('');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'ポケモンが見つかりました！');
        $this->pokeApi->fetchPokemonId(Argument::type('int'))->shouldHaveBeenCalledTimes(10);
    }

    public function test_リセットは検索条件のないURLに戻る(): void
    {
        $this->pokeApi->fetchPokemonName('charizard')->willReturn(self::charizard());
        $this->client->request('GET', '/search_pokemon?name=charizard&image=Home');

        $this->client->clickLink('リセット');

        $this->assertSame('', $this->client->getRequest()->getQueryString() ?? '');
        $this->assertSelectorTextContains('main h2', 'どんなポケモンに出会えるかな？');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidQueries(): iterable
    {
        yield '選択肢にないタイプ' => ['type=unknown'];
        yield '選択肢にない画像' => ['name=pikachu&image=Back'];
        yield '名前が配列' => ['name[]=pikachu'];
        yield 'タイプが配列' => ['type[a]=fire'];
    }

    #[DataProvider('invalidQueries')]
    public function test_不正なURLではPokeAPIを呼ばない(string $query): void
    {
        $this->client->request('GET', '/search_pokemon?' . $query);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('article');
        $this->pokeApi->fetchPokemonName(Argument::any())->shouldNotHaveBeenCalled();
        $this->pokeApi->fetchPokemonId(Argument::any())->shouldNotHaveBeenCalled();
        $this->pokeApi->fetchPokemonIdsByType(Argument::any())->shouldNotHaveBeenCalled();
    }

    private function search(string $name): Crawler
    {
        $this->client->request('GET', '/search_pokemon');

        return $this->client->submitForm('検索', [
            'name' => $name,
            'image' => 'Official-Artwork',
        ], 'GET');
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
