<?php
/**
 * Settings for core Speculative Loading.
 *
 * @link       https://mukeshpanchal.com
 * @since      1.2.0
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/includes
 */

/**
 * Stores the Speculative Loading settings and applies them through the
 * wp_speculation_rules_configuration filter, which WordPress 6.8 added.
 *
 * @since      1.2.0
 * @package    Resource_Hints
 * @subpackage Resource_Hints/includes
 */
class Resource_Hints_Speculation {

	/**
	 * Name of the option that stores the settings.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	const OPTION = 'resource_hints_speculative_loading';

	/**
	 * Allowed mode settings. "default" keeps the core value, and "disabled" turns speculative loading off.
	 *
	 * @since 1.2.0
	 * @var string[]
	 */
	const MODES = array( 'default', 'prefetch', 'prerender', 'disabled' );

	/**
	 * Allowed eagerness settings. "default" keeps the core value.
	 *
	 * Core does not allow "immediate" for document-level rules, so it is not offered.
	 *
	 * @since 1.2.0
	 * @var string[]
	 */
	const EAGERNESS = array( 'default', 'conservative', 'moderate', 'eager' );

	/**
	 * Checks whether core Speculative Loading is available.
	 *
	 * @since 1.2.0
	 * @return bool Whether the site runs WordPress 6.8 or later.
	 */
	public static function is_supported() {
		return function_exists( 'wp_get_speculation_rules_configuration' );
	}

	/**
	 * Checks whether the standalone Speculative Loading plugin is active.
	 *
	 * That plugin has its own settings, so this plugin does not apply its settings next to it.
	 *
	 * @since 1.2.0
	 * @return bool Whether the plugin is active.
	 */
	public static function is_standalone_plugin_active() {
		return defined( 'SPECULATION_RULES_VERSION' );
	}

	/**
	 * Returns the saved settings.
	 *
	 * @since 1.2.0
	 * @return array{mode: string, eagerness: string} The settings.
	 */
	public static function get_settings() {
		$settings = get_option( self::OPTION, array() );

		return self::sanitize( is_array( $settings ) ? $settings : array() );
	}

	/**
	 * Saves the settings.
	 *
	 * @since 1.2.0
	 * @param array $settings The settings, with mode and eagerness keys.
	 * @return array{mode: string, eagerness: string} The saved settings.
	 */
	public static function save_settings( array $settings ) {
		$settings = self::sanitize( $settings );
		update_option( self::OPTION, $settings, true );

		return $settings;
	}

	/**
	 * Replaces unknown values with "default".
	 *
	 * @since 1.2.0
	 * @param array $settings The settings.
	 * @return array{mode: string, eagerness: string} The settings.
	 */
	public static function sanitize( array $settings ) {
		$mode      = isset( $settings['mode'] ) ? (string) $settings['mode'] : 'default';
		$eagerness = isset( $settings['eagerness'] ) ? (string) $settings['eagerness'] : 'default';

		return array(
			'mode'      => in_array( $mode, self::MODES, true ) ? $mode : 'default',
			'eagerness' => in_array( $eagerness, self::EAGERNESS, true ) ? $eagerness : 'default',
		);
	}

	/**
	 * Applies the settings to the core configuration.
	 *
	 * Filters wp_speculation_rules_configuration. Core passes null for logged-in users and for
	 * sites without pretty permalinks. This method keeps that null, so it never turns
	 * speculative loading on where core turns it off.
	 *
	 * @since 1.2.0
	 * @param array|null $config The configuration, with mode and eagerness keys, or null.
	 * @return array|null The configuration, or null to turn speculative loading off.
	 */
	public static function filter_configuration( $config ) {
		if ( self::is_standalone_plugin_active() ) {
			return $config;
		}

		$settings = self::get_settings();

		if ( 'disabled' === $settings['mode'] ) {
			return null;
		}

		if ( ! is_array( $config ) ) {
			return $config;
		}

		if ( 'default' !== $settings['mode'] ) {
			$config['mode'] = $settings['mode'];
		}

		if ( 'default' !== $settings['eagerness'] ) {
			$config['eagerness'] = $settings['eagerness'];
		}

		return $config;
	}
}
