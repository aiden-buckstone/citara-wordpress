# Citara for WordPress

Publishes an [llms.txt](https://llmstxt.org) file at the root of a WordPress site so AI assistants can find the pages that matter, and keeps it current as content changes.

- **Basic:** built from the home page, menus, pages, latest posts and WooCommerce products. No account needed.
- **Custom:** write the file yourself.
- **Citara-optimised:** connect a Citara account with an API key and serve a file Citara builds from an audit of the site.

It detects other llms.txt files and plugins, falls back to writing a static file on servers that answer `.txt` without WordPress, and adds a Site Health check. See [`readme.txt`](readme.txt) for the WordPress.org listing, and [`AGENTS.md`](AGENTS.md) for how to work on it.

## Development

```bash
composer install
composer lint
composer test
npx @wordpress/env start && composer test:e2e
```

Set the Citara address for a development or staging service with `define( 'CITARA_API_BASE', 'https://…' );` in `wp-config.php`, or the `citara_api_base` filter.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
