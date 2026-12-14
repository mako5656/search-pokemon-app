# 実装構成

検索処理は Controller → UseCase → Service の順に呼び出します。DB・アプリ独自のデータ保存はありません。

| クラス | 責務 |
| --- | --- |
| `SearchPokemonController` | GETフォーム（URLのクエリ文字列）の受付、検証済み入力の変換、フラッシュメッセージ、描画 |
| `SearchPokemonInput` | 検索条件の型付き入力。フォーム配列の境界で型を確認 |
| `SearchPokemonUseCase` | 名前検索と一覧検索の選択、候補の並べ替え・件数制限、タイプ条件の確認 |
| `PokeApiClient` | Guzzle による通信、HTTPステータス・JSONデコードの処理 |
| `PokeApiResponseMapper` | レスポンスの項目の型確認、API用DTOへの変換、タイプ一覧のURLから番号を抽出 |
| `PokemonCardFactory` | API用DTOを画像・日本語タイプ名・色を持つ表示用DTOへ変換 |
| `PokemonTypeMatcher` | タイプの一致判定 |
| `PokemonImageSelector` | 選択した種類の画像URLを取得 |
| `PokemonTypeLabeler` | タイプの表示名と色の解決 |

通信失敗・HTTPエラー（404以外）・不正なレスポンスは `PokeApiException` にまとめ、Controllerで利用者向けのメッセージにします。404は未検出として扱います。画像項目の欠落や型違いは画像なしとして扱います。

サービスはSymfonyの自動配線で接続し、Guzzleの接続先とタイムアウトだけを `config/services.yaml` の `pokeapi.client` で指定します。

テストは実際のPokeAPIに接続しません。HTTP境界はGuzzleのMockHandler、UseCaseが呼ぶPokeApiClientはProphecyで置き換えます。フォームの変換は実際のFormFactoryで確認します。検索URLの再現・初期表示・不正なクエリは、WebTestCaseで `PokeApiClient` をコンテナーで差し替えて確認します。

採用理由: [ADR 0001](../ADR/0001-レスポンス変換と表示変換の分離.md)、検索条件をURLに載せる理由: [ADR 0004](../ADR/0004-検索条件をURLのクエリ文字列で保持する.md)

[資料索引へ戻る](../README.md)

## CSSの配信

Tailwind Bundleで `assets/styles/app.css` をビルドし、AssetMapperで配信します。[開発・ビルド手順](../../README.md#cssの開発とビルド)、[採用理由](../ADR/0003-Tailwind-Bundleの採用.md)を参照してください。
