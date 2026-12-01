=== Pifagor Snow ===
Contributors: pifagorstudio
Tags: snow, winter, christmas, new year, effect
Requires at least: 5.7
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Light snow over the site. One canvas, no libraries, about 1.6 KB gzip, zero effect on page loading.

== Description ==

* White translucent six-pointed crystals (3 shapes) and small grains of different sizes, slowly rotating and drifting.
* Flakes move away from the cursor or finger (can be turned off).
* Clicks and scrolling pass through the snow (pointer-events: none).
* Zero effect on loading: nothing in head, no extra requests, the script is printed inline at the end of the page and starts only after the load event and an idle moment. Works with page caches.
* Saves resources: not started with prefers-reduced-motion or Save-Data, pauses in hidden tabs, flake count depends on screen area (with a cap), canvas resolution not above 2x.
* Not shown in the admin, feeds, embeds, the Customizer and page builder editors (Bricks, Elementor, Beaver Builder, Divi, Oxygen, Brizy, WPBakery, Breakdance).

Settings: Settings -> Pifagor Snow. Enable, amount, size, speed, flake color (color picker and presets: white, ice blue, silver, lavender), outline color and opacity, "Light site" mode, cursor reaction, start delay, hide on phones. Colors are applied once when flakes are drawn, so they cost nothing per frame.

== Installation ==

1. Plugins -> Add New -> Upload Plugin, choose pifagor-snow.zip, Install, Activate.
2. Snow is on right after activation. Adjust it in Settings -> Pifagor Snow.
3. If the site uses a page cache, clear it after activation and after changing settings.

== Uninstall ==

Deleting the plugin removes its only option (`pfsnow`) on every site of a network. Nothing else is stored.

== Changelog ==

= 1.1.0 =
* Flake color: WordPress color picker and presets with light and dark previews.
* Outline (shadow) color and opacity.
* "Light site" mode: ice-blue flakes and a stronger soft outline.

= 1.0.0 =
* First release.
