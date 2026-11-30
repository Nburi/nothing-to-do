# Version number

Format `r.f.h_b` (global rule 9). The single source is `config/app.php` → `version` (`config('app.version')`).
It is a fixed value, not an `.env` key: it describes the code, not the server. The settings (`/board/settings`)
show it as a quiet line at the bottom; `CHANGELOG.md` has one `## <version>` heading per version.

| Part | Name | Increase it when | Resets |
|---|---|---|---|
| `r` | release | the app is rebuilt or something close to that (the refactor switch is `2.0.0`) | `f`, `h`, `b` → 0 / dropped |
| `f` | feature | a new feature is released | `h`, `b` |
| `h` | hotfix | a hotfix is released | `b` |
| `b` | build | every build; optional, mostly during development (`_1`, `_2`, …) | – |

## How to bump

1. Change `'version'` in `config/app.php`.
2. Add a `## <version>` section at the top of `CHANGELOG.md` (the test `AppVersionTest` fails if the two differ).
3. Commit both together with the change they describe.
4. At a release (the switch night, a hotfix on `main`): tag the merge commit `v<version>` (for example `v2.0.0`),
   without the build part.

## History

- `2.0.0_1`: first number the app has had. Chosen by Niels (decision d-version, 2026-11-30), start of the refactor
  release.
