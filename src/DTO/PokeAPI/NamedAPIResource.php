<?php

declare(strict_types=1);

namespace App\DTO\PokeAPI;

// https://pokeapi.co/docs/v2#namedapiresource
final readonly class NamedAPIResource
{
    public function __construct(
        public string $name,
        public string $url,
    ) {
    }
}
