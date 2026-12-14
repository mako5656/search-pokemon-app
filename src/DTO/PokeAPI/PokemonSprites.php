<?php

declare(strict_types=1);

namespace App\DTO\PokeAPI;

/**
 * ポケモンの画像の URL。PokeAPI の sprites のうち、このアプリで使うものだけを持つ。
 * 画像がないポケモンもあるので、どれも null になりうる。
 *
 * @see https://pokeapi.co/docs/v2#pokemonsprites
 */
final readonly class PokemonSprites
{
    public function __construct(
        public ?string $frontDefault,
        public ?string $dreamWorld,
        public ?string $home,
        public ?string $officialArtwork,
    ) {
    }
}
