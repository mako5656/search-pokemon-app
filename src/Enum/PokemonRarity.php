<?php

declare(strict_types=1);

namespace App\Enum;

enum PokemonRarity: string
{
    case 通常 = 'normal';
    case 伝説 = 'legendary';
    case 幻 = 'mythical';
}
