<?php

declare(strict_types=1);

namespace App\UseCase;

use App\Enum\PokemonImageEnum;
use App\Enum\PokemonTypeEnum;

final readonly class SearchPokemonInput
{
    public function __construct(
        public ?string $name,
        public ?PokemonTypeEnum $type,
        public PokemonImageEnum $image,
    ) {
    }

    /**
     * @param array{name: ?string, type: ?PokemonTypeEnum, image: PokemonImageEnum} $data
     */
    public static function fromFormData(array $data): self
    {
        return new self($data['name'], $data['type'], $data['image']);
    }
}
