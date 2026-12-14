<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\Enum\PokemonTypeEnum;
use App\Exception\PokeApiException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * PokeAPI（https://pokeapi.co/docs/v2）からポケモンを取得する。
 * 接続先とタイムアウトは config/services.yaml の pokeapi.client で設定する。
 */
class PokeApiClient
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly PokeApiResponseMapper $responseMapper,
    ) {
    }

    /**
     * @return Pokemon|null ポケモンが存在しない場合は null
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    public function fetchPokemonName(string $name): ?Pokemon
    {
        // PokeAPI の名前は英数字とハイフンだけ（例：mr-mime）。それ以外の文字を含む名前は、
        // 送っても 403 が返るだけなので、存在しないものとして扱う
        if (preg_match('/\A[A-Za-z0-9-]+\z/', $name) !== 1) {
            return null;
        }

        return $this->fetchPokemon($name);
    }

    /**
     * @return Pokemon|null ポケモンが存在しない場合は null
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    public function fetchPokemonId(int $id): ?Pokemon
    {
        return $this->fetchPokemon((string) $id);
    }

    /**
     * @return list<int> そのタイプを持つポケモンの図鑑番号。PokeAPI が返した順で、フォルム違い（番号 10001 以降）も含む
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    public function fetchPokemonIdsByType(PokemonTypeEnum $type): array
    {
        $json = $this->fetchJson('type/' . $type->value);
        if ($json === null) {
            return [];
        }

        return $this->responseMapper->toPokemonIds($json);
    }

    private function fetchPokemon(string $idOrName): ?Pokemon
    {
        $json = $this->fetchJson('pokemon/' . $idOrName);

        return $json === null ? null : $this->responseMapper->toPokemon($json);
    }

    /**
     * @return array<mixed>|null 404 の場合は null
     *
     * @throws PokeApiException PokeAPI からデータを取得できなかった場合
     */
    private function fetchJson(string $path): ?array
    {
        try {
            $response = $this->client->request('GET', $path, [
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            throw new PokeApiException('PokeAPI に接続できませんでした。', 0, $e);
        }

        $statusCode = $response->getStatusCode();
        if ($statusCode === 404) {
            return null;
        }

        if ($statusCode !== 200) {
            throw new PokeApiException(sprintf('PokeAPI がステータス %d を返しました。', $statusCode));
        }

        try {
            $json = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new PokeApiException('PokeAPI のレスポンスを JSON として読めませんでした。', 0, $e);
        }

        if (!is_array($json)) {
            throw new PokeApiException('PokeAPI のレスポンスが想定した形ではありません。');
        }

        return $json;
    }
}
