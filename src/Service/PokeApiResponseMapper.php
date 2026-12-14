<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\NamedAPIResource;
use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Exception\PokeApiException;

/** PokeAPI のレスポンスを検証し、アプリで使用する DTO に変換する。 */
class PokeApiResponseMapper
{
    /**
     * @param array<mixed> $json
     *
     * @return list<int>
     */
    public function toPokemonIds(array $json): array
    {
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

    /**
     * レスポンスの JSON の形を確かめながら Pokemon に変換する。
     * id・名前・タイプが想定どおりでなければ PokeApiException を投げる。画像は、ないものを null にする。
     *
     * @param array<mixed> $json
     */
    public function toPokemon(array $json): Pokemon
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
