<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\Exception\PokeApiException;
use App\Service\PokeApiClient;
use App\Tests\Support\PokemonFixture;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $this->assertSelectorTextContains('#search-guide h2', 'どんなポケモンに出会えるかな？');
        $this->assertSelectorNotExists('input[name="page"]');
        $this->assertSelectorExists('link[rel="stylesheet"][href^="/assets/styles/app-"]');
        $this->assertSelectorNotExists('script[src*="cdn.tailwindcss.com"]');
    }

    public function test_名前で検索すると画像とタイプを表示する(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());

        $crawler = $this->search(['name' => 'charizard', 'image' => 'Official-Artwork']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'ポケモンが見つかりました！');
        $this->assertSelectorTextContains('#results-title', '1匹が一致');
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
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());

        $this->search(['name' => 'notapokemon']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'ポケモンが見つかりませんでした。');
        $this->assertSelectorNotExists('article');
    }

    public function test_PokeAPIから取得できなければメッセージを表示する(): void
    {
        $this->pokeApi->fetchAllPokemon()->willThrow(new PokeApiException('timeout'));

        $this->search(['name' => 'charizard']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'PokeAPI からデータを取得できませんでした。');
        $this->assertSelectorNotExists('article');
    }

    public function test_初めて開いたときはPokeAPIを呼ばない(): void
    {
        $this->client->request('GET', '/search_pokemon?utm_source=share');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#search-guide h2', 'どんなポケモンに出会えるかな？');
        $this->pokeApi->fetchAllPokemon()->shouldNotHaveBeenCalled();
    }

    public function test_検索すると条件がURLに載りCSRFトークンとページ番号は載らない(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());

        $this->search(['name' => 'charizard', 'height_min' => '1.5']);

        $query = $this->client->getRequest()->query->all();
        $this->assertSame('charizard', $query['name'] ?? null);
        $this->assertSame('1.5', $query['height_min'] ?? null);
        $this->assertArrayNotHasKey('page', $query);
        $this->assertArrayNotHasKey('_token', $query);
    }

    public function test_URLを直接開くと入力欄と結果を再現する(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());

        $crawler = $this->client->request('GET', '/search_pokemon?type=fire&type2=flying&type_mode=all&height_min=1&weight_max=100&image=Official-Artwork');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['charizard'], $crawler->filter('article h3')->each(static fn (Crawler $name) => $name->text()));
        $this->assertSame('fire', $crawler->filter('select[name="type"] option[selected]')->attr('value'));
        $this->assertSame('flying', $crawler->filter('select[name="type2"] option[selected]')->attr('value'));
        $this->assertInputValueSame('height_min', '1');
        $this->assertInputValueSame('weight_max', '100');
        $this->assertSame('Official-Artwork', $crawler->filter('select[name="image"] option[selected]')->attr('value'));
    }

    public function test_画像の指定がないURLはデフォルトの画像で表示する(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());

        $crawler = $this->client->request('GET', '/search_pokemon?name=charizard');

        $this->assertSelectorTextContains('article', '画像なし');
        $this->assertSame('Front-Default', $crawler->filter('select[name="image"] option[selected]')->attr('value'));
    }

    public function test_ページ移動のリンクは検索条件を引き継ぐ(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());

        $crawler = $this->client->request('GET', '/search_pokemon?type=normal&image=Home');
        $this->assertSelectorTextContains('#results-title', '45匹が一致');
        $this->assertCount(20, $crawler->filter('article'));

        $this->client->clickLink('次へ →');

        $query = $this->client->getRequest()->query->all();
        $this->assertSame(['type' => 'normal', 'image' => 'Home', 'page' => '2'], $query);
        $this->assertSelectorTextContains('nav[aria-label="ページ"]', '2 / 3');
        $this->assertSelectorTextContains('article h3', 'pokemon21');
    }

    public function test_ページを移動してから条件を変えて検索すると1ページ目に戻る(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());
        $this->client->request('GET', '/search_pokemon?type=normal&page=3');

        $this->client->submitForm('検索', ['id_max' => '130'], 'GET');

        $this->assertArrayNotHasKey('page', $this->client->getRequest()->query->all());
        $this->assertSelectorTextContains('nav[aria-label="ページ"]', '1 / 2');
    }

    public function test_リセットは検索条件のないURLに戻る(): void
    {
        $this->pokeApi->fetchAllPokemon()->willReturn(self::pokedex());
        $this->client->request('GET', '/search_pokemon?name=charizard&image=Home');

        $this->client->clickLink('リセット');

        $this->assertSame('', $this->client->getRequest()->getQueryString() ?? '');
        $this->assertSelectorTextContains('#search-guide h2', 'どんなポケモンに出会えるかな？');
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
        yield '負の数' => ['height_min=-1'];
        yield '下限が上限より大きい' => ['total_min=600&total_max=500'];
        yield 'ページが0' => ['type=fire&page=0'];
    }

    #[DataProvider('invalidQueries')]
    public function test_不正なURLではPokeAPIを呼ばない(string $query): void
    {
        $this->client->request('GET', '/search_pokemon?' . $query);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('article');
        $this->pokeApi->fetchAllPokemon()->shouldNotHaveBeenCalled();
    }

    /**
     * @param array<string, string> $fields
     */
    private function search(array $fields): Crawler
    {
        $this->client->request('GET', '/search_pokemon');

        return $this->client->submitForm('検索', $fields, 'GET');
    }

    /**
     * charizard（ほのお・ひこう、1.7m・90.5kg）と、ノーマルタイプのポケモン 45 匹。
     *
     * @return list<Pokemon>
     */
    private static function pokedex(): array
    {
        $pokemon = [PokemonFixture::create(
            id: 6,
            name: 'charizard',
            types: ['fire', 'flying'],
            sprites: new PokemonSprites(null, null, null, 'https://example.com/charizard-artwork.png'),
            heightDecimetres: 17,
            weightHectograms: 905,
        )];
        foreach (range(1, 45) as $number) {
            $pokemon[] = PokemonFixture::create(id: 100 + $number, name: 'pokemon' . $number, types: ['normal']);
        }

        return $pokemon;
    }
}
