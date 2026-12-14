<?php

declare(strict_types=1);

// PHP組み込みサーバーでも、未生成のアセットをAssetMapperへ渡す。
$publicDirectory = dirname(__DIR__) . '/public';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = is_string($requestPath) ? realpath($publicDirectory . rawurldecode($requestPath)) : false;
if ($file !== false && str_starts_with($file, $publicDirectory . '/') && is_file($file)) {
    return false;
}

$_SERVER['SCRIPT_FILENAME'] = $publicDirectory . '/index.php';

require $publicDirectory . '/index.php';
