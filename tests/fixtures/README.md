# Test fixtures

| File | Source |
|---|---|
| `v6-appx5_p143_mexcbt-launch_id-token-payload.json` | Copied byte-for-byte from 相互運用標準モデル Ver. 6.00 (ICT CONNECT 21, March 2026) 資料5, p.143-144 |
| `v6-appx6_p144-145_mexcbt-review_id-token-payload.json` | Same source, 資料6, p.144-145 |
| `v6-appx7_p146_mexcbt-deeplinking-request_id-token-payload.json` | Same source, 資料7, p.146 |
| `test_helper.php` | Written for these tests (tool key pair, JWKS stub, registration and identity setup) |

The [`eportal-fixtures`](https://github.com/adamjenkins/eportal-fixtures) repo keeps the same files
under `spec/v6/`, with the same file names.

The samples are © ICT CONNECT 21 and are not covered by this plugin's GPL licence.

Quirks of the published samples, kept on purpose: 資料5 sends `custom` as `[]`, 資料6 spells the
resource link claim `resource link` (with a space). The tests compare claim **keys** and ignore those
two differences explicitly.
