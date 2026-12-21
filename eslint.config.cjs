/**
 * ESLint configuration. It uses the WordPress coding standards for JavaScript.
 */
const wpPlugin = require( '@wordpress/eslint-plugin' );

module.exports = [
	{
		ignores: [ 'node_modules/**', 'vendor/**' ],
	},
	...wpPlugin.configs.recommended,
	{
		files: [ 'admin/js/**/*.js' ],
		languageOptions: {
			globals: {
				jQuery: 'readonly',
				// Added by wp_localize_script() in Resource_Hints_Admin::enqueue_scripts().
				resourceHintsAdmin: 'readonly',
			},
		},
	},
];
