# 実装構成

検索処理は Controller → UseCase → Service の順に呼び出します。DB・アプリ独自のデータ保存はありません。

| クラス | 責務 |
| --- | --- |
| `SearchPokemonController` | GETフォーム（URLのクエリ文字列）の受付、検証済み入力の変換、フラッシュメッセージ、描画 |
| `SearchPokemonType` | 検索条件のフォーム。選択肢・数値の形式・負の数・逆転した範囲・ページ番号を検証 |
| `SearchPokemonInput` | 検索条件の型付き入力（`PokemonFilters`・表示画像・ページ）。フォーム配列の境界で型を確認 |
| `SearchPokemonUseCase` | 全ポケモンへの条件の適用、図鑑番号順のページ分け |
| `PokeApiClient` | GraphQLのクエリ送信（Guzzle）、HTTPステータス・JSONデコードの処理、正常な結果のキャッシュ |
| `PokeApiResponseMapper` | GraphQLのerrorsの検出、項目の型確認、API用DTOへの変換、進化の段階の判定 |
| `PokemonFilterMatcher` | ポケモンが絞り込み条件のすべてに一致するかの判定 |
| `PokemonCardFactory` | API用DTOを画像・日本語タイプ名・色を持つ表示用DTOへ変換 |
| `PokemonImageSelector` | 選択した種類の画像URLを取得 |
| `PokemonTypeLabeler` | タイプの表示名と色の解決 |

## データの取得

PokeAPIのGraphQL（`https://graphql.pokeapi.co/v1beta2`）に、フォルム違いを除く全ポケモン（約1,000匹）の検索・表示に使う項目を1回のクエリで問い合わせます。画像は `sprites` のJSONから使う4種類のURLだけをパスで取り出します。利用者の入力はクエリに入れず、条件はすべてアプリ側で当てはめます。

取得結果は `pokeapi.cache`（`config/packages/cache.yaml`、1日）にキャッシュし、2回目以降の検索ではPokeAPIを呼びません。通信失敗・200以外・JSONでない・GraphQLの `errors` がある・項目の形が違う場合は `PokeApiException` を投げ、キャッシュしません。`errors` があれば `data` が一部あっても失敗として扱います。画像項目の欠落や型違いは画像なしとして扱います。

進化の段階は、種の `evolves_from_species_id`（進化前がいるか）と、ほかの種からその種への参照（進化先がいるか）から判定します。

サービスはSymfonyの自動配線で接続し、Guzzleの接続先とタイムアウトは `config/services.yaml` の `pokeapi.client` で指定します。

## テスト

テストは実際のPokeAPIに接続しません。HTTP境界はGuzzleのMockHandler、UseCaseが呼ぶPokeApiClientはProphecyで置き換えます。テスト用のポケモンは `tests/Support/PokemonFixture` で作ります。フォームの変換と検証は実際のFormFactoryで確認します。検索URLの再現・ページ移動・初期表示・不正なクエリは、WebTestCaseで `PokeApiClient` をコンテナーで差し替えて確認します。

採用理由: [ADR 0001](../ADR/0001-レスポンス変換と表示変換の分離.md)、検索条件をURLに載せる理由: [ADR 0004](../ADR/0004-検索条件をURLのクエリ文字列で保持する.md)、GraphQLで全件を取得する理由: [ADR 0005](../ADR/0005-GraphQLで全ポケモンを取得してアプリ側で絞り込む.md)

[資料索引へ戻る](../README.md)

## CSSの配信

Tailwind Bundleで `assets/styles/app.css` をビルドし、AssetMapperで配信します。[開発・ビルド手順](../../README.md#cssの開発とビルド)、[採用理由](../ADR/0003-Tailwind-Bundleの採用.md)を参照してください。
