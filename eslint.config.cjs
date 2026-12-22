/**
 * ESLint configuration. It uses the WordPress coding standards for JavaScript.
 */
const wpPlugin = require( '@wordpress/eslint-plugin' );

module.exports = [
	{
		// Minified files are built from the source files by npm run build.
		ignores: [ 'node_modules/**', 'vendor/**', '**/*.min.js' ],
	},
	...wpPlugin.configs.recommended,
	{
		files: [ 'admin/js/**/*.js' ],
		languageOptions: {
			globals: {
				// Added by wp_localize_script() in Resource_Hints_Admin::enqueue_scripts().
				resourceHintsAdmin: 'readonly',
			},
		},
	},
];
