## 環境

- PHP：`v8.5.12`
- Symfony：`v8.2.1`

## 使用技術

- Twig（[symfony/twig-bundle](https://github.com/symfony/twig-bundle)）
- Guzzle（[guzzlehttp/guzzle](https://github.com/guzzle/guzzle)）
- PHP CS Fixer（[friendsofphp/php-cs-fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer)）
- PHPUnit（[phpunit/phpunit](https://github.com/sebastianbergmann/phpunit)）
- Prophecy（[phpspec/prophecy-phpunit](https://github.com/phpspec/prophecy-phpunit)）
- Symfony Profiler（[symfony/profiler-pack](https://github.com/symfony/profiler-pack))
- TailwindCSS

## 参考

- [PokeApi](https://pokeapi.co/)
- [TailwindCSS](https://tailwindcss.com/)

## 起動と検証

PHP 8.5 と Composer を用意して実行します。

```sh
composer install
php -S 127.0.0.1:8000 -t public
```

ブラウザーで http://127.0.0.1:8000/search_pokemon を開きます。本番の構成はリリース直前に決めます。

```sh
composer cs
composer phpstan
composer test
php bin/console lint:container
php bin/console lint:twig templates
```

テストでは外部APIに接続しません。[仕様・設計・ADR](docs/README.md)も参照してください。
