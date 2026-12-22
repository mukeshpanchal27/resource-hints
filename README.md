# Resource Hints

A WordPress plugin that adds `dns-prefetch`, `preconnect`, `prefetch` and `preload` resource hints from an admin screen.

- It prints the hints through the core `wp_resource_hints` and `wp_preload_resources` filters.
- It scans the front page and suggests origins to preconnect to.
- It has settings for the Speculative Loading feature of WordPress core.

See [`readme.txt`](readme.txt) for the user documentation. AI coding agents should read [`AGENTS.md`](AGENTS.md).

## Requirements

- WordPress 7.0 or later
- PHP 7.4 or later

## Local development

The repository includes a [`wp-env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) setup. You need [Docker](https://www.docker.com/), Node.js 24.18 or later (see `.nvmrc`) and Composer.

```sh
nvm use          # optional: switch to the Node.js version in .nvmrc
npm install      # installs the pinned @wordpress/env version
composer install # installs PHPCS and PHPUnit
npm start        # starts WordPress at http://localhost:8888
```

Log in at http://localhost:8888/wp-admin with the user `admin` and the password `password`, then open **Settings > Resource Hints**.

| Command | What it does |
|---|---|
| `npm start` | Starts the site. Add `-- --update` after changing `.wp-env.json`. |
| `npm stop` | Stops the site. |
| `npm run cli -- <command>` | Runs a WP-CLI command, for example `npm run cli -- plugin list`. |
| `npm run test:php` | Runs the PHPUnit tests. |
| `npm run wp-env -- destroy` | Deletes the site and its data. |

`.wp-env.json` runs the latest WordPress with the plugin from this folder. The npm scripts assume this repository's folder is named `resource-hints`, because `wp-env` uses the folder name as the plugin folder name.

## Code structure

| Path | Purpose |
|---|---|
| `resource-hints.php` | Plugin header, constants and bootstrap |
| `includes/class-resource-hints.php` | Registers all hooks |
| `includes/class-resource-hints-repository.php` | Reads and writes hints in the `resource_hints` option |
| `includes/class-resource-hints-speculation.php` | Speculative Loading settings |
| `includes/class-resource-hints-scanner.php` | Front-page scan and preconnect suggestions |
| `admin/` | Admin screen and its AJAX actions. Each JavaScript and CSS file has a `.min` copy that `npm run build` makes. |
| `public/class-resource-hints-public.php` | Adds hints to the `wp_resource_hints` and `wp_preload_resources` filters |
| `uninstall.php` | Deletes plugin data |
| `tests/` | PHPUnit tests |
| `.wordpress-org/` | Icon, banner and screenshots for the WordPress.org plugin page. `icon.svg` is the source of the icon PNG files. `screenshot-1.png` matches caption 1 in `readme.txt`. Not part of the plugin zip. |

## Translations

The plugin uses the `resource-hints` text domain. The plugin ships no translation files. translate.wordpress.org reads the strings from the code and builds the language packs.

## Coding standards

The plugin follows the WordPress Coding Standards. Install the tools once, then run the checks:

```sh
composer install
composer lint     # report problems
composer format   # fix the problems that can be fixed automatically
```

The JavaScript follows the WordPress JavaScript Coding Standards, through ESLint and `@wordpress/eslint-plugin`. The settings are in `eslint.config.cjs`.

```sh
npm install
npm run lint:js     # report problems
npm run format:js   # fix the problems that can be fixed automatically
```

GitHub Actions runs `composer lint` and `npm run lint:js` on every pull request.

## Minified assets

The admin screen loads `admin/js/resource-hints-admin.min.js` and `admin/css/resource-hints-admin.min.css`. With `SCRIPT_DEBUG` on, it loads the readable source files instead. The local `wp-env` site has `SCRIPT_DEBUG` on.

Edit only the source files. Then rebuild the `.min` files and commit them with your change:

```sh
npm run build
```

The plugin zip contains both the source files and the `.min` files. A GitHub Actions check fails when a `.min` file does not match its source.

## Plugin zip

Build the zip for WordPress.org with one command. The site must be running, because the command uses WP-CLI inside `wp-env`:

```sh
npm start
npm run zip
```

The command runs `npm run build` first, then writes `build/resource-hints.zip`. Each run replaces the old zip. `.distignore` lists the development files that stay out of the zip. Git ignores the `build/` folder.

The Plugin Check workflow builds the zip the same way, and checks the files inside it.

## Release to WordPress.org

The "Deploy to WordPress.org" workflow copies the plugin to the WordPress.org SVN repository. It uses `.distignore` for the plugin files and `.wordpress-org/` for the icon, banners and screenshots.

One-time setup, after WordPress.org approves the plugin:

1. Create an SVN password in your WordPress.org profile, under **Account & Security**.
2. Add the repository secrets `SVN_USERNAME` and `SVN_PASSWORD` in **Settings > Secrets and variables > Actions**.

For each release:

1. In a pull request, set the new version in three places: the `Version:` header and `RESOURCE_HINTS_VERSION` in `resource-hints.php`, and `Stable tag:` in `readme.txt`. Add a changelog entry, and update `Tested up to:` if needed. Merge the pull request.
2. Open **Actions > Deploy to WordPress.org > Run workflow** on `trunk`. Enter the version, for example `1.0.0`.
3. To check the run first, tick **Debug mode**. The workflow then builds the SVN commit without sending it.

The workflow stops when the version you enter does not match all three places. It also does nothing when SVN already has that version, so it cannot update only the readme or the assets. Release a new version for those changes.

## Tests

The PHPUnit tests run inside the `wp-env` site, which includes the WordPress test library. They use separate `wptests_` database tables, so they do not change the site's content.

```sh
npm start
npm run test:php   # or: composer test
```

GitHub Actions runs the tests on every pull request.

## Plugin Check

GitHub Actions builds the plugin zip with `wp dist-archive` and runs [Plugin Check](https://wordpress.org/plugins/plugin-check/) on it, on every pull request. `.distignore` lists the development files that the zip leaves out. When you add a development file or folder, add it to `.distignore` too.

## Spelling

GitHub Actions runs [typos](https://github.com/crate-ci/typos) on every pull request. To run it locally, install `typos` (for example `brew install typos-cli`), then run `typos` in the repository folder. If it flags a word that is correct, add the word to a `_typos.toml` file, as the [typos documentation](https://github.com/crate-ci/typos/blob/master/docs/reference.md) describes.
