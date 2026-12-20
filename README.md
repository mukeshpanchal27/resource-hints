# Resource Hints

A WordPress plugin that adds `dns-prefetch`, `preconnect` and `prefetch` resource hints from an admin screen. It prints them through the core `wp_resource_hints` filter.

See [`readme.txt`](readme.txt) for the user documentation.

## Requirements

- WordPress 6.1 or later
- PHP 7.4 or later

## Local development

The repository works with [`wp-env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/), which needs Docker.

```sh
npm install -g @wordpress/env
wp-env start
```

The site runs at http://localhost:8888. Log in at `/wp-admin` with the user `admin` and the password `password`, then open **Resource Hints** in the admin menu.

Run WP-CLI commands in the site with `wp-env run cli wp <command>`.

## Code structure

| Path | Purpose |
|---|---|
| `resource-hints.php` | Plugin header, activation hooks and bootstrap |
| `includes/class-resource-hints.php` | Registers all hooks |
| `includes/class-resource-hints-repository.php` | Reads and writes hints in the `resource_hints` option |
| `includes/class-resource-hints-activator.php` | Data upgrades between versions |
| `admin/` | Admin screen and its AJAX actions |
| `public/class-resource-hints-public.php` | Adds hints to the `wp_resource_hints` filter |
| `uninstall.php` | Deletes plugin data |

## Translations

After you change a translatable string, regenerate the POT file:

```sh
wp-env run cli wp i18n make-pot wp-content/plugins/resource-hints wp-content/plugins/resource-hints/languages/resource-hints.pot --domain=resource-hints
```

## Coding standards

The plugin follows the WordPress Coding Standards. Install the tools once, then run the checks:

```sh
composer install
composer lint     # report problems
composer format   # fix the problems that can be fixed automatically
```

GitHub Actions runs `composer lint` on every pull request.

## Tests

The PHPUnit tests run in the `wp-env` tests site, which includes the WordPress test library.

```sh
composer install
wp-env start
composer test
```

GitHub Actions runs the tests on every pull request.

## Plugin Check

GitHub Actions builds the plugin zip with `wp dist-archive` and runs [Plugin Check](https://wordpress.org/plugins/plugin-check/) on it, on every pull request. `.distignore` lists the development files that the zip leaves out. When you add a development file or folder, add it to `.distignore` too.
