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
php bin/console tailwind:build
composer serve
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


## CSSの開発とビルド

Tailwind CSS 4をSymfonyCasts Tailwind Bundleでビルドし、AssetMapperから配信します。CDNやNode.jsは使いません。初回ビルド時に公式のTailwindバイナリをダウンロードするため、ネットワーク接続が必要です。バージョンは `config/packages/symfonycasts_tailwind.yaml` で固定します。

テンプレートやCSSを変更するときは、別ターミナルで実行します。

```sh
composer assets:watch
```

本番向けの生成は次のコマンドです。CSSの最小化後にAssetMapperで `public/assets/` へ出力します。CIでも同じビルドを確認します。

```sh
composer assets:build
```

`assets/styles/app.css` がCSSの入口です。クラスの検出対象は `templates/` に限定しています。生成物（`var/tailwind/`・`public/assets/`）はコミットしません。Symfony 8.2の開発モードではコンパイル済みメタデータを使わず、変更を動的に配信します。`composer serve` はルーター付きでPHP組み込みサーバーを起動し、未生成のアセットURLもAssetMapperへ渡します。
