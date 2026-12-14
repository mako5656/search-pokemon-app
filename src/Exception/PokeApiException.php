<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * PokeAPI からデータを取得できなかったときの例外。ポケモンが存在しない場合（404）には使わない。
 */
class PokeApiException extends \RuntimeException
{
}
