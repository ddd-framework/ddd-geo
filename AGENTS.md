# mgamadeus/ddd-common-geo -- Geo Module

Addresses, geocoding, reverse geocoding, GeoRegion hierarchy, and Google Places integration for the `mgamadeus/ddd` framework.

**Package:** `mgamadeus/ddd-common-geo` (v1.0.x)
**Namespace:** `DDD\`
**Depends on:** `mgamadeus/ddd` (^2.10), `mgamadeus/ddd-common-political` (^1.0)

> **This module follows all DDD Core conventions.** For entity patterns, service patterns, endpoint patterns, QueryOptions, message handlers, and CLI commands, see the skills in `vendor/mgamadeus/ddd`: `ddd-entity-specialist`, `ddd-service-specialist`, `ddd-endpoint-specialist`, `ddd-query-options-specialist`, `ddd-message-handler-specialist`, `ddd-cli-command-specialist`.

## Untrusted Input (mandatory)

No byte or string from outside (uploads, URLs and their responses, third-party API bodies, model output, a client's
claims about a file) is ever executed or interpreted as code. Use the helpers of `DDD\Infrastructure\Untrusted` in
`mgamadeus/ddd` (`RasterImageDecoder`, `GuardedHttpFetchService`, `SafeXml`, `ContainedPath`, `IsolatedProcess`,
`ArchiveInspector`, `UntrustedContentResponseDto`). Any other raw sink call needs an entry with its reason in
`config/untrusted-sinks-allowlist.php`; `tests/UntrustedSinkScanTest.php` enforces it. Rule, helpers and traps: Core
skill `ddd-untrusted-input-specialist`.

## Architecture

```
src/
+-- Domain/
|   +-- Batch/Services/Geo/                  [Google Geocoding + Places API wrappers]
|   |   +-- GoogleGeoService.php
|   |   +-- GooglePlacesService.php
|   +-- Common/
|       +-- Entities/
|       |   +-- Addresses/                   [PostalAddress, AddressComponent]
|       |   +-- GeoEntities/                 [GeocodableGeoPoint, GeoGooglePlace]
|       |       +-- GeoRegions/              [GeoRegion -- hierarchical regions]
|       |       +-- GeoTypes/                [GeoType -- lookup table]
|       |       +-- GeoRegionTypes/          [GeoRegionType -- N:N junction]
|       +-- Repo/
|       |   +-- Argus/                       [Geocoding via Argus API]
|       |   +-- DB/                          [Doctrine persistence for GeoRegion, GeoType, GeoRegionType]
|       +-- Services/GeoEntities/            [PostalAddressService, GeoRegionsService, GeoPointsService, GeoTypesService]
+-- Modules/Geo/GeoModule.php               [DDDModule entry point]
+-- Presentation/Api/Batch/Common/           [BatchGeocodingController -- geocoding endpoints]
```

## Domain Concepts

### GeoRegion Hierarchy

The core design replaces rigid City/State/County models with a **self-referencing GeoRegion tree**. Each region has:
- A `parentGeoRegionId` pointing to the parent region (null for top-level)
- N:N `GeoRegionTypes` linking to `GeoType` (a region can be both `LOCALITY` and `POLITICAL`)
- Translatable `name` for multilingual support
- `placeId` for Google Places integration
- `slug` derived from hierarchy (e.g., `us-ny-brooklyn`)
- `geoPoint` for center coordinates

**Hierarchy example:** Country > admin_area_level_1 (State) > admin_area_level_2 (County) > locality (City) > sublocality (Borough)

### PostalAddress

A ValueObject containing a full postal address with:
- Structured fields (street, postalCode, addressLine1/2)
- FK references to Locality, State, Country (legacy model) and GeoRegion (new model)
- Raw Google `AddressComponents`
- GeoPoint coordinates with precision tracking (ROOFTOP, APPROXIMATE, etc.)
- Geocoding via Argus API with caching

### Geocoding Flow

```
Address String/Coordinates
    -> ArgusPostalAddress / ArgusGeocodableGeoPoint (Argus repo with caching)
    -> Google Geocoding API (via Batch controller)
    -> PostalAddress with parsed components, GeoPoint, and GeoRegion hierarchy
```

## Entity Overview

| Entity | Type | Persisted | Key Feature |
|--------|------|-----------|-------------|
| **PostalAddress** | ValueObject | Argus cache | Full address with geocoding, fallback chains |
| **GeocodableGeoPoint** | ValueObject | Argus cache | Extends GeoPoint with reverse geocoding |
| **GeoGooglePlace** | ValueObject | No | Google Place ID + geocoded address |
| **GeoRegion** | Entity | DB | Self-referencing hierarchy, translatable, N:N types |
| **GeoType** | Entity | DB | Google component type lookup (40+ constants) |
| **GeoRegionType** | Entity | DB | Junction: GeoRegion <-> GeoType |
| **AddressComponent** | ValueObject | No | Raw Google geocoding component |

## Services

| Service | Purpose |
|---------|---------|
| **PostalAddressService** | Address creation factory, forward geocoding (by string, Place ID, multi-result), geocode anti-spam tracking (Redis), country/locality resolution via CountriesService/LocalitiesService |
| **GeoPointsService** | Reverse geocoding: coordinates or GeoPoint to PostalAddress |
| **GeoRegionsService** | Hierarchy-aware find-or-create, type assignment, localized name updates |
| **GeoTypesService** | Import from constants, find-or-create by name |
| **GoogleGeoService** | Google Geocoding API wrapper (batch) |
| **GooglePlacesService** | Google Places API wrapper (batch) |

## Argus Integration

| Argus Repo | Endpoint | Cache TTL |
|-----------|----------|-----------|
| `ArgusPostalAddress` | `POST:/common/geodata/geocodeAddress` | 1 month |
| `ArgusGeocodableGeoPoint` | `POST:/common/geodata/reverseGeocodePoint` | 12 hours |
| `ArgusGeoGooglePlaceById` | `POST:/rc-locations/geocode_by_placeid` | 1 month |
| `ArgusGeoRegion` | `POST:/common/geodata/geocodeGeoRegion` | 1 month |

All require the Argus API URL (`PLATFORM_ARGUS_API_URL`, an env variable of `mgamadeus/ddd-argus`).

## Batch Endpoints

`BatchGeocodingController` at `/api/batch/common/geodata/`:

| Method | Path | Purpose |
|--------|------|---------|
| POST | `/geocodeAddress` | Forward geocode address string |
| POST | `/reverseGeocode` | Reverse geocode coordinates |
| POST | `/reverseGeocodePoint` | Reverse geocode (v4beta) |
| POST | `/geocodeGeoRegion` | Forward geocode any hierarchy level |
| POST | `/geocodeCity` | Forward/reverse geocode city |
| POST | `/geocodeState` | Forward geocode state |

Secured with `ROLE_SUPER_ADMIN`.

## Key Design Patterns

1. **Hierarchical self-referencing** -- GeoRegion with `parentGeoRegionId` replaces rigid City/State/County
2. **N:N type system** -- GeoRegionType junction allows a region to have multiple Google component types
3. **Argus-backed geocoding** -- External API calls cached in memory + DB, abstracted via Argus repos
4. **Fallback chains** -- PostalAddress uses deterministic chains to extract city/district from ambiguous responses
5. **Geocode tracking** -- Redis-based attempt tracking prevents spam (max 5 attempts/60s before cache bypass)
6. **Translatable region names** -- GeoRegion names stored as JSON with language/country/style variants
7. **Precision tracking** -- PostalAddress records geocoding accuracy (ROOFTOP, APPROXIMATE, etc.)
8. **Political entity resolution** -- PostalAddressService resolves countries via CountriesService and localities via LocalitiesService from ddd-common-political

## Coding Conventions

All DDD Core conventions apply. See `vendor/mgamadeus/ddd/AGENTS.md` for the full reference.

Module-specific notes:
- GeoType names are stored UPPERCASE (`GeoType::normalizeFromGoogle()` handles conversion)
- PostalAddress is a ValueObject (not Entity) -- it's embedded in other entities, not persisted standalone
- GeoRegion slugs are derived from hierarchy -- never set manually
- Always use `GeoRegionsService::findOrCreateGeoRegionAndUpdateLocalizedName()` for region creation (handles translation, type assignment, and deduplication)
- Use `PostalAddressService` for forward geocoding, `GeoPointsService` for reverse geocoding

## Environment Variables

```env
GEO_GEOCODING_GOOGLE_API_KEY=...   # Google Geocoding API key (GoogleGeoService, batch services)
GEO_PLACES_GOOGLE_API_KEY=...      # Google Places API key (GooglePlacesService)
```

The Argus API URL and token are env variables of `mgamadeus/ddd-argus` (see its README). The account the CLI acts as
for Argus is the setting `Common.Cli.defaultAccountIdForCliOperations` of `mgamadeus/ddd` (an account with
`SUPER_ADMIN`), not an env variable.

## Contributing: versions and commit messages

- **A pull request never sets a version.** Leave `version` in `composer.json` and in `package.json` as it is, and add
  no version heading to `CHANGELOG.md`. Write the changelog entry under `## Unreleased` at the top of the changelog
  (add the heading when it is missing).
- **The maintainer assigns the version at release:** bumps `composer.json` / `package.json`, renames `## Unreleased` to
  the new version and tags it. Versions are regular only (no pre-release suffixes).
- **Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/):** `feat: …`, `fix: …`,
  `docs: …`, `refactor: …`, `test: …`, `chore: …`, optionally with a scope (`fix(chat): …`); a breaking change carries
  `!` after the type or a `BREAKING CHANGE:` footer.
- **Merging a pull request that still carries a version:** keep the version fields of `main`, move its changelog entry
  under `## Unreleased`, then release as usual.
- **Rebase on the current `main` before the merge,** so that only real code conflicts remain.
- **A breaking change is named.** Its changelog entry says what an application must change. The release makes it a
  major version (a package at 1.0 or above) or a minor version (a package still at 0.x).
- **No application terms in a package:** no application's name, and no logic that only one application has (its own
  posts, its own media screens, its own country rules). A package offers hooks; the application individualises
  through them. Review checks this.
- **Tags are never moved or deleted.** A mistake in a release is fixed by a new patch version.
