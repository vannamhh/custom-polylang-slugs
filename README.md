# Custom Polylang Slugs

A WordPress plugin that sets a URL slug per language for custom post types, for developers and site owners building multilingual sites with [Polylang](https://wordpress.org/plugins/polylang/).

## Features

- One settings page listing every public custom post type, with a slug field for each Polylang language.
- Replaces the post type slug in post links with the slug saved for that post's language.
- Adds rewrite rules so that translated English URLs under `/en/` open the right post.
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
2. Enter a slug for each post type and language. Fields default to the post type name.
3. Click **Save Changes**.
4. Go to **Settings > Permalinks** and click **Save Changes** to refresh the rewrite rules.

For example, on a site where English is a secondary language served under `/en/`, setting the English slug of the `project` post type to `works` gives:

| | URL |
| --- | --- |
| Before | `example.com/en/project/my-post/` |
| After | `example.com/en/works/my-post/` |

### Limitations

- Rewrite rules are only added for the language code `en`, under the `/en/` prefix. For every other language, and for English when its prefix is hidden, keep the slug the post type was registered with. Any other slug changes the link but the URL returns a 404.
- The slug is only replaced in links when the post type was registered with its own name as the URL slug.
- Archive pages have no translated rules. They stay available at the slug the post type was registered with.

## Changelog

### 1.1.0

- Exclude internal template and asset post types from slug translation.
- Check that Polylang's language functions are available before using them.

### 1.0.0

- Initial release.

## Author

Hoang Nam (https://github.com/vannamhh)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
