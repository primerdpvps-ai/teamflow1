<?php
/**
 * TeamFlow AJAX Handler - SECURE VERSION
 * Path: includes/class-teamflow-ajax.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TeamFlow_AJAX {
    
    public function __construct() {
        // Timer actions
        add_action('wp_ajax_teamflow_start_timer', array($this, 'start_timer'));
        add_action('wp_ajax_teamflow_pause_timer', array($this, 'pause_timer'));
        add_action('wp_ajax_teamflow_stop_timer', array($this, 'stop_timer'));
        add_action('wp_ajax_teamflow_update_activity', array($this, 'update_activity'));
        
        // Screenshot actions
        add_action('wp_ajax_teamflow_upload_screenshot', array($this, 'upload_screenshot'));
        add_action('wp_ajax_teamflow_get_screenshots', array($this, 'get_screenshots'));
        
        // Data retrieval actions
        add_action('wp_ajax_teamflow_get_team_data', array($this, 'get_team_data'));
        add_action('wp_ajax_teamflow_get_user_stats', array($this, 'get_user_stats'));
        add_action('wp_ajax_teamflow_get_timesheets', array($this, 'get_timesheets'));
        add_action('wp_ajax_teamflow_get_payroll', array($this, 'get_payroll'));
        
        // Settings actions
        add_action('wp_ajax_teamflow_save_settings', array($this, 'save_settings'));
        add_action('wp_ajax_teamflow_get_projects', array($this, 'get_projects'));
    }
    
    private function verify_nonce() {
        if (!check_ajax_referer('teamflow_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Invalid security token', 'teamflow')));
            exit;
        }
        return true;
    }
    
    public function start_timer() {
        $this->verify_nonce();
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('User not logged in', 'teamflow')));
        }
        
        // Check capability
        if (!current_user_can('track_time')) {
            wp_send_json_error(array('message' => __('Permission denied', 'teamflow')));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'teamflow_time_entries';
        
        // Check for existing active timer with FOR UPDATE lock
        $wpdb->query('START TRANSACTION');
        
        $active_timer = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d AND status IN ('active', 'paused') ORDER BY id DESC LIMIT 1 FOR UPDATE",
            $user_id
        ));
        
        if ($active_timer) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(array(
                'message' => __('Timer already running', 'teamflow'), 
                'entry_id' => $active_timer->id
            ));
        }
        
        // Sanitize and validate input
        $project_id = isset($_POST['project_id']) ? intval($_POST['project_id']) : null;
        $task_name = isset($_POST['task_name']) ? sanitize_text_field(trim($_POST['task_name'])) : '';
        
        if (empty($task_name)) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(array('message' => __('Task name is required', 'teamflow')));
        }
        
        if (strlen($task_name) > 255) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(array('message' => __('Task name too long (max 255 characters)', 'teamflow')));
        }
        
        // Validate project exists if provided
        if ($project_id) {
            $project_table = $wpdb->prefix . 'teamflow_projects';
            $project_exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $project_table WHERE id = %d AND status = 'active'",
                $project_id
            ));
            
            if (!$project_exists) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error(array('message' => __('Invalid project', 'teamflow')));
            }
        }
        
        $entry_id = TeamFlow_Database::insert_time_entry(array(
            'user_id' => $user_id,
            'project_id' => $project_id,
            'task_name' => $task_name,
            'start_time' => current_time('mysql'),
            'status' => 'active',
        ));
        
        if ($entry_id) {
            $wpdb->query('COMMIT');
            
            // Clear cache
            wp_cache_delete("teamflow_stats_{$user_id}_today", 'teamflow');
            
            wp_send_json_success(array(
                'message' => __('Timer started', 'teamflow'),
                'entry_id' => $entry_id,
                'start_time' => current_time('mysql'),
            ));
        } else {
            $wpdb->query('ROLLBACK');
            TeamFlow_Logger::error("Failed to start timer for user $user_id: " . $wpdb->last_error);
            wp_send_json_error(array('message' => __('Failed to start timer', 'teamflow')));
        }
    }
    
    // ... (other methods remain the same with proper escaping and validation)
    
    public function get_timesheets() {
        $this->verify_nonce();
        
        if (!current_user_can('view_timesheets')) {
            wp_send_json_error(array('message' => __('Permission denied', 'teamflow')));
        }
        
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : null;
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : null;
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : null;
        
        $entries = TeamFlow_Database::get_time_entries(array(
            'user_id' => $user_id,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'limit' => 100,
        ));
        
        $formatted_entries = array();
        foreach ($entries as $entry) {
            $user = get_userdata($entry->user_id);
            $project = $entry->project_id ? TeamFlow_Database::get_project_name($entry->project_id) : __('No Project', 'teamflow');
            
            $formatted_entries[] = array(
                'id' => absint($entry->id),
                'user_name' => $user ? esc_html($user->display_name) : __('Unknown', 'teamflow'),
                'project' => esc_html($project),
                'task' => esc_html($entry->task_name),
                'start_time' => esc_html($entry->start_time),
                'hours' => round($entry->elapsed_seconds / 3600, 2),
                'activity' => absint($entry->activity_level),
                'idle_minutes' => round($entry->idle_seconds / 60, 1),
                'status' => esc_html($entry->status),
            );
        }
        
        wp_send_json_success(array('entries' => $formatted_entries));
    }
}