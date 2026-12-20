#!/bin/sh
# Runs PHPUnit from the plugin folder. Call it inside the wp-env tests container:
#   wp-env run tests-cli sh wp-content/plugins/resource-hints/bin/phpunit.sh
set -e
cd "$(dirname "$0")/.."
exec vendor/bin/phpunit "$@"
