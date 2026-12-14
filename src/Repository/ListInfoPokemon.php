<?php

declare(strict_types=1);

namespace App\Repository;

class ListInfoPokemon
{
    /** @var list<int> */
    private array $id = [];
    /** @var list<string> */
    private array $name = [];
    /** @var list<string|null> 画像がないポケモンは null */
    private array $image = [];
    /** @var list<list<string>> */
    private array $typeColor = [];

    /**
     * @return list<int>
     */
    public function getId(): array
    {
        return $this->id;
    }

    public function addId(int $id): self
    {
        $this->id[] = $id;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getName(): array
    {
        return $this->name;
    }

    public function addName(string $name): self
    {
        $this->name[] = $name;

        return $this;
    }

    /**
     * @return list<string|null>
     */
    public function getImage(): array
    {
        return $this->image;
    }

    public function addImage(?string $image): self
    {
        $this->image[] = $image;

        return $this;
    }

    /**
     * @return list<list<string>>
     */
    public function getTypeColor(): array
    {
        return $this->typeColor;
    }

    /**
     * @param list<string> $typeColor
     */
    public function addTypeColor(array $typeColor): self
    {
        $this->typeColor[] = $typeColor;

        return $this;
    }
}
