# Custom Polylang Slugs

A WordPress plugin that sets a URL slug per language for custom post types, for developers and site owners building multilingual sites with [Polylang](https://wordpress.org/plugins/polylang/).

## Features

- One settings page listing every public custom post type, with a slug field for each Polylang language.
- Replaces the post type slug in post links with the slug saved for that post's language.
- Adds rewrite rules so that translated URLs open the right post or archive in every Polylang language, including a default language without a language code in the URL.
- Translates archive links, including paginated archives and Polylang language switcher links.
- Makes the post types saved on the settings page translatable in Polylang.
- Skips internal template and asset post types: `elementor_library`, `ae_global_templates`, `e-landing-page`, `elementor_font` and `elementor_icons`.
- Deactivates itself and shows an admin notice if Polylang is not active.
- Removes its options when the plugin is deleted.

## Requirements

- WordPress with pretty permalinks enabled
- Polylang, installed and active

## Installation

1. Download this repository and place it in `wp-content/plugins/custom-polylang-slugs`.
2. Activate Polylang, then activate **Custom Polylang Slugs** from the Plugins screen.

## Usage

1. Go to **Settings > Custom Polylang Slugs**.
2. Enter a slug for each post type and language. Fields default to the slug the post type was registered with.
3. Click **Save Changes**.
4. Go to **Settings > Permalinks** and click **Save Changes** to refresh the rewrite rules.

For example, on a site where the default language has no code in the URL, with the slugs `du-an` (Vietnamese, default) and `works` (English) for a post type registered as `project`:

| Language | Post | Archive |
| --- | --- | --- |
| Vietnamese | `example.com/du-an/bai-viet/` | `example.com/du-an/` |
| English | `example.com/en/works/my-post/` | `example.com/en/works/` |

### Good to know

- URLs with the registered slug, such as `example.com/en/project/my-post/`, keep working. The plugin does not redirect them.
- If a page or post already uses the URL of a translated archive, that page or post is shown instead of the archive.
- Within a language, use a different slug for each post type.
- If a post type is registered with a slug different from its name, entering its name has no effect on links. Version 1.1.0 saved the name for fields left untouched, so it is treated as "no custom slug".
- An archive registered with its own slug (a `has_archive` string) keeps that slug.

## Changelog

### 1.2.0

- Fix 404 errors on translated URLs in languages other than English, and in English when its language code is hidden.
- Fix 404 errors on translated archives, and posts in the wrong language on their next pages.
- Fix links for post types registered with a slug different from their name.
- Refresh the rewrite rules once after an update.

### 1.1.0

- Exclude internal template and asset post types from slug translation.
- Check that Polylang's language functions are available before using them.

### 1.0.0

- Initial release.

## Author

Hoang Nam (https://github.com/vannamhh)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
