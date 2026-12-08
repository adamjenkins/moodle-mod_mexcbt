# MEXCBT activity (mod_mexcbt)

A Moodle 5.3 activity module that connects a course to **MEXCBT** (文部科学省 CBT システム, the
Ministry of Education's computer-based testing system) the way a 学習eポータル (learning e-portal)
must under the ICT CONNECT 21 相互運用標準モデル Ver. 6.00 (March 2026), Ⅱ-1.3. Teachers choose
MEXCBT tests from "Add an activity" (LTI Deep Linking 2.0), students take them through an LTI 1.3
launch that carries their national user identifier (UUID), and MEXCBT returns the scores to the
gradebook through LTI Assignment and Grade Services (AGS) 2.0. Teachers can open MEXCBT's test review
for a student when MEXCBT allows it.

It is part of the 学習eポータル suite for Moodle:

- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal): identity and
  launch layer (UUID, roles, deployment_id); **required** by this plugin
- [moodle-tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster): OneRoster 1.2 Japan
  Profile roster import
- [moodle-mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt): this plugin
- [moodle-tool_eportal_xapi](https://github.com/adamjenkins/moodle-tool_eportal_xapi): MEXCBT study
  logs (xAPI) to a learning record store
- [moodle-report_eportal](https://github.com/adamjenkins/moodle-report_eportal): class and school
  reports
- [moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home): the
  students' "my tools" launcher
- [eportal-fixtures](https://github.com/adamjenkins/eportal-fixtures): test data and spec samples
- [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt): a mock MEXCBT for testing
- [eportal-mock-lrs](https://github.com/adamjenkins/eportal-mock-lrs): a mock learning record store
  for testing

## Status

**ALPHA (0.1.0).** Built and tested only against the suite's mock MEXCBT
([eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt)), mock LRS and generated
rosters. It has **not** been verified against the real MEXCBT, a real 校務支援システム export or a real
LRS, and it is **not** conformance-certified against the standard model. Connecting to the real MEXCBT
needs a registration issued by MEXT.

## What it does

- **Registration** (Site administration > Plugins > Activity modules > MEXCBT): issuer, client ID,
  学習eポータル識別子, login URL, redirect URIs, Deep Linking URL and MEXCBT's JWKS URL. The settings
  page lists the values to give MEXCBT (issuer, authorization, JWKS, token and AGS URLs).
- **Own platform key**: an RSA 2048 key pair is created on install and published at
  `/mod/mexcbt/certs.php`. The study-log sync (`tool_eportal_xapi`) signs its client assertions through
  `\mod_mexcbt\platform::sign_client_assertion()`, so LTI and study logs use the same key pair (V6 p.60-61).
- **Adding a test**: "Add an activity" > MEXCBT opens MEXCBT's test picker (LTI Deep Linking 2.0).
  Every selected test becomes an activity with its MEXCBT metadata (delivery ID, 学習指導要領コード,
  review URL and statuses, maximum attempts).
- **Taking a test**: an LTI 1.3 launch whose `sub` is the national user identifier (UUID), with full
  role URIs and the `S_/B_/P_` deployment_id from `ltisource_eportal`. The login request carries the same
  `lti_deployment_id` as the id_token.
- **Results**: MEXCBT returns scores through LTI AGS 2.0 (`token.php`, `ags.php`). Scores are matched to
  users by UUID, must have strictly increasing timestamps, and go to the gradebook when FullyGraded
  (latest or highest score). Teachers see a sortable results list (name, status, score, last modified).
- **Test review (テスト結果レビュー)**: teachers open MEXCBT's review for a student when MEXCBT allows it
  for the student's latest status.
- Test window (open/close dates) and a retake flag, a completion rule, course reset, backup/restore
  (resource link and line item ids are regenerated on every copy; restored values are checked as a
  Deep Linking selection is), privacy API.

## Requirements

- Moodle 5.3 (2026100500 or later), PHP 8.3 or 8.4.
- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal) (required):
  UUIDs, roles, deployment_id.
- Optional: `tool_eportal_xapi`, `report_eportal` and `block_eportal_home` use this plugin's API; this
  plugin does not need them.
- The site must be able to reach MEXCBT over HTTPS (to fetch MEXCBT's public keys), and MEXCBT must be
  able to reach the site (to post scores).

## Installation

1. Install `ltisource_eportal` first (see its README).
2. Copy this plugin to `public/mod/mexcbt` in your Moodle 5.3 code (the folder name must be `mexcbt`),
   or install the ZIP from Site administration > Plugins > Install plugins.
3. Visit Site administration > Notifications to complete the installation. The platform key pair is
   created at this point.

## Configuration

1. Set up `ltisource_eportal` (school codes per course category, so that every launch has a
   deployment_id).
2. Open Site administration > Plugins > Activity modules > MEXCBT. Under "Values to register with
   MEXCBT", copy the issuer, OIDC authorization URL, public key set URL (JWKS), access token URL,
   Deep Linking return URL and score (AGS) line item URL, and register them with MEXCBT.
3. On the same page, under "MEXCBT registration", enter what MEXCBT issued: client ID, learning
   e-portal ID, MEXCBT login URL, redirect URIs (one per line), Deep Linking URL and MEXCBT public key
   set URL (JWKS). Leave "Custom value format" on "JSON" unless MEXCBT asks otherwise.
4. Make sure the site can reach MEXCBT: in Site administration > General > Security > HTTP security,
   the MEXCBT hosts must not match "cURL blocked hosts list" (`curlsecurityblockedhosts`), and their
   port (443) must be in "cURL allowed ports list" (`curlsecurityallowedport`).
5. Make sure cron runs: the scheduled task "Delete expired MEXCBT launch state" removes expired launch
   state, access tokens and replay-cache rows every 15 minutes.
6. Optionally, set the course group mode to "Separate groups" where non-editing teachers should see
   and review only their own groups' students.

## Capabilities

| Capability | Default roles | What it allows |
|---|---|---|
| `mod/mexcbt:addinstance` | editingteacher, manager | Add MEXCBT tests to a course (Deep Linking) |
| `mod/mexcbt:attempt` | student | Take MEXCBT tests |
| `mod/mexcbt:view` | student, teacher, editingteacher, manager | View MEXCBT activities |
| `mod/mexcbt:viewresults` | teacher, editingteacher, manager | See the students' results list |
| `mod/mexcbt:review` | teacher, editingteacher, manager | Open a student's test review in MEXCBT |

In a course in separate groups mode, `viewresults` and `review` cover only the viewer's own groups
unless the viewer also holds `moodle/site:accessallgroups`.

## Known limitations

- One MEXCBT registration per site; no key rotation.
- The platform private key is stored in the site's configuration (`config_plugins`, as core `mod_lti`
  stores its key). A database dump or a staging copy of the database carries the portal's signing key,
  which MEXCBT trusts: keep dumps as safe as the live site, and never connect a staging copy to MEXCBT
  with the live registration.
- MEXCBT's custom metadata nesting in Deep Linking items is not specified publicly; both a JSON object
  and a JSON-encoded string are accepted.
- Whether MEXCBT accepts string custom values (`"true"`) is open; see the "Custom value format" setting.
- No activity-level group mode: the course's separate groups mode limits the results list and reviews.
- Review availability is computed when the page is shown from the latest status MEXCBT reported; there
  is no scheduled refresh.
- The Deep Linking state kept while a teacher chooses tests in MEXCBT (at most about an hour, before any
  activity exists) is deleted with a user's data but is not part of a privacy data export.
- MEXCBT's public key set is fetched again only when a JWT names an unknown key id, at most once a
  minute; after a key rotation at MEXCBT, the first requests can be refused for up to a minute.

## Privacy

The plugin stores, per student and activity, the latest result MEXCBT reported and a history of the
scores it sent, plus short-lived launch state. To start a test or a review it sends MEXCBT the user
identifier (UUID), roles, deployment ID, course ID and name, and the test activity's ID and name, and
for a review the student's UUID and roles; names, e-mail addresses and Moodle user IDs are never sent.
The privacy API exports and deletes the stored results; grades are in the gradebook.

## Testing

PHPUnit and Behat tests run with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) (see
`.github/workflows/ci.yml`). Behat scenarios tagged `@mod_mexcbt_mock` need
[eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt) running at the URL in the
`MEXCBT_MOCK_URL` environment variable (default `http://127.0.0.1:8301`); without it they are skipped.

## Support

Report bugs and ask questions at https://github.com/adamjenkins/moodle-mod_mexcbt/issues. Report
security problems privately as described in [SECURITY.md](SECURITY.md), not in public issues.

## Licence

GNU GPL v3 or later. Copyright 2026 Adam Jenkins <adam@wisecat.net>. Parts adapted from Moodle's
`mod_lti` and `ltiservice_gradebookservices` carry their original copyright lines in the file headers.
The three JSON samples in `tests/fixtures/` are copied from 相互運用標準モデル Ver. 6.00 (© ICT CONNECT
21) and are not covered by the GPL.

## 日本語

### 概要

学習eポータル（ICT CONNECT 21 相互運用標準モデル Ver. 6.00、2026年3月、Ⅱ-1.3）として MEXCBT（文部科学省
CBT システム）とコースを接続する Moodle 5.3 用の活動モジュールです。教師は「活動またはリソースを追加する」から
MEXCBT のテストを選び（LTI Deep Linking 2.0）、児童生徒は利用者識別子（UUID）を含む LTI 1.3 起動でテストを
受検し、MEXCBT は LTI AGS 2.0 で得点を評定表に返します。MEXCBT が許可している場合、教師は児童生徒ごとに
テスト結果レビューを開けます。

Moodle 用 学習eポータル スイートの一部です。

- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal): 利用者識別子・
  ロール・deployment_id を扱う基盤（本プラグインに**必須**）
- [moodle-tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster): OneRoster 1.2 Japan
  Profile 名簿の取り込み
- [moodle-mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt): 本プラグイン
- [moodle-tool_eportal_xapi](https://github.com/adamjenkins/moodle-tool_eportal_xapi): MEXCBT 学習ログ
  （xAPI）の LRS への連携
- [moodle-report_eportal](https://github.com/adamjenkins/moodle-report_eportal): 学級・学校のレポート
- [moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home): 児童生徒向けの
  「わたしのツール」
- [eportal-fixtures](https://github.com/adamjenkins/eportal-fixtures): テストデータと仕様サンプル
- [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt): テスト用のモック MEXCBT
- [eportal-mock-lrs](https://github.com/adamjenkins/eportal-mock-lrs): テスト用のモック LRS

### 状況

**アルファ版（0.1.0）です。** スイートのモック MEXCBT・モック LRS・生成した名簿だけで開発・テストしています。
実際の MEXCBT、実際の校務支援システムの出力、実際の LRS では**検証していません**。相互運用標準モデルへの
適合認証も**受けていません**。実際の MEXCBT への接続には、文部科学省が発行する登録情報が必要です。

### 主な機能

- **接続設定**（サイト管理 > プラグイン > 活動モジュール > MEXCBT）: Issuer、クライアントID、
  学習eポータル識別子、ログイン開始 URL、リダイレクト URI、Deep Linking URL、MEXCBT の公開鍵セット URL。
  設定画面に、MEXCBT へ届け出る値（Issuer、認可・公開鍵・トークン・成績返却の URL）が表示されます。
- **独自の鍵ペア**: インストール時に RSA 2048 の鍵ペアを作成し、`/mod/mexcbt/certs.php` で公開します。
  学習ログ連携（`tool_eportal_xapi`）も同じ鍵ペアで署名します（V6 p.60-61）。
- **テストの追加**: 「活動またはリソースを追加する」> MEXCBT で MEXCBT のテスト選択画面が開き、選んだ
  テストごとに活動が作成されます（配信 ID、学習指導要領コード、レビューの URL と条件、受検回数の上限を保存）。
- **受検**: 利用者識別子（UUID）、完全な URI のロール、`ltisource_eportal` の `S_/B_/P_` 形式の
  deployment_id を送る LTI 1.3 起動です。
- **成績**: MEXCBT から AGS 2.0 で得点を受け取り、FullyGraded の得点を評定表に記録します（最新または最高）。
  教師は並べ替えのできる結果一覧（氏名・状況・得点・最終更新）を見られます。
- **テスト結果レビュー**: 児童生徒の最新の状況で MEXCBT がレビューを許可している場合に、教師が開けます。
- 受検期間と再受検の可否、活動完了条件、コースリセット、バックアップ・リストア（コピーのたびにリソース
  リンク ID とラインアイテム ID を作り直し、リストアした値は Deep Linking と同じ検査を通します）、
  プライバシー API。

### 動作環境

- Moodle 5.3（2026100500 以降）、PHP 8.3 または 8.4。
- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal)（必須）。
- 任意: `tool_eportal_xapi`、`report_eportal`、`block_eportal_home` は本プラグインの API を使いますが、
  本プラグインはそれらを必要としません。
- サイトから MEXCBT へ HTTPS で接続でき（公開鍵の取得）、MEXCBT からサイトへ接続できる（得点の送信）
  必要があります。

### インストール

1. 先に `ltisource_eportal` をインストールします（同プラグインの README を参照）。
2. 本プラグインを Moodle 5.3 のコードの `public/mod/mexcbt` に置きます（フォルダ名は `mexcbt`）。
   または、サイト管理 > プラグイン > プラグインをインストールする から ZIP をインストールします。
3. サイト管理 > 通知 を開いてインストールを完了します。このとき鍵ペアが作成されます。

### 設定

1. `ltisource_eportal` を設定します（コースカテゴリごとの学校コードなど。すべての起動に deployment_id が
   必要です）。
2. サイト管理 > プラグイン > 活動モジュール > MEXCBT を開き、「MEXCBT に登録する値」の発行者（iss）、OIDC 認可
   URL、公開鍵セット URL（JWKS）、アクセストークン URL、ディープリンク戻り先 URL、成績返却（AGS）
   ラインアイテム URL を MEXCBT に届け出ます。
3. 同じ画面の「MEXCBT 接続設定」に、MEXCBT から発行された値（クライアントID、学習eポータル識別子、
   MEXCBT ログイン開始 URL、リダイレクト URI（1行に1つ）、ディープリンク URL、MEXCBT 公開鍵セット URL（JWKS））を
   入力します。「カスタム値の形式」は、MEXCBT から指示がない限り「JSON（標準モデルのサンプルどおり）」のままにします。
4. サイトから MEXCBT に接続できることを確認します。サイト管理 > 一般 > セキュリティ > HTTP セキュリティ
   で、MEXCBT のホストが「cURL ブロックホストリスト」（`curlsecurityblockedhosts`）に該当せず、
   そのポート（443）が「cURL 許可ポートリスト」（`curlsecurityallowedport`）に含まれている必要があります。
5. cron が動いていることを確認します。スケジュールタスク「期限切れの MEXCBT 起動状態を削除」が
   15分ごとに、期限切れの起動状態・アクセストークン・再送防止の記録を削除します。
6. 必要に応じて、コースのグループモードを「分離グループ」にすると、編集権限のない教師は自分のグループの
   児童生徒だけを閲覧・レビューできます。

### ケイパビリティ

| ケイパビリティ | 既定のロール | 内容 |
|---|---|---|
| `mod/mexcbt:addinstance` | 編集教師、マネージャ | コースに MEXCBT テストを追加する（Deep Linking） |
| `mod/mexcbt:attempt` | 学生 | MEXCBT テストを受検する |
| `mod/mexcbt:view` | 学生、教師、編集教師、マネージャ | MEXCBT 活動を表示する |
| `mod/mexcbt:viewresults` | 教師、編集教師、マネージャ | 児童生徒の結果一覧を見る |
| `mod/mexcbt:review` | 教師、編集教師、マネージャ | 児童生徒のテスト結果レビューを MEXCBT で開く |

分離グループモードのコースでは、`moodle/site:accessallgroups` を持たない利用者の `viewresults` と
`review` は自分のグループの児童生徒に限られます。

### 既知の制限

- MEXCBT の接続設定はサイトに1つだけです。鍵の更新（ローテーション）には対応していません。
- 秘密鍵はサイトの設定（`config_plugins`、コアの `mod_lti` と同じ方式）に保存されます。データベースの
  ダンプやステージング用のコピーには、MEXCBT が信頼する署名鍵が含まれます。ダンプは本番と同じように
  安全に保管し、ステージング用のコピーを本番の登録情報のまま MEXCBT に接続しないでください。
- Deep Linking のコンテンツアイテムでの MEXCBT 独自メタデータの入れ子の形は公開仕様で定まっていないため、
  JSON オブジェクトと JSON 文字列の両方を受け付けます。
- MEXCBT が文字列のカスタム値（`"true"`）を受け付けるかは未確認です。「カスタム値の形式」設定を参照してください。
- 活動ごとのグループモードはありません。コースの分離グループモードで結果一覧とレビューを制限します。
- レビューを開けるかどうかは、画面表示のたびに MEXCBT が最後に報告した状況から判定します（定期更新はありません）。
- 教師が MEXCBT でテストを選んでいる間（最長約1時間、活動の作成前）の Deep Linking の状態は、利用者データの
  削除では削除されますが、プライバシーのデータエクスポートには含まれません。
- MEXCBT の公開鍵セットは、JWT が未知の鍵 ID を示したときだけ、最大で1分に1回取得し直します。MEXCBT が
  鍵を更新した直後は、最大1分間リクエストが拒否されることがあります。

### プライバシー

児童生徒と活動ごとに、MEXCBT が報告した最新の結果と、送られた得点の履歴、短時間だけ使う起動状態を保存します。
受検やレビューの開始時には、利用者識別子（UUID）、ロール、deployment ID、コースの ID と名前、テスト活動の
ID と名前を、レビューではさらに児童生徒の UUID とロールを MEXCBT に送ります。氏名、メールアドレス、Moodle の
ユーザ ID は送りません。保存した結果はプライバシー API でエクスポート・削除できます。成績は評定表にあります。

### テスト

PHPUnit と Behat のテストは [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) で実行します
（`.github/workflows/ci.yml` を参照）。`@mod_mexcbt_mock` タグのシナリオには、環境変数 `MEXCBT_MOCK_URL`
（既定は `http://127.0.0.1:8301`）で動いている
[eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt) が必要です。動いていない場合は
スキップされます。

### サポート

不具合の報告や質問は https://github.com/adamjenkins/moodle-mod_mexcbt/issues へどうぞ。セキュリティ上の
問題は公開の Issue ではなく、[SECURITY.md](SECURITY.md) の方法で非公開に報告してください。

### ライセンス

GNU GPL v3 以降。Copyright 2026 Adam Jenkins <adam@wisecat.net>。Moodle の `mod_lti` と
`ltiservice_gradebookservices` を元にした部分は、各ファイルの先頭に元の著作権表示があります。
`tests/fixtures/` の3つの JSON サンプルは相互運用標準モデル Ver. 6.00（© ICT CONNECT 21）からの複製で、
GPL の対象ではありません。日本語の言語パックはリポジトリには含めず、AMOS を通じて提供する予定です。
