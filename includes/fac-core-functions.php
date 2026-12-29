<?php
/**
 * The Core Functions
 *
 * General core functions available on both the front-end and admin.
 *
 * @package Fathom_Analytics_Conversions\Functions
 * @version 1.0.9
 */

defined( 'ABSPATH' ) || exit;

global $fac4wp_default_options;

$fac4wp_default_options = array(
	FAC4WP_OPTION_API_KEY_CODE           => '',
	FAC_OPTION_INSTALLED_TC              => '',
	FAC4WP_OPTION_INTEGRATE_WPCF7        => false,
	FAC4WP_OPTION_INTEGRATE_WPFORMS      => false,
	FAC4WP_OPTION_INTEGRATE_GRAVIRYFORMS => false,
	FAC4WP_OPTION_INTEGRATE_FLUENTFORMS  => false,
	FAC4WP_OPTION_INTEGRATE_NINJAFORMS   => false,
	FAC4WP_OPTION_INTEGRATE_WOOCOMMERCE  => false,
	FAC4WP_OPTION_INTEGRATE_EDD          => false,
	'integrate-wp-login'                 => false,
	'integrate-wp-registration'          => false,
	'integrate-wp-lost-password'         => false,
	'fac_delete_data_on_uninstall'       => false,
);
$fac4wp_default_options = apply_filters( 'fac4wp_global_default_options', $fac4wp_default_options );

if ( ! function_exists( 'fac_fathom_get_excluded_roles' ) ) {
	/**
	 * Get the user roles excluded from tracking.
	 *
	 * @return array
	 */
	function fac_fathom_get_excluded_roles() {
		$excluded_roles = get_option( 'fathom_exclude_roles', array() );

		if ( ! is_array( $excluded_roles ) ) {
			$excluded_roles = array();
		}

		return $excluded_roles;
	}
}

if ( ! function_exists( 'fac_fathom_is_excluded_from_tracking' ) ) {
	/**
	 * Check whether the current user is excluded from tracking.
	 *
	 * @return bool
	 */
	function fac_fathom_is_excluded_from_tracking() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user = wp_get_current_user();

		return (bool) array_intersect( fac_fathom_get_excluded_roles(), $user->roles );
	}
}

/**
 * Get the plugin options merged with their defaults.
 *
 * @param bool $force Whether to bypass the cached options.
 *
 * @return array
 */
function fac4wp_reload_options( $force = false ) {
	global $fac4wp_default_options;
	static $cached_options = null;

	if ( null !== $cached_options && ! $force ) {
		return $cached_options;
	}

	$stored_options = (array) get_option( FAC4WP_OPTIONS );
	if ( ! is_array( $fac4wp_default_options ) ) {
		$fac4wp_default_options = array();
	}

	$return_options = array_merge( $fac4wp_default_options, $stored_options );

	// fathom analytics options.
	$fac_fathom_options = array(
		FAC_OPTION_SITE_ID               => fac_fathom_get_site_id(),
		'fac_fathom_analytics_is_active' => fac_fathom_analytics_is_active(),
	);
	$return_options     = array_merge( $return_options, $fac_fathom_options );

	$cached_options = apply_filters( 'fac4wp_global_reload_options', $return_options );

	return $cached_options;
}

// Backward compatibility: keep global populated for external code.
global $fac4wp_options;
$fac4wp_options = fac4wp_reload_options();

/**
 * Get the site ID from Fathom Analytics.
 *
 * @return string
 */
function fac_fathom_get_site_id() {
	$fac_options = (array) get_option( FAC4WP_OPTIONS );
	if ( ! empty( $fac_options[ FAC_OPTION_INSTALLED_TC ] ) ) {
		return $fac_options[ FAC_OPTION_SITE_ID ];
	} else { // If not 'installed tracking code elsewhere', get site id from FA plugin.
		return get_option( 'fathom_site_id', '' );
	}
}

/**
 * Check whether the Fathom Analytics plugin is active.
 *
 * @return bool
 */
function fac_fathom_analytics_is_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( 'fathom-analytics/fathom-analytics.php' );
}

/**
 * Check the API key.
 *
 * @return array|string
 */
function fac_api_key() {
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	if ( empty( $_site_id ) ) {
		return '';
	}
	$url    = 'https://api.usefathom.com/v1/sites/' . $_site_id;
	$result = fac_fathom_api( $url );

	return $result;
}

// array_map recursive.
if ( ! function_exists( 'fac_array_map_recursive' ) ) {
	/**
	 * Apply a callback to every value of a nested array.
	 *
	 * @param callable $callback The callback to apply.
	 * @param array    $array The array to walk.
	 *
	 * @return array
	 */
	function fac_array_map_recursive( $callback, $array ) {
		$func = function ( $item ) use ( &$func, &$callback ) {
			return is_array( $item ) ? array_map( $func, $item ) : call_user_func( $callback, $item );
		};

		return array_map( $func, $array );
	}
}

/**
 * Get the Fathom events.
 *
 * @return array|string
 */
function fac_get_fathom_events() {
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	if ( empty( $_site_id ) ) {
		return '';
	}
	$url    = 'https://api.usefathom.com/v1/sites/' . $_site_id . '/events';
	$result = fac_fathom_api( $url );

	return $result;
}

/**
 * Get a Fathom event.
 *
 * @param string $id The event ID.
 *
 * @return array
 */
function fac_get_fathom_event( $id ) {
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	$return   = array();
	if ( empty( $_site_id ) ) {
		return array();
	}
	$url    = 'https://api.usefathom.com/v1/sites/' . $_site_id . '/events/' . $id;
	$return = fac_fathom_api( $url );

	return $return;
}

/**
 * Create a new Fathom event.
 *
 * @param string $name The event name.
 *
 * @return array
 */
function fac_create_fathom_event( $name ) {
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	$return   = array();
	if ( empty( $_site_id ) ) {
		return array();
	}
	$url  = 'https://api.usefathom.com/v1/sites/' . $_site_id . '/events';
	$body   = array( 'name' => $name );
	$return = fac_save_fathom_api( $url, $body );

	return $return;
}

/**
 * Add new fathom event
 *
 * @param string $name Event name.
 */
function fac_add_new_fathom_event( $name ) {
	$event_id = '';
	if ( empty( $name ) ) {
		return $event_id;
	}
	$new_event = fac_create_fathom_event( $name );
	if ( isset( $new_event['error'] ) && empty( $new_event['error'] ) ) {
		$event_body = $new_event['body'];
		if ( fac_is_json( $event_body ) ) {
			$event_body = json_decode( $event_body );
			$event_id   = isset( $event_body->id ) ? $event_body->id : '';
		}
	}

	return $event_id;
}


/**
 * Update a Fathom event name.
 *
 * @param string $event_id The event ID.
 * @param string $name The new event name.
 *
 * @return array
 */
function fac_update_fathom_event( $event_id, $name ) {
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	$return   = array();
	if ( empty( $_site_id ) || empty( $event_id ) || empty( $name ) ) {
		return array();
	}
	$url  = 'https://api.usefathom.com/v1/sites/' . $_site_id . '/events/' . $event_id;
	$body   = array( 'name' => $name );
	$return = fac_save_fathom_api( $url, $body );

	return $return;
}

/**
 * Send a GET request to the Fathom API.
 *
 * @param string $url The API URL.
 *
 * @return array
 */
function fac_fathom_api( $url = '' ) {
	$return   = array();
	$_api_key = FAC_Options::get( FAC4WP_OPTION_API_KEY_CODE );
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	if ( empty( $url ) || empty( $_site_id ) || empty( $_api_key ) ) {
		return $return;
	}
	$wp_request_headers = array(
		'Authorization' => 'Bearer ' . $_api_key,
	);
	$request_args       = array(
		'headers' => $wp_request_headers,
	);
	$response           = wp_remote_get( $url, $request_args );
	if ( ! is_wp_error( $response ) ) {
		$response_code     = wp_remote_retrieve_response_code( $response );
		$response_message  = wp_remote_retrieve_response_message( $response );
		$result            = wp_remote_retrieve_body( $response );
		$return['code']    = $response_code;
		$return['message'] = $response_message;
		$return['body']    = $result;
		$error_msg         = '';
		if ( 200 !== $response_code ) {
			if ( ! empty( $result ) ) {
				$result = json_decode( $result, true );
				if ( isset( $result['error'] ) && ! empty( $result['error'] ) ) {
					$error_msg = $result['error'];
				}
			}
		} elseif ( strpos( $result, '<!DOCTYPE ' ) !== false ) {
				$error_msg      = __( 'ERROR: The API Key you have entered does not have access to this site.', 'fathom-analytics-conversions' );
				$return['body'] = 'html';
		}
		$return['error'] = $error_msg;
	}

	return $return;
}

/**
 * Send a POST request to the Fathom API.
 *
 * @param string       $url The API URL.
 * @param array|string $body The request body.
 *
 * @return array
 */
function fac_save_fathom_api( $url = '', $body = '' ) {
	$return   = array();
	$_api_key = FAC_Options::get( FAC4WP_OPTION_API_KEY_CODE );
	$_site_id = FAC_Options::get( FAC_OPTION_SITE_ID );
	if ( empty( $url ) || empty( $_site_id ) || empty( $_api_key ) ) {
		return $return;
	}
	$wp_request_headers = array(
		'Authorization' => 'Bearer ' . $_api_key,
	);
	$request_args       = array(
		'headers' => $wp_request_headers,
		'body'    => $body,
	);
	$response           = wp_remote_post( $url, $request_args );
	if ( ! is_wp_error( $response ) ) {
		$response_code     = wp_remote_retrieve_response_code( $response );
		$response_message  = wp_remote_retrieve_response_message( $response );
		$result            = wp_remote_retrieve_body( $response );
		$return['code']    = $response_code;
		$return['message'] = $response_message;
		$return['body']    = $result;
		$error_msg         = '';
		if ( 200 !== $response_code ) {
			if ( ! empty( $result ) ) {
				$result = json_decode( $result, true );
				if ( isset( $result['error'] ) && ! empty( $result['error'] ) ) {
					$error_msg = $result['error'];
				}
			}
		} elseif ( strpos( $result, '<!DOCTYPE ' ) !== false ) {
				$error_msg      = __( 'ERROR: The API Key you have entered does not have access to this site.', 'fathom-analytics-conversions' );
				$return['body'] = 'html';
		}
		$return['error'] = $error_msg;
	}

	return $return;
}

/**
 * Check whether a string is valid JSON.
 *
 * @param string $string The string to check.
 *
 * @return bool
 */
function fac_is_json( $string ) {
	json_decode( $string );

	return json_last_error() === JSON_ERROR_NONE;
}

/**
 * Check if Fathom Analytics is active.
 */
if ( ! function_exists( 'is_fac_fathom_analytic_active' ) ) {
	/**
	 * Check whether Fathom Analytics is active or its tracking code is installed elsewhere.
	 *
	 * @return bool
	 */
	function is_fac_fathom_analytic_active() {
		if ( FAC_Options::get( 'fac_fathom_analytics_is_active' ) || ! empty( FAC_Options::get( FAC_OPTION_INSTALLED_TC ) ) ) {
			return true;
		}

		return false;
	}
}

/**
 * Output a Fathom Analytics conversion event script on the frontend.
 *
 * Use this function (or the `fac_track_event` action) from your plugin
 * to fire a `fathom.trackEvent()` call on any page.
 *
 * Must be called during or before `wp_footer` output (e.g., inside a
 * `wp_footer` action callback).
 *
 * Example:
 *   add_action( 'wp_footer', function() {
 *       fac_track_conversion( 'Membership Signup', 2999 );
 *   });
 *
 * @since 1.2
 *
 * @param string $event_name The event name (matches the event in your Fathom dashboard).
 * @param int    $value      Optional. Event value in cents (e.g., 1999 = $19.99). Default 0.
 */
function fac_track_conversion( $event_name, $value = 0 ) {
	if ( empty( $event_name ) ) {
		return;
	}

	if ( ! function_exists( 'is_fac_fathom_analytic_active' ) || ! is_fac_fathom_analytic_active() ) {
		return;
	}

	if ( fac_fathom_is_excluded_from_tracking() ) {
		return;
	}

	$js = 'window.addEventListener("load", function() { window.fathom?.trackEvent?.('
		. wp_json_encode( $event_name );

	if ( $value > 0 ) {
		$js .= ', {_value: ' . intval( $value ) . '}';
	}

	$js .= '); });';

	wp_print_inline_script_tag(
		$js,
		array(
			'id'                      => 'fac-custom-' . sanitize_title( $event_name ),
			'data-cfasync'            => 'false',
			'data-pagespeed-no-defer' => true,
		)
	);
}

/**
 * Action hook for third-party plugins to fire a Fathom conversion.
 *
 * Usage:
 *   do_action( 'fac_track_event', 'My Event Name' );
 *   do_action( 'fac_track_event', 'My Event Name', 1999 );
 *
 * @since 1.2
 */
add_action( 'fac_track_event', 'fac_track_conversion', 10, 2 );
