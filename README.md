# Resource Hints

A WordPress plugin that adds `dns-prefetch`, `preconnect` and `prefetch` resource hints from an admin screen. It prints them through the core `wp_resource_hints` filter.

See [`readme.txt`](readme.txt) for the user documentation.

## Requirements

- WordPress 6.1 or later
- PHP 7.4 or later

## Local development

The repository includes a [`wp-env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) setup. You need [Docker](https://www.docker.com/), Node.js 22.13 or later (see `.nvmrc`) and Composer.

```sh
nvm use          # optional: switch to the Node.js version in .nvmrc
npm install      # installs the pinned @wordpress/env version
composer install # installs PHPCS and PHPUnit
npm start        # starts WordPress at http://localhost:8888
```

Log in at http://localhost:8888/wp-admin with the user `admin` and the password `password`, then open **Resource Hints** in the admin menu. The site also has the Plugin Check plugin active.

| Command | What it does |
|---|---|
| `npm start` | Starts the site. Add `-- --update` after changing `.wp-env.json`. |
| `npm stop` | Stops the site. |
| `npm run cli -- <command>` | Runs a WP-CLI command, for example `npm run cli -- plugin list`. |
| `npm run test:php` | Runs the PHPUnit tests. |
| `npm run logs:php` | Shows `wp-content/debug.log`. |
| `npm run wp-env -- destroy` | Deletes the site and its data. |

How the site is set up, in `.wp-env.json`:

- It runs the latest WordPress on PHP 8.3, the plugin from this folder, and Plugin Check.
- PHP errors go to `wp-content/debug.log`, not to the screen. Errors on the screen would break the JSON responses of the admin screen.
- `tools/wp-env/after-start.php` runs after each start. On a fresh site, it activates Twenty Twenty-Five and sets pretty permalinks. It does not change a theme or permalinks that you chose.
- `tools/wp-env/mu-plugins/` is mapped to `wp-content/mu-plugins/`. Its loopback plugin lets the site fetch its own pages, which the front-page scan needs. Inside Docker, nothing listens on port 8888. This plugin is for local development only, and the plugin release does not include it.
- The scripts assume this repository's folder is named `resource-hints`, because `wp-env` uses the folder name as the plugin folder name.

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
| `tests/` | PHPUnit tests |
| `tools/wp-env/` | Local development helpers for `wp-env`. Not part of the plugin release. |

## Translations

After you change a translatable string, regenerate the POT file:

```sh
npm run cli -- i18n make-pot wp-content/plugins/resource-hints wp-content/plugins/resource-hints/languages/resource-hints.pot --domain=resource-hints --exclude=node_modules,vendor,tests,tools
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

The PHPUnit tests run inside the `wp-env` site, which includes the WordPress test library. They use separate `wptests_` database tables, so they do not change the site's content.

```sh
npm start
npm run test:php   # or: composer test
```

GitHub Actions runs the tests on every pull request.

## Plugin Check

GitHub Actions builds the plugin zip with `wp dist-archive` and runs [Plugin Check](https://wordpress.org/plugins/plugin-check/) on it, on every pull request. `.distignore` lists the development files that the zip leaves out. When you add a development file or folder, add it to `.distignore` too.
