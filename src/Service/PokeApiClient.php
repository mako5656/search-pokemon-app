<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\Exception\PokeApiException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * PokeAPI の GraphQL（https://pokeapi.co/docs/graphql）から、全ポケモンの検索に使う項目を取得する。
 * 接続先とタイムアウトは config/services.yaml の pokeapi.client、キャッシュの期間は config/packages/cache.yaml の pokeapi.cache で設定する。
 */
class PokeApiClient
{
    /**
     * フォルム違いを除いた全ポケモン（1種類につき1匹）を図鑑番号順に取る。利用者の入力はクエリに入れない。
     * 画像は sprites（JSON）から使う4種類の URL だけを取り出す。
     */
    private const string QUERY = <<<'GRAPHQL'
        query AllPokemon {
          pokemon(where: {is_default: {_eq: true}}, order_by: {id: asc}) {
            id
            name
            height
            weight
            pokemonspecy {
              id
              generation_id
              is_legendary
              is_mythical
              evolves_from_species_id
            }
            pokemontypes(order_by: {slot: asc}) {
              slot
              type { name }
            }
            pokemonstats {
              base_stat
              stat { name }
            }
            pokemonsprites {
              front_default: sprites(path: "front_default")
              dream_world: sprites(path: "other.dream_world.front_default")
              home: sprites(path: "other.home.front_default")
              official_artwork: sprites(path: "other[\"official-artwork\"].front_default")
            }
          }
        }
        GRAPHQL;

    /** Pokemon など、キャッシュに入れる DTO の形を変えたら 1 増やす */
    private const int CACHE_VERSION = 1;

    public function __construct(
        private readonly ClientInterface $client,
        private readonly PokeApiResponseMapper $responseMapper,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * 正常に取得できた結果だけをキャッシュする。取得に失敗したときは例外を投げ、キャッシュしない。
     *
     * @return list<Pokemon> 図鑑番号順
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    public function fetchAllPokemon(): array
    {
        // クエリか DTO の形を変えたら、古いキャッシュを読まないようにキーも変える
        $key = 'all_pokemon_v' . self::CACHE_VERSION . '_' . hash('xxh128', self::QUERY);

        return $this->cache->get($key, fn () => $this->requestAllPokemon());
    }

    /**
     * @return list<Pokemon>
     *
     * @throws PokeApiException
     */
    private function requestAllPokemon(): array
    {
        try {
            $response = $this->client->request('POST', '', [
                'json' => ['query' => self::QUERY],
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            throw new PokeApiException('PokeAPI に接続できませんでした。', 0, $e);
        }

        $statusCode = $response->getStatusCode();
        if ($statusCode !== 200) {
            throw new PokeApiException(sprintf('PokeAPI がステータス %d を返しました。', $statusCode));
        }

        try {
            $json = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new PokeApiException('PokeAPI のレスポンスを JSON として読めませんでした。', 0, $e);
        }

        return $this->responseMapper->toPokemonList($json);
    }
}
