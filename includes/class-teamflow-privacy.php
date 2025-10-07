<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class TeamFlow_Privacy {
    public static function init() {
        add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
        add_filter( 'wp_privacy_personal_data_erasers',   array( __CLASS__, 'register_eraser' ) );
    }
    public static function register_exporter( $exporters ) {
        $exporters['teamflow'] = array(
            'exporter_friendly_name' => __( 'TeamFlow Data', 'teamflow' ),
            'callback'               => array( __CLASS__, 'exporter' ),
        );
        return $exporters;
    }
    public static function exporter( $email_address, $page = 1 ) {
        $user = get_user_by( 'email', $email_address );
        if ( ! $user ) { return array( 'data' => array(), 'done' => true ); }
        global $wpdb;
        $items = array();
        $time_table = $wpdb->prefix . 'teamflow_time_entries';
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $time_table ) ) === $time_table ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT start_time, end_time, project_id, notes FROM {$time_table} WHERE user_id = %d ORDER BY id DESC LIMIT 1000",
                    $user->ID
                ),
                ARRAY_A
            );
            foreach ( (array) $rows as $r ) {
                $items[] = array(
                    'group_id'    => 'teamflow-time',
                    'group_label' => __( 'TeamFlow - Time Entries', 'teamflow' ),
                    'item_id'     => 'teamflow-time-' . md5( serialize( $r ) ),
                    'data'        => array(
                        array( 'name' => __( 'Start', 'teamflow' ),   'value' => $r['start_time'] ),
                        array( 'name' => __( 'End', 'teamflow' ),     'value' => $r['end_time'] ),
                        array( 'name' => __( 'Project', 'teamflow' ), 'value' => $r['project_id'] ),
                        array( 'name' => __( 'Notes', 'teamflow' ),   'value' => $r['notes'] ),
                    ),
                );
            }
        }
        return array( 'data' => $items, 'done' => true );
    }
    public static function register_eraser( $erasers ) {
        $erasers['teamflow'] = array(
            'eraser_friendly_name' => __( 'TeamFlow Data', 'teamflow' ),
            'callback'             => array( __CLASS__, 'eraser' ),
        );
        return $erasers;
    }
    public static function eraser( $email_address, $page = 1 ) {
        return array(
            'items_removed'  => false,
            'items_retained' => true,
            'messages'       => array( __( 'TeamFlow retains data per your configured retention policy.', 'teamflow' ) ),
            'done'           => true,
        );
    }
}
