# Changelog

Notes on what applications must do after an upgrade. Every release is described in its commit message and tag.

## Unreleased

**BREAKING: major release 2.0.0.** The env variables of the Google API keys have new names (domain, feature, provider,
kind). The old names are not read any more: no alias, no fallback.

| Old | New |
|---|---|
| `GOOGLE_GEOCODING_API_KEY` | `GEO_GEOCODING_GOOGLE_API_KEY` |
| `GOOGLE_PLACES_API_KEY` | `GEO_PLACES_GOOGLE_API_KEY` |

What an application does:

- Rename both variables in every env file and in the secret manager entries that fill them. `vendor/bin/ddd-renames`
  finds and rewrites the old names in the application (the renames ship in `renames.json`).
- Move to `mgamadeus/ddd` 4.0 (its own env renames and settings moves: Core's CHANGELOG and `renames.json`); this
  release requires `^4.0`. The CLI account for Argus is the setting `Common.Cli.defaultAccountIdForCliOperations`.
- No setting of this package lived in env; nothing moves to config.
