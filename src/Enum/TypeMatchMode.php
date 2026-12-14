<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeMatchMode: string
{
    case 両方 = 'all';
    case どちらか = 'any';
}
