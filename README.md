# Pifagor Snow

[Русская версия](README.ru.md)

Light snow over a WordPress site. One canvas, no libraries, a 3.4 KB script (1.7 KB gzip). It starts after the page has loaded, and clicks and scrolling pass through it.

## Download

The latest version is always here: https://github.com/turvodnik/pifagor-snow/releases/latest

Each release has one file, `pifagor-snow-X.Y.Z.zip`. The version in the file name does not matter for installation: the plugin folder inside is always `pifagor-snow/`.

## Install and update

1. Download the zip from the link above.
2. In WordPress: Plugins -> Add New -> Upload Plugin -> choose the zip -> Install -> Activate.
3. Snow is on right away. Settings: Settings -> Pifagor Snow.
4. If the site uses a page cache, clear it after activation and after changing settings.

To update, upload the new zip the same way and choose "Replace current with uploaded".

## Settings

| Setting | Default |
|---|---|
| Enable | on |
| Amount: few / medium / many (up to 35 / 70 / 140 flakes) | medium |
| Size, factor 0.5-2 | 1 |
| Speed, factor 0.3-3 | 1 |
| Flake color (color picker and presets: white, ice blue, silver, lavender) | white |
| Outline color (thin outline and soft shadow, keeps flakes visible on white) | #504682 |
| Outline opacity, 0-1 (0 turns the outline off) | 0.35 |
| Light site: ice-blue flakes and a stronger outline | off |
| Flakes move away from the cursor and finger | on |
| Start delay, seconds | 0 |
| Hide on phones (narrower than 768 px) | off |

Everything is stored in one option, `pfsnow`. Deleting the plugin removes it (on every site of a network). The plugin stores nothing else.

## How it works

- **Loading.** PHP prints the script inline at the end of the page with the settings as JSON. There is no extra request and nothing in `<head>`, and it works with any page cache. The script does nothing until the `load` event and an idle moment of the browser.
- **Drawing.** Each flake shape (3 crystals and a grain) is drawn once into a small sprite with its color and outline. Each frame only copies sprites onto one full-screen canvas, so colors and the outline cost nothing per frame.
- **One animation loop.** Exactly one frame is ever queued. In a hidden tab it is cancelled and nothing is drawn. On return the loop resumes, and no second loop is added.
- **Saving resources.** The flake count follows the screen area, with a cap. The canvas resolution is never above 2x. The snow does not start with `prefers-reduced-motion` or Save-Data.
- **Not shown in:** the admin, feeds, embeds, the Customizer, and the editors of Bricks, Elementor, Beaver Builder, Divi, Oxygen, Brizy, WPBakery and Breakdance.

## Releases

Releases are built automatically by `.github/workflows/release.yml`. After a push to `main`, if the version from the `pifagor-snow.php` header is not in Releases yet, GitHub Actions runs `build.sh` and publishes `vX.Y.Z` with `pifagor-snow-X.Y.Z.zip`.

To release a new version:

1. Raise `Version` in `pifagor-snow.php` and `Stable tag` in `readme.txt`, and add a Changelog entry.
2. Merge into `main`.

A push without a new version does not create a release.

## Development

- `src/snow.js` - the source. `PFSNOW_CFG` is the placeholder that PHP replaces with the settings JSON.
- `assets/snow.min.js` - the terser output. It is kept in git, so the plugin also works straight from the sources.
- `./build.sh` -> `dist/pifagor-snow.zip`. It needs Node.js (terser), gettext (`msgfmt`), PHP and zip.
- Tests use Playwright, and screenshots go to `tests/out/` (not in git):
  - `python3 tests/check.py` - frame rate, clicks through the canvas, reduced motion, hide on phones, nothing before `load`.
  - `python3 tests/tabs.py` - tab switching adds no extra animation loops.
  - `python3 tests/colors.py` - color variants on white and dark backgrounds.
