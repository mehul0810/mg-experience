<?php
/**
 * REST API privacy controls.
 *
 * @package MG_Experience
 * @since   0.1.0
 */

namespace MG\Experience\Includes;

// Bail out if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prevents public enumeration of WordPress users through the REST API.
 */
class RestApiPrivacy {

	/**
	 * Connect privacy controls to WordPress.
	 */
	public function __construct() {
		add_filter( 'rest_pre_dispatch', array( $this, 'restrict_user_routes' ), 10, 3 );
	}

	/**
	 * Require user-listing capability for core REST user routes.
	 *
	 * Authenticated administrators retain access for legitimate integrations.
	 *
	 * @param mixed            $response Existing REST response, if any.
	 * @param \WP_REST_Server  $server   REST server instance.
	 * @param \WP_REST_Request $request  Current REST request.
	 * @return mixed|\WP_Error
	 */
	public function restrict_user_routes( $response, $server, $request ) {
		$route = $request->get_route();

		if ( ! preg_match( '#^/wp/v2/users(?:/|$)#', $route ) ) {
			return $response;
		}

		if ( current_user_can( 'list_users' ) ) {
			return $response;
		}

		return new \WP_Error(
			'rest_user_access_forbidden',
			__( 'You are not allowed to access users through the REST API.', 'mg-experience' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
