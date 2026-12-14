<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\Exception\PokeApiException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * PokeAPI（https://pokeapi.co/docs/v2）からポケモンを取得する。
 * 接続先とタイムアウトは config/services.yaml の pokeapi.client で設定する。
 */
class PokeAPI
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

    private function fetchPokemon(string $idOrName): ?Pokemon
    {
        try {
            $response = $this->client->request('GET', 'pokemon/' . $idOrName, [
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
            $responseJson = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new PokeApiException('PokeAPI のレスポンスを JSON として読めませんでした。', 0, $e);
        }

        return $this->toPokemon($responseJson);
    }

    private function toPokemon(array $responseJson): Pokemon
    {
        return (new Pokemon())
            ->setId($responseJson['id'])
            ->setName($responseJson['name'])
            ->setBaseExperience($responseJson['base_experience'])
            ->setHeight($responseJson['height'])
            ->setIsDefault($responseJson['is_default'])
            ->setOrder($responseJson['order'])
            ->setWeight($responseJson['weight'])
            ->setAbilities($responseJson['abilities'])
            ->setForms($responseJson['forms'])
            ->setGameIndices($responseJson['game_indices'])
            ->setHeldItems($responseJson['held_items'])
            ->setLocationAreaEncounters($responseJson['location_area_encounters'])
            ->setMoves($responseJson['moves'])
            ->setPostTypes($responseJson['past_types'])
            ->setSprites($responseJson['sprites'])
            ->setSpecies($responseJson['species'])
            ->setStats($responseJson['stats'])
            ->setTypes($responseJson['types']);
    }
}
