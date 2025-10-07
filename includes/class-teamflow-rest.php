<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class TeamFlow_REST {
    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
    }
    public static function register_routes() {
        register_rest_route(
            'teamflow/v1',
            '/timesheets',
            array(
                'methods'             => 'GET',
                'callback'            => array( __CLASS__, 'get_timesheets' ),
                'permission_callback' => function () {
                    return current_user_can( 'view_timesheets' ) || current_user_can( 'view_own_stats' );
                },
                'args'                => array(
                    'user_id' => array( 'validate_callback' => 'absint' ),
                    'limit'   => array( 'validate_callback' => 'absint', 'default' => 20 ),
                    'offset'  => array( 'validate_callback' => 'absint', 'default' => 0 ),
                ),
            )
        );
    }
    public static function get_timesheets( \WP_REST_Request $req ) {
        global $wpdb;
        $requested_user_id = $req->get_param( 'user_id' );
        $user_id           = $requested_user_id ? absint( $requested_user_id ) : get_current_user_id();
        $limit             = max( 1, min( 100, (int) $req->get_param( 'limit' ) ) );
        $offset            = max( 0, (int) $req->get_param( 'offset' ) );
        if ( $user_id !== get_current_user_id() && ! current_user_can( 'view_timesheets' ) ) {
            return new \WP_Error( 'forbidden', __( 'Not allowed', 'teamflow' ), array( 'status' => 403 ) );
        }
        $table = $wpdb->prefix . 'teamflow_time_entries';
        $rows  = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, user_id, start_time, end_time, project_id, notes
                 FROM {$table}
                 WHERE user_id = %d
                 ORDER BY id DESC
                 LIMIT %d OFFSET %d",
                $user_id, $limit, $offset
            ),
            ARRAY_A
        );
        return rest_ensure_response( array( 'items' => (array) $rows, 'limit' => $limit, 'offset' => $offset ) );
    }
}
