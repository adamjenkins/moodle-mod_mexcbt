# Changes

## 0.1.0 (unreleased, alpha)

- First alpha for Moodle 5.3: MEXCBT registration settings and platform key pair, Deep Linking test
  selection, test and review launches with `ltisource_eportal` identity claims, AGS token/line item/
  scores/results endpoints, gradebook (latest/highest), test window and retake flag, completion rule,
  backup/restore with regenerated LTI ids, course reset, privacy provider,
  `\mod_mexcbt\api` and `\mod_mexcbt\platform` public APIs.
- When the MEXCBT module is disabled on the site, its pages refuse to open (new error
  `error:moduledisabled`), the token and AGS endpoints answer 403, and Deep Linking no longer creates
  activities.
- In courses in separate groups mode, teachers without "Access all groups" see only their own groups'
  students in the results list and can open test reviews only for them; suspended enrolments are no
  longer listed or reviewable.
- The teachers' results list is a sortable table (name, status, score, last modified).
- Restore checks the values in a backup as a Deep Linking selection is checked: a launch URL or review
  URL that is not http(s) is dropped, malformed review settings turn the review off, the delivery ID is
  read from the launch URL, the grade and grade policy are normalised, and result rows with unknown
  progress values are skipped. An activity left without a launch URL cannot be started (new error
  `error:notarget`).
- MEXCBT's public key set is fetched again only when a JWT names an unknown key id, at most once a
  minute, so forged requests no longer trigger outbound requests.
- The "MEXCBT public key set URL" setting now says which cURL security settings must allow MEXCBT, and
  the privacy metadata says that Deep Linking state is not included in a data export.
- The activity icon uses the standard icon colour.
