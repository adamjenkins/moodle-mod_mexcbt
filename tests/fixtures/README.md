# Test fixtures

| File | Source |
|---|---|
| `v6-appx5_p143_mexcbt-launch_id-token-payload.json` | Copied byte-for-byte from `dev-docs/gakushu-e-portal/spec-samples/` (2026-10-07), itself copied from 相互運用標準モデル Ver. 6.00 資料5, p.143-144 |
| `v6-appx6_p144-145_mexcbt-review_id-token-payload.json` | Same source, 資料6, p.144-145 |
| `v6-appx7_p146_mexcbt-deeplinking-request_id-token-payload.json` | Same source, 資料7, p.146 |
| `test_helper.php` | Written for these tests (tool key pair, JWKS stub, registration and identity setup) |

The `eportal-fixtures` repo keeps the same files under `spec/v6/`. When it is published, record its
commit here; the file names stay the same (dev-docs/gakushu-e-portal/RELATIONS.md section 7.5).

Quirks kept on purpose (see the spec-samples README): 資料5 sends `custom` as `[]`, 資料6 spells the
resource link claim `resource link` (with a space). The tests compare claim **keys** and ignore those
two differences explicitly.
