# LOOP-PLACEMENT: build the placement test plugin up to 1.0.0

An autonomous pass that builds `clidante-placement/` version by version, from 0.1.0 to 1.0.0. For each version it writes the code, tests it in Playground and on the site copy, fixes what fails and commits. It stops only at the end, or when a blocker leaves no way forward.

**One session, no agent team.** A five-agent audit on another project took about 34 hours for little visible result. Here the tests target only what each version changes. The only outside help is one read-only reviewer per version.

## How to launch

1. Terminal in the repository folder, then `claude`.
2. Opus model, high effort. Auto mode, so the pass doesn't stop for permission prompts.
3. Paste:

   ```
   Read docs/LOOP-PLACEMENT.md and run it until the end.
   ```

   If the session is interrupted, the same message resumes from the first unchecked step of `docs/PLACEMENT-STATE.md`.

**What it never does:** push, merge, FTP, changes to the real site, changes to `clidante-surveys/`, CF7 form submissions. At the end there is a local branch with one commit per version and a zip in `dist/`: the owner reviews it, then pushes and installs.

---

## Prompt

You are building the WordPress plugin `clidante-placement` (the school's Italian placement test, today a Google Form) from version 0.1.0 to 1.0.0, autonomously, in this single session. The owner is away and will not answer: never stop to ask. Decide with the defaults below and log every decision in the state file. Chat output: one line per finished step. Reply to the owner in Italian; the code, comments and state file are in English, except for UI strings, which are Italian and go through the text domain, and commit messages, which are Italian.

### Sources of truth (read first, in this order)

1. `CLAUDE.md` and `CLAUDE.local.md`: project rules and the local test setup (site copy, MySQL, wp-cli with PHP 8.2 and `memory_limit=1024M`, test users). They apply in full.
2. `_privato/piano-test-di-livello.md`: the approved plan, in Italian. Its "Piano di realizzazione" section is the spec: names, data model, candidate page, grading, levels, admin, roles, privacy, versions, cross-checks. The names are approved: folder and text domain `clidante-placement`, prefix `clpt_` / `CLPT_`, short link `/t/<code>/`, plugin name «Clidante Test di livello».
3. `_privato/test-clida-domande-soluzioni.md`: the 85 real questions with keys and points. **Private.** Use it only to generate `_privato/clida-85.json`, which you import into local sites. Never copy a question, an option or a key into any versioned file, commit message, test fixture or chat.
4. `clidante-surveys/`: the source of the pieces you copy and adapt with the `clpt_` prefix: `standalone.php`, `turnstile.php`, the honeypot and rate limit in `rest.php`, CSV and QR in `stats.php`, admin access with WooCommerce in `roles.php`, and parts of `survey.css`. **Read-only:** never edit anything in `clidante-surveys/`.

### Defaults for the school's open questions (log them under `## Defaults to confirm`)

- Before or after enrolment: unknown. Ship a consent checkbox and a privacy notice whose text, version and policy link are editable in the test settings. The default text is neutral and does not say "before" or "after".
- Level rule: estimated level from the editable thresholds in the plan (0-19 A1, 20-34 A2, 35-54 B1, 55-69 B2, 70-84 C1, 85-100 C2), plus a per-band profile. The assigned level is always set by a person.
- Long answers 81-85: graded by hand by anyone with `clpt_grade`, in half points, from the candidate card.
- After submitting: the candidate sees only «Grazie! La scuola ti contatterà» (IT/EN, editable). No score and no level.
- Retention: 12 months by default, editable, enforced daily on the first admin visit.
- Emails: none in v1. The Google responses are not imported.

### Hard limits

- Write only in `clidante-placement/`, `docs/`, `dev/`, `CLAUDE.md`, `README.md`, `_privato/`, `.claude/launch.json` (to mount the new plugin in Playground) and `dist/`. Never touch `clidante-surveys/`, the theme, other plugins, or the original site copy named in `CLAUDE.local.md`.
- Production is never touched: no FTP, no remote hosts, no deploy.
- Git: work on branch `placement/dev`, created from a clean `main`. One commit per finished version, plus small fix commits if needed. The Italian message follows the style of `git log` and ends with the attribution line the harness gives you. **Never push**, never merge, never rebase, never force. The repo is public.
- Data: only fake candidates (invented names, `@example.com` emails). The real 85 questions exist only in local databases, imported from `_privato/`. Never save an IP address or a user agent.
- Site copy: start and stop MySQL and the server as `CLAUDE.local.md` says. Never submit or send its CF7 forms. Don't change its settings beyond activating, deactivating or uninstalling `clidante-placement` and creating fake content for the tests. Before the first write, back up the database with `wp db export` into `_local-import/` and log the file name.
- Local tests in the built-in browser (`mcp__Claude_Browser__*`), on `127.0.0.1` only. Don't use the owner's Chrome.
- Don't run commands that need the owner's approval: they would block the pass. If something can only be done that way, log it under `## Blocked` and move on.

### State and resume

- State file: `docs/PLACEMENT-STATE.md` (versioned, so no real data in it). Sections: the checklist below, `## Decisions`, `## Defaults to confirm`, `## Blocked`, `## Test log` (one line per check: what, where, result).
- On start: if the file exists, resume at the first unchecked step. Check that the branch is `placement/dev` and `git status` is clean. If an interrupted run left uncommitted work, re-run that version's tests before anything else.

### How each version runs (the loop)

For each version V of the checklist:
1. Write the code for V, as the plan describes it. Each PHP file has an `ABSPATH` guard. The code is PHP 8.2 compatible, uses only the `clpt_` prefix, follows WordPress coding standards, and checks a capability and a nonce on every write.
2. Static checks: `php -l` with Local's PHP 8.2 on every PHP file of the plugin. Also run `phpstan` if it's available, and log it if it isn't.
3. Run V's tests (listed in the checklist) in Playground (`wp-test`, with the new plugin mounted beside `clidante-surveys`) and on the site copy (`copia-sito`, with `clidante-surveys` active). Clear `debug.log` first, then check it's still empty after the tests.
4. If a test fails: fix it and rerun **only the tests that failed, plus the ones touching the same files**. After 3 failed attempts on the same problem, revert that part, log it under `## Blocked` with the evidence, and continue if the rest of V still works. If V can't work without it, stop the loop and write the summary.
5. Independent review: call one `general-purpose` subagent in the foreground, read-only, with the diff of V (`git diff main...` limited to `clidante-placement/`) and this checklist: security (capabilities, nonces, escaping, prepared SQL), solutions leaking to the candidate page, personal data, the `clpt_` prefix, and the `ABSPATH` guards. Fix only real problems, then rerun the affected tests.
6. Update `README.md` / `CLAUDE.md` / docs if V changes them. Tick V in the state file, commit, and write one line in chat.

### Checklist

#### 0. Setup
- [ ] 0.1 Branch `placement/dev` from a clean `main`. Create `docs/PLACEMENT-STATE.md`.
- [ ] 0.2 Add the new plugin's mount to the `wp-test` config in `.claude/launch.json`. Add a `dev/blueprint-placement.json` that activates both plugins, creates the fake example test, publishes it, and creates the fake users `correttore` (role `clpt_grader`) and `insegnante` (role `clsv_teacher`), with the Playground-only password already used in `dev/blueprint.json`.
- [ ] 0.3 Site copy: back up the DB, symlink `clidante-placement` into its plugins folder the same way `clidante-surveys` is linked. Check that `/t/` is not already a page or rewrite on the copy, and log the result.

#### 1. Version 0.1.0: skeleton
- [ ] Main file, loader, tables `clpt_attempts` / `clpt_answers` (dbDelta, DB version option), CPT `clpt_test`, caps and role `clpt_grader`, admin menu «Test di livello», `uninstall.php` with `CLPT_KEEP_DATA`, `CLAUDE.md` and `README.md` updated for two plugins.
- Tests: activate, deactivate, reactivate, uninstall, then confirm that no `clpt_` table, option or role is left and that the `clsv_` data is untouched. The questionnaire page still works. The user `insegnante` sees no placement menu, and a direct URL gives "not allowed".

#### 2. Version 0.2.0: builder and import
- [ ] Builder (types `choice` / `short` / `long`, points, keys, accepted variants, "accept without accent", bands), JSON import and export, a fake 5-question example in the repo, and the generator script that turns `_privato/` into `_privato/clida-85.json`.
- Tests: import `clida-85.json` locally: 85 questions, total 100 points, and keys equal to the private file (check with a script, show only counts). Round-trip export → import gives identical JSON. A grader can't edit tests unless their role allows it.

#### 3. Version 0.3.0: candidate page and grading
- [ ] `/t/<code>/` clean page, candidate data, notice and consent, 6 parts with a progress bar and «Ho finito: invia il test» on each, IT/EN interface, answers kept in `localStorage` (never the personal data), server-side grading with normalisation (case, spaces, final punctuation, apostrophes, é/è, missing accent only if allowed), honeypot, rate limit, Turnstile, `?prova=1` test mode, duplicate flag by email.
- Tests: full submit and half submit. Short answers with different case and accents are graded as the plan says. **The page source and every response from the page's requests contain no key and no points** (grep the HTML and the REST responses for a sample of keys from the private JSON, and log only "0 matches"). A 375 px phone shows no overflow. The test works on the site copy with LiteSpeed/WPML as they are there. Spam: honeypot filled, and too many submits, are both refused.

#### 4. Version 0.4.0: candidates and manual grading
- [ ] Candidates list (filters: status, level, date, test/real), candidate card, manual grading of long answers in half points, point override on any question, estimated and assigned level, internal note, grader and date, delete limited to `clpt_delete_candidates`.
- Tests: a full grading on 5 fake candidates. A grader without the delete cap can't delete (UI and direct request). `insegnante` can't open any of it.

#### 5. Version 0.5.0: statistics and export
- [ ] Aggregate stats (at least what Google shows: mean, median, range, distribution, % correct per question, most-missed questions), short answers with «Accetta questa variante» and «Ricorreggi tutti», CSV export (Excel-safe, formula-injection protected), QR of the link.
- Tests: 25 fake candidates built with **scores known in advance**. Every number in the stats matches the expected one. Accepting a variant re-grades and changes only the estimated level, never the assigned one.

#### 6. Version 0.6.0: privacy and docs
- [ ] Retention purge, WordPress personal-data exporter and eraser for `clpt_` data, versioned notice, `docs/` guide for graders, installation doc for the new zip.
- Tests: set retention to 0 months on fake data, and the purge removes it. Exporter and eraser work through Tools → Export/Erase Personal Data for one fake email, and the other candidates are untouched.

#### 7. Version 1.0.0: final pass
- [ ] Whole path on the site copy with `clidante-surveys` active: create, link, submit (fake), grade, assign level, stats, export, erase. Compare grading with Google's on fake cases that reproduce today's issues (capital letter, accent, empty answer, ungraded long answer).
- [ ] Every cross-check in the plan's "Verifica" section, one by one, logged.
- [ ] `php -l` on all plugin files. Build the zip `dist/clidante-placement-1.0.0.zip` the same way `docs/installazione.md` builds the other one, then confirm the zip contains no `_privato` file and no real question.
- [ ] Restore the site copy to how it was (the plugin can stay installed; log what changed).

#### 8. Close
- [ ] At the top of `docs/PLACEMENT-STATE.md`, a summary in Italian, max 15 lines: versions done (with commit hashes), what's blocked, defaults to confirm with the school, what the owner must do (review the branch, push, install the zip on the real site after a backup). Commit. Stop. Reply in chat with the summary only.
