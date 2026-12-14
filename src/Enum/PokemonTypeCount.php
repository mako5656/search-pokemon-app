<?php

declare(strict_types=1);

namespace App\Enum;

enum PokemonTypeCount: int
{
    case 単タイプ = 1;
    case 複合タイプ = 2;
}
