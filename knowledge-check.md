# Knowledge check 2.0.0

Version: 2.0.0
Since: v1.0.18

## Changelog entries

- BREAKING: the Google API key env variables are renamed (`GEO_GEOCODING_GOOGLE_API_KEY`, `GEO_PLACES_GOOGLE_API_KEY`),
  the old names are not read; rename them in env files and the secret manager, `vendor/bin/ddd-renames` rewrites them
  from `renames.json` — .claude/skills/ddd-module-geo-specialist/SKILL.md (Environment Variables), README.md and
  AGENTS.md (Environment Variables), renames.json
- Move to `mgamadeus/ddd` 4.0; the CLI account for Argus is the setting `Common.Cli.defaultAccountIdForCliOperations` —
  .claude/skills/ddd-module-geo-specialist/SKILL.md, README.md and AGENTS.md (Environment Variables: the Argus URL is
  an env variable of `mgamadeus/ddd-argus`, the CLI account a Core setting)
- No setting of this package lived in env; nothing moves to config — .claude/skills/ddd-module-geo-specialist/SKILL.md
  (Environment Variables)

## New symbols

None: no public symbol is new since v1.0.18.

## Knowledge pass (a fresh session, not the one that built the change)

Checked by a session that did not build the 2.0.0 change: `git diff v1.0.18..HEAD` (the two env readers in
`GoogleGeoService` and `GooglePlacesService`, `renames.json`, the CHANGELOG entry, README.md, AGENTS.md, the skill,
the shipped-models test) read against the sources; `vendor/bin/ddd-renames validate` (2 renames, 0 problems; the
warnings only say the package version is not bumped yet), phpunit green, `ddd-knowledge-check release --since v1.0.18`
run after the pass.

- Skills new or updated, their `description` triggers: `ddd-module-geo-specialist` — the description now names both
  env variables and the trigger "setting the Google Geocoding or Places API key, or geocoding answers without a key
  after the move to 2.0.0" (488 characters, no '#').
- References and READMEs updated: README.md and AGENTS.md already carry the new names and point the Argus URL to
  `mgamadeus/ddd-argus` (`PLATFORM_ARGUS_API_URL`) and the CLI account to Core's setting; no further change needed.
- Stale knowledge removed: no old env name is left outside CHANGELOG.md and renames.json; no reader chains an old and
  a new name (each service reads exactly one `Config::getEnv()` name). The skill's Environment Variables section now
  says the old names are not read and how to rewrite them, without naming them.
- Trigger questions:
  - "Geocoding returns REQUEST_DENIED after updating ddd-common-geo to 2.0 — where does the Google key come from?" →
    ddd-module-geo-specialist › Environment Variables (`GEO_GEOCODING_GOOGLE_API_KEY`; run `vendor/bin/ddd-renames`).
  - "Which env variable holds the Places API key?" → ddd-module-geo-specialist › Environment Variables
    (`GEO_PLACES_GOOGLE_API_KEY`).
- Findings and fixes:
  - The skill description did not surface the env variables; added (see above).
  - The CHANGELOG entry matches the code: both readers renamed, no other env read in `src/`.
- Open points: none.
