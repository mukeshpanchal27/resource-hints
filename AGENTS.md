# AGENTS.md

Instructions for AI coding agents that work in this repository. People should start with [`README.md`](README.md). [`readme.txt`](readme.txt) is the user documentation for WordPress.org.

## What the plugin does

Resource Hints is a WordPress plugin. Site owners add `dns-prefetch`, `preconnect`, `prefetch` and `preload` hints from an admin screen. The plugin prints them through core filters, so it never writes `<link>` tags itself:

- `wp_resource_hints` for `dns-prefetch`, `preconnect` and `prefetch`.
- `wp_preload_resources` for `preload`.
- `wp_speculation_rules_configuration` and `wp_speculation_rules_href_exclude_paths` for the Speculative Loading settings.

The admin screen also scans the front page and suggests origins to preconnect to.

## Setup and commands

You need Docker, Node.js 24.18 or later and Composer.

```sh
npm install && composer install
npm start                    # WordPress at http://localhost:8888, user admin, password password
npm run test:php             # PHPUnit, inside wp-env
composer lint                # PHPCS
composer format              # PHPCBF
npm run lint:js              # ESLint
npm run format:js            # ESLint with --fix
npm run build                # minified admin JavaScript and CSS
npm run zip                  # plugin zip in build/resource-hints.zip, needs npm start
typos                        # spelling, if typos is installed
npm run cli -- <command>     # WP-CLI on the local site
```

Before you finish a change, run `composer lint`, `npm run lint:js` and `npm run test:php`. All three must pass. CI also runs Plugin Check and typos on every pull request.

## Code map

| Path | Purpose |
|---|---|
| `resource-hints.php` | Plugin header, constants and bootstrap |
| `includes/class-resource-hints.php` | Loads the classes and registers every hook through the loader |
| `includes/class-resource-hints-repository.php` | Reads and writes hints in the `resource_hints` option |
| `includes/class-resource-hints-speculation.php` | Speculative Loading settings in the `resource_hints_speculative_loading` option |
| `includes/class-resource-hints-scanner.php` | Front-page scan, cached in the `resource_hints_scan` transient |
| `admin/` | Admin screen, its AJAX actions, JavaScript and CSS, with `.min` copies |
| `public/class-resource-hints-public.php` | The `wp_resource_hints` and `wp_preload_resources` callbacks |
| `uninstall.php` | Deletes all plugin data, on every site of a multisite network |
| `tests/` | PHPUnit tests |

## Rules

- **Compatibility:** support WordPress 7.0 and PHP 7.4 or later. Do not use newer functions or syntax without a fallback. PHPCS checks PHP 7.4 compatibility and the WordPress 7.0 minimum.
- **Coding standards:** follow the WordPress Coding Standards in `phpcs.xml.dist`. Prefix global names with `resource_hints` or `Resource_Hints`.
- **Translations:** use the `resource-hints` text domain. Do not call `load_plugin_textdomain()`, because WordPress loads plugin translations itself. Do not add a POT file or other translation files, because translate.wordpress.org builds them from the code.
- **Storage:** store hints in the `resource_hints` option through `Resource_Hints_Repository`. Do not add database tables.
- **Data changes:** the plugin has no data upgrade code yet. After the first WordPress.org release, if you change how stored data looks, add an upgrade step for sites that have the old format, and a test for it.
- **Security:** every AJAX and admin-post handler checks a nonce and `current_user_can( 'manage_options' )`. Check values against the allowed lists in `Resource_Hints_Admin`, sanitize input, and escape output.
- **Direct access:** start every PHP file, except `uninstall.php` and the `index.php` placeholders, with `if ( ! defined( 'ABSPATH' ) ) { exit; }` after the file comment.
- **Assets:** load admin CSS and JavaScript only on the plugin's own screen. Edit only the source files, never the `.min` files. After a change, run `npm run build` and commit the `.min` files too. CI fails when they do not match the source. Keep the source files in the zip, because WordPress.org asks for readable source next to minified code.
- **Tests:** add or update PHPUnit tests for each behaviour change. Tests use the WordPress test library and PHPUnit 9, with the Yoast polyfills. Do not move to PHPUnit 10.
- **Release files:** when you add a development-only file or folder, add it to `.distignore`. Plugin Check runs on the zip built from that list. Build the zip with `npm run zip`, never by hand, and do not commit the `build/` folder.
- **User-facing changes:** update `readme.txt` when users would notice the change.

## Do not

- **Uninstall:** do not run `wp plugin uninstall resource-hints` on the wp-env site without `--skip-delete`. The plugin folder on that site is this repository, so a plain uninstall deletes your working copy.
- **Branch:** do not commit to `trunk` directly. Work on a branch, and open a pull request against `trunk`.
- **Versions:** do not change the version numbers in `resource-hints.php` and `readme.txt` unless the task is a release. A release sets the same version in the `Version:` header, `RESOURCE_HINTS_VERSION` and `Stable tag:`. The README describes the release steps. Never run the Deploy to WordPress.org workflow yourself.
- **Secrets:** do not commit secrets, `vendor/`, `node_modules/` or `.phpunit.result.cache`.

## Pull requests

Each pull request fixes one GitHub issue and says `Fixes #<number>` in its description. Keep each change small and focused on that issue. In the description, explain what changed and how you tested it.
