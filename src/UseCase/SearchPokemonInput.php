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
     * SearchPokemonType のフォームの値から作る。
     *
     * @throws \InvalidArgumentException フォームの値が SearchPokemonType の形でない場合
     */
    public static function fromFormData(mixed $data): self
    {
        if (!is_array($data)) {
            throw new \InvalidArgumentException('フォームの値が配列ではありません。');
        }

        $name = $data['name'] ?? null;
        $type = $data['type'] ?? null;
        $image = $data['image'] ?? null;
        if (!is_string($name) && $name !== null) {
            throw new \InvalidArgumentException('name は文字列か null です。');
        }

        if (!$type instanceof PokemonTypeEnum && $type !== null) {
            throw new \InvalidArgumentException('type は PokemonTypeEnum か null です。');
        }

        if (!$image instanceof PokemonImageEnum) {
            throw new \InvalidArgumentException('image は PokemonImageEnum です。');
        }

        return new self($name, $type, $image);
    }
}
