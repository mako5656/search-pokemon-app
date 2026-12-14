# AGENTS.md

## 技術構成

- PHP 8.5 / Symfony 8.2 / Twig。画面のスタイルは TailwindCSS 4（SymfonyCasts Tailwind Bundle + AssetMapperでビルド）。DB は使わない。アプリはリポジトリ直下に置く。
- ポケモンのデータは [PokeAPI](https://pokeapi.co/) から取得する。公式の GraphQL（`https://graphql.pokeapi.co/v1beta2`）を Guzzle で直接呼び、全ポケモンを1回で取得して`src/DTO/PokeAPI/`の DTO に詰め、条件はアプリ側で当てはめる。接続先とタイムアウトは`config/services.yaml`の`pokeapi.client`、キャッシュの期間は`config/packages/cache.yaml`の`pokeapi.cache`で設定する。利用者の入力を GraphQL のクエリ文字列に連結しない。
- テストは PHPUnit と Prophecy、整形は PHP CS Fixer（`.php-cs-fixer.dist.php`、PSR-2）を使う。
- 依存管理は Composer に統一する。別の言語で書く補助ツールは、置き場所と依存を分ける。
- CSSは`php bin/console tailwind:build`で生成し、開発中は別ターミナルで`composer assets:watch`を実行する。本番用は`composer assets:build`（CSS生成→AssetMapperコンパイル）。
- アプリは`composer serve`で起動し、`/search_pokemon` を開く。
- 本番環境はリリース直前に決める。

## 開発ルール

- `.editorconfig`に従い、UTF-8・LF・スペース4個・末尾改行を使用する。Markdownの改行用末尾スペースは保持する。
- 関数・メソッドの間とガード節の後は1行空ける。セミコロンで複数の処理を1行に詰めない。

- PHP ファイルは`declare(strict_types=1);`で始める。ルートはコントローラーの属性で定義する。
- 処理は Controller → UseCase（`src/UseCase/`）→ Service（`src/Service/`）の順に呼ぶ。Controller はリクエストの受け取り・フォーム・フラッシュメッセージ・描画だけを担当し、検索などの処理の流れは UseCase に書く。外部 API の呼び出しや個別の変換は Service に置く。
- `.env.local`・`.env.*.local`、認証情報、実データ、依存ライブラリ（`vendor/`）、キャッシュとログ（`var/`）はコミットしない。`.env`と`.env.test`は Symfony の慣習どおりコミットするので、秘密の値は`.env.local`に書く。
- テストから PokeAPI を呼び出さない。PokeAPI を使うクラスは Prophecy でモックする。画面のテスト（WebTestCase）では`PokeApiClient`をコンテナーで差し替える。テスト環境の`pokeapi.client`は通信しない設定（`config/services.yaml`の`when@test`）なので、差し替え忘れはテストの失敗になる。動作確認で PokeAPI を何度も呼ぶときは、回数を絞る（取得結果は1日キャッシュされる。取り直すときは`php bin/console cache:pool:clear pokeapi.cache`）。
- 仕様・構成を決めたら`docs/`の該当資料を更新し、判断の理由は ADR に記録する（[資料の置き方](docs/README.md#資料の置き方)）。
- 仕様・設計・参考資料は構成整理だけで削除しない。実行手順が変わった場合は資料と索引のリンクを更新する。
- 画面を変更したら、PC・スマホの表示をブラウザーで確認する。

## 検証

- 変更後は`composer cs`（整形の確認）・`composer phpstan`（静的解析）・`composer test`（PHPUnit）を実行する。設定やテンプレートを変えたら`php bin/console lint:container`・`php bin/console lint:twig templates`も実行する。
- 安全な自動整形は`composer cs-fix`。Lint のルールを一括で外して指摘を回避しない。
- PHPStan はレベル10（`phpstan.dist.neon`）。エラーはベースライン・`@phpstan-ignore`・型の広げ過ぎで消さず、原因を直す。API の JSON など型の分からない値は、受け取ったところで型を確かめてから DTO に詰める。
- CI（GitHub Actions、`.github/workflows/ci.yml`）は push とプルリクエストで PHPUnit と PHPStan を実行する。プルリクエストを作る前に、ローカルでも同じ検証を通す。
- 依存ライブラリの更新は Dependabot が毎週月曜にプルリクエストを作る。

## Issue

- 作業と未決定の論点は GitHub の Issue で管理する。ラベルは種類（実装・仕様・不具合・調査）・状態（要判断・作業中・着手可・レビュー待ち）・担当（Claude・Codex・ユーザー）・優先度（P1：公開に必須、P2：公開後すぐ、P3：余裕があるとき）を付ける。
- 本文は背景・決定（日付）・作業のチェックリスト・状態で書く。決定した内容は日付付きで Issue に残し、判断の理由は ADR に記録して Issue からリンクする。
- 着手したら`状態:作業中`、プルリクエストを作ったら`状態:レビュー待ち`にする。
- `担当:Codex`の Issue は、仕様・完成の条件・触る場所を本文に書き、Codex が質問せずに作業できる状態にしてから渡す。Codex の変更は Claude が確認する。

## ブランチとプルリクエスト

- `main`へ直接プッシュしない。作業は`main`から切ったブランチで行い、プルリクエストでマージする。
- コミットメッセージ・ブランチ名・プルリクエストのタイトルは[コミットメッセージ・ブランチ名の書き方](docs/開発ルール/コミットメッセージの書き方.md)に従う。
- 本文には変更の目的・内容・確認したこと・関連する Issue（`Closes #番号`）を書く。
