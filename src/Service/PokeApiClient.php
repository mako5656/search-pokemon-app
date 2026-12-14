<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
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

        $ids = [];
        foreach ($this->requireArray($json['pokemon'] ?? null, 'pokemon') as $entry) {
            $entry = $this->requireArray($entry, 'pokemon の要素');
            $pokemon = $this->requireArray($entry['pokemon'] ?? null, 'pokemon.pokemon');
            $url = $this->requireString($pokemon['url'] ?? null, 'pokemon.pokemon.url');
            if (preg_match('#/pokemon/(\d+)/?\z#', $url, $matches) !== 1) {
                throw $this->unexpectedResponse('pokemon.pokemon.url');
            }

            $ids[] = (int) $matches[1];
        }

        return $ids;
    }

    private function fetchPokemon(string $idOrName): ?Pokemon
    {
        $json = $this->fetchJson('pokemon/' . $idOrName);

        return $json === null ? null : $this->toPokemon($json);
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

        return $this->requireArray($json, 'レスポンス');
    }

    /**
     * レスポンスの JSON の形を確かめながら Pokemon に変換する。
     * id・名前・タイプが想定どおりでなければ PokeApiException を投げる。画像は、ないものを null にする。
     */
    /**
     * @param array<mixed> $json
     */
    private function toPokemon(array $json): Pokemon
    {
        $types = [];
        foreach ($this->requireArray($json['types'] ?? null, 'types') as $type) {
            $type = $this->requireArray($type, 'types の要素');
            $namedType = $this->requireArray($type['type'] ?? null, 'types.type');
            $types[] = new PokemonType(
                $this->requireInt($type['slot'] ?? null, 'types.slot'),
                new NamedAPIResource(
                    $this->requireString($namedType['name'] ?? null, 'types.type.name'),
                    $this->requireString($namedType['url'] ?? null, 'types.type.url'),
                ),
            );
        }

        return new Pokemon(
            $this->requireInt($json['id'] ?? null, 'id'),
            $this->requireString($json['name'] ?? null, 'name'),
            $types,
            new PokemonSprites(
                $this->findString($json, 'sprites', 'front_default'),
                $this->findString($json, 'sprites', 'other', 'dream_world', 'front_default'),
                $this->findString($json, 'sprites', 'other', 'home', 'front_default'),
                $this->findString($json, 'sprites', 'other', 'official-artwork', 'front_default'),
            ),
        );
    }

    /**
     * @return array<mixed>
     */
    private function requireArray(mixed $value, string $label): array
    {
        if (!is_array($value)) {
            throw $this->unexpectedResponse($label);
        }

        return $value;
    }

    private function requireInt(mixed $value, string $label): int
    {
        if (!is_int($value)) {
            throw $this->unexpectedResponse($label);
        }

        return $value;
    }

    private function requireString(mixed $value, string $label): string
    {
        if (!is_string($value)) {
            throw $this->unexpectedResponse($label);
        }

        return $value;
    }

    /**
     * 入れ子の配列をキーの順にたどり、文字列があれば返す。途中のキーがない、または文字列でなければ null を返す。
     *
     * @param array<mixed> $data
     */
    private function findString(array $data, string ...$keys): ?string
    {
        $value = $data;
        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[$key];
        }

        return is_string($value) ? $value : null;
    }

    private function unexpectedResponse(string $label): PokeApiException
    {
        return new PokeApiException(sprintf('PokeAPI のレスポンスの %s が想定した形ではありません。', $label));
    }
}
