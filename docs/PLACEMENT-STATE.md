# PLACEMENT-STATE: build log of `clidante-placement`

State file of the loop in `docs/LOOP-PLACEMENT.md`. Versioned: no real data, no questions, no keys.

## Riepilogo (fine del loop, 21/12/2026)

- Versioni sul ramo `placement/dev` (solo locale, nessun push): 0.1.0 `f04b404`, 0.2.0 `138da87`, 0.3.0 `290779b`, 0.4.0 `30aaf5b`, 0.5.0 `14f01f6`, 0.6.0 `851a5eb`, 1.0.0 `3faf6d2`. Pacchetto: `dist/clidante-placement-1.0.0.zip` (non versionato, senza domande vere).
- Ogni versione: `php -l`, prove su Playground e sulla copia del sito con dati finti, revisione indipendente, correzioni riprovate. Dettagli nel «Test log».
- Bloccato (B1): le regole del nuovo plugin in `CLAUDE.md` non sono state scritte (modifica rifiutata dal controllo automatico). Il testo da aggiungere è sotto «Blocked».
- Da confermare con la scuola: i punti di «Defaults to confirm» (informativa, soglie dei livelli, correzione delle lunghe, cosa vede il candidato, conservazione 12 mesi, nessuna email). Anche D24 (0 mesi = mai cancellare) e D29 (punti con la virgola nei browser in inglese).
- Da decidere prima del push: il commit `138da87` contiene ancora le tre consegne generiche del generatore, spostate in `_privato/` dalla 1.0.0 (D28).
- Cosa resta al proprietario: rivedere il ramo; fare push e PR; fare un backup del sito vero; installare lo zip seguendo `docs/installazione-test-di-livello.md`; importare `_privato/clida-85.json`; dare il ruolo ai correttori.
- La copia del sito è stata ripristinata dal backup e il plugin è inattivo. Dopo l'import il primo caricamento di ogni pagina è molto lento (80-90 s), poi torna normale.

## Checklist

### 0. Setup
- [x] 0.1 Branch `placement/dev` from a clean `main`. Create `docs/PLACEMENT-STATE.md`.
- [x] 0.2 `wp-test` mount in `.claude/launch.json`, `dev/blueprint-placement.json`.
- [x] 0.3 Site copy: DB backup, symlink, `/t/` check.

### Versions
- [x] 0.1.0 skeleton
- [x] 0.2.0 builder and import
- [x] 0.3.0 candidate page and grading
- [x] 0.4.0 candidates and manual grading
- [x] 0.5.0 statistics and export
- [x] 0.6.0 privacy and docs
- [x] 1.0.0 final pass (whole path, cross-checks, `php -l`, zip, site copy restored)
- [x] 8. Close (summary at the top, commit)

## Decisions

- D1 `dev/blueprint-placement.json` is a superset of `dev/blueprint.json` (CF7 with Turnstile test keys, questionnaire, `insegnante`) plus `clidante-placement`, the `correttore` user and the example test; `wp-test` in `.claude/launch.json` (git-ignored, local only) now mounts both plugins and uses it.
- D2 Site copy: the plugin is linked with a symlink like `clidante-surveys`. Never use Plugins → Delete on the copy or in Playground (it would delete the source folder through the symlink or the mount): uninstall is tested with `wp plugin uninstall --skip-delete`.
- D3 `debug.log` of the site copy is never empty because of other plugins (Gestpay deprecations, Elementor warnings). The check is: no line mentions `clpt` or `clidante-placement` after the tests.
- D4 Bands for the profile follow the plan's cumulative points: 1-15 A1, 16-32 A2, 33-49 B1, 50-63 B2, 64-80 C1, 81-85 C2 (long answers). Parts of the candidate page: 1-15, 16-32, 33-49, 50-63, 64-77, 78-85. A question has both `part` and `band`.
- D5 Estimated-level thresholds are a percentage of the test's maximum score (identical to points for the 100-point test), so the 5-question example test also gets a level.
- D6 A test with candidates cannot be trashed or deleted (its key is needed by their answers): delete the candidates first.
- D7 The schema/roles upgrade on `admin_init` runs only for users who can activate plugins, never on AJAX.
- D8 «Altro» is dropped from questions 40, 41, 43 (as the plan says): they keep their 3 real options.
- D10 JSON format: `{format: "clidante-placement", version: 1, title, settings, questions[]}`; a question has `key, type, text, options, correct (index), accepted[], points, part, band, no_accent`. Points are stored in half points (integer when whole). Import creates a draft; in the edit screen a JSON file replaces the questions in the editor only (saved with «Aggiorna»).
- D11 The generator `dev/clida-json.php` (no questions inside) turns `_privato/test-clida-domande-soluzioni.md` into `_privato/clida-85.json`, expanding the abbreviations «Completa…», «Riscrivi…», «Scegli l'alternativa…» to the full instructions. The variants in «(accettate anche: …)» become accepted answers.
- D12 Extra admin users on the site copy for the tests: `clpt-correttore-test` (grader) and `clpt-ridotto-test` (grader with `edit_clpt_tests` denied), passwords in `_local-import/CREDENZIALI-TEST.txt`.
- D13 Candidate page: «Ho finito: invia il test» asks for a second click (inline message) instead of a native confirm dialog, which some mobile browsers block. «Studi precedenti» is required (the plan lists it with name and email).
- D14 Rate limit: 30 submissions per hour per HMAC(IP|UA) in a one-hour transient (filter `clpt_rate_limit`); the IP itself is never stored. Turnstile keys: the plugin's own (Impostazioni) or, if empty, those of Contact Form 7; the token must have action `clpt-submit`.
- D15 `show_result` = score/level is applied only when Turnstile is active: without it, a script could probe the key one answer at a time (review 0.3.0).
- D16 The page carries a salted stamp of the questions (`clpt_form_version`). If it differs at submit time (test edited while a candidate was taking it) the attempt is saved with an automatic internal note for the grader. Totals count only questions the test still has.
- D17 A published test with no questions shows «Test non disponibile» and REST refuses submissions.
- D18 An attempt becomes «corretto» when no answer is pending after a save by a grader; «graded by/at» are written only then. An attempt with no long answers stays «da correggere» until a grader saves it (the assigned level is a person's decision).
- D19 WooCommerce admin access is allowed to anyone with any clpt capability (not only `edit_clpt_tests`), so a grader limited to candidates still reaches the dashboard.
- D20 Not done (review 0.4.0, minor): a long answer graded by hand cannot be put back to «da correggere»; the list's «da correggere» badge also counts pending rows of questions removed from the test.
- D21 Statistics: percentiles as Excel PERCENTILE.INC; histogram in 20 bins of 5% of the maximum; «% correct» counts only answered questions and leaves long questions out (they show mean points and how many are still to grade); short answers are grouped as the grading sees them.
- D22 QR code: own encoder in `includes/qr.php` (byte mode, level M, versions 1-10, links up to 213 bytes), SVG, no outside service.
- D23 Not done (review 0.5.0): «Ricorreggi tutti» runs a few queries per candidate; with thousands of candidates it may need a long request.
- D24 Retention: «0 months» means never delete, as the settings field has said since 0.2.0 (safer for real data). The loop's check «retention 0 → purge removes it» was therefore run as «retention 1 month on fake data dated 1-2 months ago → removed; retention 0 on data 30 months old → kept».
- D25 Purge: daily WP-Cron event plus a fallback on the first dashboard visit of a day by staff with `clpt_view_candidates` (the school site may have cron off). Test attempts follow the same rule.
- D26 Notice: when the text changes and the version is left as it was, the version moves on by itself (1 → 2, «a» → «a.1»); every version's text is kept in the test (`_clpt_notice_history`) and the candidate card shows the text the candidate accepted.
- D27 Guides: `docs/guida-correttori.md` (staff) and `docs/installazione-test-di-livello.md` (installation of the new zip), in Italian, like the existing docs.
- D28 `dev/clida-json.php` (0.2.0) held the three generic instructions used to expand «Completa…», «Riscrivi…», «Scegli l'alternativa…» (no question, option or key). In 1.0.0 they moved to `_privato/clida-espansioni.json`; the regenerated JSON is byte-identical. Commit 138da87 still contains them in history: the owner decides whether that matters before pushing.
- D29 Points in the candidate card are a number field: a browser in English does not accept «2,5» there (it sends nothing and the answer stays to grade), an Italian one does; the server accepts both «2,5» and «2.5».
- D9 phpstan is not installed on this machine: static checks are `php -l` with PHP 8.2 only.

## Defaults to confirm

- Before or after enrolment: unknown. The candidate page has a consent checkbox and a privacy notice whose text, version and policy link are editable per test. The default text is neutral.
- Level rule: estimated level from editable thresholds (0-19 A1, 20-34 A2, 35-54 B1, 55-69 B2, 70-84 C1, 85-100 C2) plus a per-band profile. The assigned level is always set by a person.
- Long answers 81-85: graded by hand by anyone with `clpt_grade`, in half points, from the candidate card.
- After submitting: the candidate sees only «Grazie! La scuola ti contatterà» (IT/EN, editable). No score, no level.
- Retention: 12 months by default, editable, enforced daily on the first admin visit.
- Emails: none in v1. The Google responses are not imported.

## Blocked

- B1 `CLAUDE.md`: the descriptive line about the second plugin was added, but the new rules for `clidante-placement` were refused by the auto-mode classifier (editing agent instructions). Text to add by the owner under «Regole»:
  - «Test di livello (`clidante-placement`): prefisso `clpt_` / `CLPT_`, text domain `clidante-placement`. Tratta dati personali (nome, email, studi precedenti, risposte): mai IP né user agent; nelle prove solo candidati finti (nomi inventati, email `@example.com`). Le domande vere e le soluzioni non entrano mai nel repository: stanno solo nel database del sito e in `_privato/` (escluso da git).»
  - «I due plugin non condividono codice, tabelle, ruoli né permessi: disinstallarne uno non tocca l'altro.»

## Test log

- 0.3 site copy: DB backup `_local-import/backup-prima-placement-20261220-2203.sql` (370 MB) before the first write; symlink created; `/t/`: no rewrite rule starting with `t/`, no post or page with slug `t` or `test` → free.
- 0.1.0 `php -l` (PHP 8.2.29) on every plugin file: OK.
- 0.1.0 site copy (wp-cli): activate → 2 tables, `clpt_db_version`, role `clpt_grader` (14 caps, no delete of candidates), admin 14 clpt caps: OK. Deactivate → tables and role kept: OK. Reactivate, deactivate, uninstall → 0 `clpt` tables, 0 options, 0 roles, no clpt cap in `user_roles`, 0 `clpt_test` posts: OK. `clsv_` surveys/responses/answers (2/0/0), role `clsv_teacher` and 11 admin clsv caps unchanged: OK.
- 0.1.0 site copy: questionnaire `/q/…/` 200 with 32 questions: OK. `insegnante` (clsv_teacher): no «Test di livello» in the menu, `edit.php?post_type=clpt_test` and `post-new.php?post_type=clpt_test` → 403 «not allowed»: OK.
- 0.1.0 Playground: admin sees «Test di livello» menu; `correttore` logs in and lands on the tests list (200, menu present); `insegnante` → no menu, list 403: OK.
- 0.1.0 review fixes: test with one fake attempt → delete refused; after removing the attempt → deleted: OK. `debug.log`: 0 lines with clpt.
- 0.2.0 `php dev/clida-json.php`: 85 questions, 100 points (63 choice, 17 short, 5 long), 0 errors; bands A1 15, A2 18, B1 20, B2 14, C1 19, C2 14 points.
- 0.2.0 site copy: import of `clida-85.json` → 85 questions, max 100, 85/85 identical to the JSON; independent check of the DB against the private markdown: 85 match, 0 mismatch. Export → import → export: identical. Example test created (5 questions, 6 points).
- 0.2.0 site copy (HTTP): grader → list 200, builder 200, export with nonce 200 (85 questions), bad nonce 403. Grader with `edit_clpt_tests` denied → list 403, edit blocked (WooCommerce redirect), import 403. `insegnante` → list 403, edit 403, export 403.
- 0.2.0 Playground: blueprint creates and publishes the example test; builder: add a short question with «sarà / sara», save → 6 questions, 7 points, accents kept.
- 0.2.0 review fixes: `type` as array/object no longer fatal; nested `langs` ignored; title with apostrophe and backslash survives export → import; import errors shown from a fixed list (an arbitrary `clpt_error` text is not displayed); round-trip and md check rerun: OK. `debug.log`: 0 lines with clpt.
- 0.3.0 site copy: CLIDA test (85 q) and example test published with `/t/<code>/` links; page 200 with 85 fieldsets, `no-cache` and `X-Robots-Tag: noindex`; leak check of the page source: 0 of 20 short-answer keys, no `correct`/`accepted`/`points`, radio values are indexes only.
- 0.3.0 REST grading on 3 fake candidates (full with case/space/punctuation/é variants, half, accents removed): 86/C2, 42/B1, 17/A1 as expected; 255/255 answer statuses match an independent computation. 15 unit cases of the normalization and level boundaries: OK.
- 0.3.0 REST guards: honeypot → fake 200, no row; no consent 400; bad email 400; email over 200 chars 400; wrong post type 404; test without questions 404 and page «Test non disponibile»; request 31 in an hour → 429; no IP in transients.
- 0.3.0 browser (site copy, built-in browser): empty data → message; IT/EN switch; test mode submit → `is_test` 1, 3/6 B1; localStorage keeps only answers, restored after reload, cleared after submit; mobile 375 px: no horizontal overflow on any step. Playground: example test submitted with Turnstile test keys → thanks shown.
- 0.3.0 review fixes: INSERT failure removes the attempt and returns 500; title escaped; Turnstile action checked; space before an apostrophe normalized; old form version → attempt saved with note; question removed after submit → total 2/5 instead of 3/5, restored → 3/6. Grading rerun 255/255, leak check rerun 0. `debug.log`: 0 lines with clpt.
- 0.4.0 site copy (HTTP as `clpt-correttore-test`): 5 fake candidates (finta21-25) graded: long answers in half points (decimal comma accepted), override of a wrong choice to full points, override of a right one to 0 and back with «torna alla correzione automatica», partial grading then completion, value over the maximum clamped. Totals 91 / 68 / 46.5 / 37.5 / 10, statuses, assigned levels, grader and date all as computed by hand. Non-numeric points ignored; partial save keeps graded_by empty.
- 0.4.0 filters: status, estimated, assigned (incl. «non ancora»), test, kind, search (case-insensitive), dates, array parameters → expected counts, no errors.
- 0.4.0 delete: grader → no checkbox or button for real candidates; direct POST with a valid nonce on a real one or real+test mix → 403, rows kept; bad nonce 403; test attempt → deleted. Grader without `edit_clpt_tests` → list 200 (after D19), delete 403. `insegnante` → list, card, grade and delete all 403. Admin deletes a fake real candidate from the card in the browser → attempt and answers gone.
- 0.4.0 review fixes: deleted test blocks grading instead of zeroing totals; pending counted only for current questions; duplicate check without LOWER() (column is `_ci`); pagination drops notices; array ids ignored. Rerun of partial and full grading: OK. `debug.log`: 0 lines with clpt.
- 0.5.0 site copy: dedicated test «Statistiche (finto)» (85 questions imported from the private file), 25 fake candidates submitted with answers built in advance (some stop early) plus one test attempt. Every number of `clpt_compute_stats` matches an independent computation: n, mean, median, min, max, 25/75/90th percentiles, 20 histogram bins, estimated levels, «last question» median, answered/correct/% for 80 questions, option counts, points per band; most-missed list identical. Test attempt excluded.
- 0.5.0 «Accetta questa variante» as grader: variant added, 8 totals changed, 0 estimated and 0 assigned levels changed; more variants accepted → 20 totals and 5 estimated levels changed, assigned levels unchanged (all 25). A variant already accepted in another spelling is not added again and offers no button. «Ricorreggi tutti» → 27 regraded. Stats rerun after the fixes against the current key: all match.
- 0.5.0 CSV: BOM, `text/csv`, filename with `filename*`; cells starting with = + - @ are prefixed (0 left); text with `\"`, «;» and new lines keeps 183 columns on every row. Stats page shows no candidate names. `insegnante` → stats page and all four actions 403; grader without `edit_clpt_tests` → stats 200, regrade 403; bad nonce 403.
- 0.5.0 QR: 4 strings (9 to 150 bytes, versions 1-8) and the test link decoded by Chrome's BarcodeDetector in the built-in browser. `debug.log`: 0 lines with clpt.
- 0.6.0 retention (site copy): example test at 1 month, «Statistiche (finto)» at 0; fake candidates dated 2 months, 1 month + 1 day, 10 days and 30 months ago; purge triggered by a grader's dashboard visit → the two older ones on the 1-month test removed with their answers, the 10-day one and the 30-month one on the «0 = never» test kept, no orphan answers; `clpt_daily_purge` scheduled.
- 0.6.0 Tools → Export Personal Data (built-in browser, request without confirmation email, exporters run through WordPress's own AJAX): for finta21@example.com only one item, group «Test di livello», 96 fields (11 facts + 85 answers). Tools → Erase Personal Data for the same email: attempts 41 → 40, answers −85, nobody else touched. The «retained» messages on that screen come from WooCommerce and the security plugin.
- 0.6.0 notice: text changed with the same version → 2; resave → stays 2; manual version → kept; history 1, 2, 2026-a; the card shows the accepted text in the candidate's language. Public page shows the new text.
- 0.6.0 review fixes: purge and eraser cannot loop when a delete fails; a version already used with another text is never rewritten (reuse of «1» → 3, v1 text unchanged); an over-long version falls back to the next number; an imported test starts with no history; the exporter adds answers to questions no longer in the test. Purge rerun: OK. `debug.log`: 0 lines with clpt.
- 1.0.0 whole path on the site copy with `clidante-surveys` active: uninstall and fresh activation of `clidante-placement`; import of the private JSON (85 questions, 100 points) and publish; link `/t/<code>/`; a fake candidate fills the page in the built-in browser and submits (two clicks) → REST answers `{"ok":true}` only, attempt real, 16 automatic points, 2 long answers to grade; grading from the card (2.5 + 1.5), assigned level A2 and note → 20/100, «Corretto», grader and date; Statistiche (1 candidate, mean 20) and both CSV exports as grader; Tools → Erase Personal Data for that email → 0 attempts, 0 answers. `debug.log`: 0 lines with clpt.
- 1.0.0 grading compared with Google's exact match (plan: Google counts even the capital letter) on the invented example questions:

    caso                                         | Google  | plugin                
    e3 esatta                                    | 1       | 1 correct
    e3 maiuscola                                 | 0       | 1 correct
    e3 punto finale                              | 0       | 1 correct
    e3 spazi                                     | 0       | 1 correct
    e4 accento mancante, domanda che lo permette | 0       | 1 correct
    e4 esatta con accento                        | 1       | 1 correct
    e4 accento acuto al posto del grave          | 0       | 0 wrong
    e3 vuota                                     | 0       | 0 empty
    e3 sbagliata                                 | 0       | 0 wrong
    e5 lunga non corretta                        | 0 finché non corretta | 0 pending
    e5 lunga vuota                               | 0 vuota | 0 empty
    e4s accento mancante, domanda rigida         | 0       | 0 wrong

- 1.0.0 cross-check «no solutions or points on the candidate side»: page source of the real test → 85 fieldsets, 0 of 20 short keys, no `correct`/`accepted`/`points`/`data-points`, radio values numeric only; REST answers are `{"ok":true}` or an error message; `wp/v2/clpt_test` and `?post_type=clpt_test` → 404; the only public route is `clidante-placement/v1/submit`.
- 1.0.0 cross-check «`clsv_teacher` only»: her dashboard has no «Test di livello» menu or clpt link; list, new, edit, Candidati, Statistiche, Impostazioni → 403; the 10 admin-post actions of the plugin → 403.
- 1.0.0 cross-check «uninstall one leaves the other»: uninstalling `clidante-placement` → 0 clpt tables, posts, options, roles, caps, cron; clsv tables, 2 surveys, role and 11 admin caps intact. Uninstalling `clidante-surveys` (`--skip-delete`) → clpt tables, test, candidate, grader role (14 caps), admin caps (14), cron and candidate page (200) intact. (One survey post stayed after the clsv uninstall: that is the other plugin's own behaviour, not looked into.)
- 1.0.0 cross-check «no real candidate data»: every attempt in the copy used `@example.com`; tracked files hold only `@example.test`/`@example.com` addresses; branch diff and zip: 0 real questions, options, keys or instructions (one 9-letter common word of the default notice matched an option: false positive). `_privato/` and `_local-import/` ignored by git.
- 1.0.0 cross-check «CF7 forms and theme hook never touched or submitted»: theme folder identical to the original copy (`diff -rq`); no request to a Contact Form 7 endpoint in the site copy's server log; no CF7 form edited.
- 1.0.0 `php -l` (PHP 8.2.29) on all 20 PHP files of the plugin and `dev/`: 0 errors; `node --check` on both scripts; every PHP file has its ABSPATH (or WP_UNINSTALL_PLUGIN) guard.
- 1.0.0 `dist/clidante-placement-1.0.0.zip` built as in `docs/installazione.md` (`zip -r -X … -x '*.DS_Store'`): 30 files, one top folder `clidante-placement`, no `_privato` entry, no real question. `dist/` is not versioned.
- 1.0.0 site copy restored: `clidante-placement` uninstalled (`--skip-delete`), then the database imported from `_local-import/backup-prima-placement-20261220-2203.sql` (taken before the first write). Result: `clidante-surveys` active with its 2 surveys, role and caps; `clidante-placement` inactive, no clpt table, option, role or user; the questionnaire page answers 200. What stays changed in the copy: the symlink `wp-content/plugins/clidante-placement` (inactive plugin) and `debug.log` content; the two test users `clpt-correttore-test` and `clpt-ridotto-test` no longer exist in the database but their lines are still in `_local-import/CREDENZIALI-TEST.txt`. The first page load after the import took about 80 s, then normal.
- 1.0.1 (owner request) «Anche correttore test di livello» box in another user's profile, for users with `promote_user`; not shown for administrators, for users whose main role is already the grader role, or on one's own profile. On the site copy, fake user with main role «Insegnante questionari»: tick → roles teacher + grader, saving again keeps them, untick → teacher only; changing the main role to grader → grader only and the box disappears; back to teacher → teacher only. Logged in as that user with both roles: login goes to the questionnaires (the surveys plugin redirect wins), both menus present, questionnaires, tests, new test, Candidati and Statistiche 200, Users and Plugins 403. A POST to user-edit.php by the teacher herself → 403, roles unchanged. `debug.log`: 0 lines with clpt. No reviewer subagent for this change.

