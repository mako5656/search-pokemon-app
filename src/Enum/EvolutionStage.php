<?php

declare(strict_types=1);

namespace App\Enum;

enum EvolutionStage: string
{
    case 進化前 = 'first';
    case 中間 = 'middle';
    case 最終 = 'final';
    case 進化しない = 'none';
}
