<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\PokeAPI\PokemonSprites;
use App\Enum\PokemonImageEnum;

class GetImagePokemon
{
    /**
     * @return string|null 指定した種類の画像がないポケモンは null
     */
    public function getImageUrl(PokemonSprites $pokemonSprites, PokemonImageEnum $imageType): ?string
    {
        return match ($imageType) {
            PokemonImageEnum::デフォルト => $pokemonSprites->frontDefault,
            PokemonImageEnum::ドリームワールド => $pokemonSprites->dreamWorld,
            PokemonImageEnum::ホーム => $pokemonSprites->home,
            PokemonImageEnum::アートワーク => $pokemonSprites->officialArtwork,
        };
    }
}
