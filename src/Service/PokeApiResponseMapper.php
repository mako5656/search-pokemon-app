<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\Pokemon;
use App\DTO\PokeAPI\PokemonSprites;
use App\DTO\PokeAPI\PokemonType;
use App\Enum\EvolutionStage;
use App\Exception\PokeApiException;

/**
 * PokeAPI の GraphQL のレスポンスを、型を確かめながらアプリで使う DTO に変換する。
 */
class PokeApiResponseMapper
{
    /**
     * GraphQL の errors があれば、data が一部あっても失敗として扱う。
     * 画像は、ないものを null にする。それ以外の項目が想定どおりでなければ PokeApiException を投げる。
     *
     * @return list<Pokemon>
     *
     * @throws PokeApiException
     */
    public function toPokemonList(mixed $json): array
    {
        $json = $this->requireArray($json, 'レスポンス');
        if (array_key_exists('errors', $json)) {
            throw new PokeApiException('PokeAPI がエラーを返しました：' . $this->firstErrorMessage($json['errors']));
        }

        $data = $this->requireArray($json['data'] ?? null, 'data');
        $rows = [];
        foreach ($this->requireArray($data['pokemon'] ?? null, 'pokemon') as $row) {
            $rows[] = $this->requireArray($row, 'pokemon の要素');
        }

        // 進化の段階は「進化前がいるか」と「このポケモンから進化する種がいるか」で決まる
        $speciesWithNext = [];
        foreach ($rows as $row) {
            $from = $this->species($row)['evolves_from_species_id'] ?? null;
            if ($from !== null) {
                $speciesWithNext[$this->requireInt($from, 'pokemonspecy.evolves_from_species_id')] = true;
            }
        }

        return array_map(fn (array $row) => $this->toPokemon($row, $speciesWithNext), $rows);
    }

    /**
     * @param array<mixed>     $row
     * @param array<int, true> $speciesWithNext
     */
    private function toPokemon(array $row, array $speciesWithNext): Pokemon
    {
        $species = $this->species($row);
        $speciesId = $this->requireInt($species['id'] ?? null, 'pokemonspecy.id');
        $hasPrevious = ($species['evolves_from_species_id'] ?? null) !== null;
        $hasNext = isset($speciesWithNext[$speciesId]);

        return new Pokemon(
            $this->requireInt($row['id'] ?? null, 'id'),
            $this->requireString($row['name'] ?? null, 'name'),
            $this->types($row),
            $this->sprites($row),
            $this->requireInt($row['height'] ?? null, 'height'),
            $this->requireInt($row['weight'] ?? null, 'weight'),
            $this->stats($row),
            $this->requireInt($species['generation_id'] ?? null, 'pokemonspecy.generation_id'),
            $this->requireBool($species['is_legendary'] ?? null, 'pokemonspecy.is_legendary'),
            $this->requireBool($species['is_mythical'] ?? null, 'pokemonspecy.is_mythical'),
            match (true) {
                !$hasPrevious && !$hasNext => EvolutionStage::進化しない,
                !$hasPrevious => EvolutionStage::進化前,
                $hasNext => EvolutionStage::中間,
                default => EvolutionStage::最終,
            },
        );
    }

    /**
     * @param array<mixed> $row
     *
     * @return array<mixed>
     */
    private function species(array $row): array
    {
        return $this->requireArray($row['pokemonspecy'] ?? null, 'pokemonspecy');
    }

    /**
     * @param array<mixed> $row
     *
     * @return list<PokemonType>
     */
    private function types(array $row): array
    {
        $types = [];
        foreach ($this->requireArray($row['pokemontypes'] ?? null, 'pokemontypes') as $type) {
            $type = $this->requireArray($type, 'pokemontypes の要素');
            $types[] = new PokemonType(
                $this->requireInt($type['slot'] ?? null, 'pokemontypes.slot'),
                $this->requireString($this->requireArray($type['type'] ?? null, 'pokemontypes.type')['name'] ?? null, 'pokemontypes.type.name'),
            );
        }

        return $types;
    }

    /**
     * @param array<mixed> $row
     *
     * @return array<string, int>
     */
    private function stats(array $row): array
    {
        $stats = [];
        foreach ($this->requireArray($row['pokemonstats'] ?? null, 'pokemonstats') as $stat) {
            $stat = $this->requireArray($stat, 'pokemonstats の要素');
            $name = $this->requireString($this->requireArray($stat['stat'] ?? null, 'pokemonstats.stat')['name'] ?? null, 'pokemonstats.stat.name');
            $stats[$name] = $this->requireInt($stat['base_stat'] ?? null, 'pokemonstats.base_stat');
        }

        return $stats;
    }

    /**
     * @param array<mixed> $row
     */
    private function sprites(array $row): PokemonSprites
    {
        $sprites = $this->requireArray($row['pokemonsprites'] ?? null, 'pokemonsprites');
        $first = $sprites[0] ?? [];
        $first = is_array($first) ? $first : [];

        return new PokemonSprites(
            $this->optionalString($first['front_default'] ?? null),
            $this->optionalString($first['dream_world'] ?? null),
            $this->optionalString($first['home'] ?? null),
            $this->optionalString($first['official_artwork'] ?? null),
        );
    }

    private function firstErrorMessage(mixed $errors): string
    {
        $first = is_array($errors) ? ($errors[0] ?? null) : null;
        $message = is_array($first) ? ($first['message'] ?? null) : null;

        return is_string($message) ? $message : '内容不明';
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

    private function requireBool(mixed $value, string $label): bool
    {
        if (!is_bool($value)) {
            throw $this->unexpectedResponse($label);
        }

        return $value;
    }

    private function optionalString(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private function unexpectedResponse(string $label): PokeApiException
    {
        return new PokeApiException(sprintf('PokeAPI のレスポンスの %s が想定した形ではありません。', $label));
    }
}
