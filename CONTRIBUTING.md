# Contributing

Issues and pull requests are welcome at https://github.com/adamjenkins/moodle-mod_mexcbt.

- **Bugs and ideas**: open an issue. Say which Moodle and PHP versions you use and what you expected
  to happen. Please do not report security problems in public issues; see [SECURITY.md](SECURITY.md).
- **Pull requests**: keep each one to a single change, follow the
  [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle), and add or update
  PHPUnit or Behat tests for what you change. A bug fix should come with a test that fails without it.
- **Tests**: run PHPUnit and Behat with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/),
  as `.github/workflows/ci.yml` does. Scenarios tagged `@mod_mexcbt_mock` need
  [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt) running (see the README).
- **Language strings**: the repository holds English strings only (`lang/en`). Japanese and other
  translations are maintained outside the repository and are contributed through
  [AMOS](https://lang.moodle.org/).

By contributing you agree that your contribution is licensed under the GNU GPL v3 or later.

## 日本語

Issue とプルリクエストを歓迎します（https://github.com/adamjenkins/moodle-mod_mexcbt）。

- **不具合や提案**: Issue を作成してください。使用している Moodle と PHP のバージョン、期待した動作を
  書いてください。セキュリティ上の問題は公開の Issue に書かず、[SECURITY.md](SECURITY.md) に従ってください。
- **プルリクエスト**: 1つのプルリクエストには1つの変更をまとめ、
  [Moodle のコーディングスタイル](https://moodledev.io/general/development/policies/codingstyle)に従い、
  変更に対応する PHPUnit または Behat のテストを追加・更新してください。不具合の修正には、修正前に失敗する
  テストを付けてください。
- **テスト**: `.github/workflows/ci.yml` と同じように
  [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) で PHPUnit と Behat を実行します。
  `@mod_mexcbt_mock` タグのシナリオには
  [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt) が必要です（README を参照）。
- **言語文字列**: リポジトリには英語の文字列（`lang/en`）だけを置きます。日本語などの翻訳はリポジトリの外で
  管理し、[AMOS](https://lang.moodle.org/) を通じて提供します。

貢献いただいた内容は GNU GPL v3 以降のライセンスで提供されることに同意したものとします。
