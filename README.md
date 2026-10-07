# MEXCBT activity (mod_mexcbt)

A Moodle 5.3 activity that connects a course to **MEXCBT** (文部科学省 CBT システム) the way the
学習eポータル standard requires (ICT CONNECT 21 相互運用標準モデル Ver. 6.00, Ⅱ-1.3).

> **Status: alpha, unverified against real MEXCBT.** It is built and tested against the
> `eportal-mock-mexcbt` stand-in. Connecting to the real MEXCBT needs a registration from MEXT.

## What it does

- **Registration** (Site administration > Plugins > Activity modules > MEXCBT): issuer, client ID,
  学習eポータル識別子, login URL, redirect URIs, Deep Linking URL and MEXCBT's JWKS URL. The settings
  page lists the values to give MEXCBT (auth, JWKS, token and AGS URLs).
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
  (latest or highest score).
- **Test review (テスト結果レビュー)**: teachers open MEXCBT's review for a student when MEXCBT allows it
  for the student's latest status.
- Test window (open/close dates) and a retake flag, course reset, backup/restore (resource link and line
  item ids are regenerated on every copy), privacy API.

## Requirements

- Moodle 5.3 (2026100500) and PHP 8.3.
- `ltisource_eportal` (hard dependency): UUIDs, roles, deployment_id.
- The site must be able to reach MEXCBT (`tooljwksurl`); check the cURL security settings.

## Known limitations (0.1.0)

- One MEXCBT registration per site; no key rotation.
- MEXCBT's custom metadata nesting in Deep Linking items is not specified publicly; both a JSON object
  and a JSON-encoded string are accepted.
- Whether MEXCBT accepts string custom values (`"true"`) is open; see the "Custom value format" setting.

## 日本語

学習eポータル（相互運用標準モデル Ver. 6.00）として MEXCBT と接続するための Moodle 5.3 用活動モジュールです。
**アルファ版であり、実際の MEXCBT では未検証です**（モック MEXCBT で開発・テストしています）。

- サイト管理 > プラグイン > 活動モジュール > MEXCBT で、MEXCBT から発行されたクライアントID、学習eポータル識別子、
  ログイン開始 URL などを設定します。設定画面に、MEXCBT へ届け出る URL（認可・公開鍵・トークン・成績返却）が表示されます。
- 教師は「活動またはリソースを追加する」から MEXCBT を選び、MEXCBT の画面でテストを選ぶと、テストごとに活動が作成されます。
- 児童生徒の起動では、利用者識別子（UUID）、ロール（完全な URI）、学校コードに基づく deployment_id を送ります。
- 成績は AGS で受け取り、評定表に記録します（最新の得点または最高得点）。
- 受検期間と再受検の可否を設定できます。教師は条件を満たした児童生徒のテスト結果レビューを開けます。
- 日本語の言語ファイルはリポジトリには含めず、開発資料（dev-docs）側で管理しています。

## Licence

GNU GPL v3 or later. Copyright 2026 Adam Jenkins <adam@wisecat.net>. Parts adapted from Moodle's
`mod_lti` carry their original copyright lines in the file headers.
