<?php
/**
 * TeamFlow Debug Script
 * Place this in the plugin root and access via: /wp-admin/admin.php?page=teamflow_debug
 */

function teamflow_debug_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    echo '<div class="wrap"><h1>TeamFlow Debug Information</h1>';
    
    // Check if main plugin file is loaded
    if (!defined('TEAMFLOW_VERSION')) {
        echo '<div class="error"><p>TeamFlow main plugin not properly loaded.</p></div>';
    } else {
        echo '<div class="updated"><p>TeamFlow main plugin loaded. Version: ' . TEAMFLOW_VERSION . '</p></div>';
    }
    
    // Check database tables
    global $wpdb;
    $tables = [
        $wpdb->prefix . 'teamflow_time_entries',
        $wpdb->prefix . 'teamflow_projects',
        $wpdb->prefix . 'teamflow_tasks',
        $wpdb->prefix . 'teamflow_clients',
        $wpdb->prefix . 'teamflow_categories',
        $wpdb->prefix . 'teamflow_settings'
    ];
    
    echo '<h2>Database Tables</h2>';
    foreach ($tables as $table) {
        $exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
        $status = $exists ? '<span style="color:green">✓ Exists</span>' : '<span style="color:red">✗ Missing</span>';
        echo "<p>Table: $table - $status</p>";
    }
    
    // Check shortcodes
    echo '<h2>Registered Shortcodes</h2>';
    global $shortcode_tags;
    $teamflow_shortcodes = [
        'teamflow_timer',
        'teamflow_stats', 
        'teamflow_timesheet',
        'teamflow_dashboard'
    ];
    
    foreach ($teamflow_shortcodes as $shortcode) {
        $registered = isset($shortcode_tags[$shortcode]);
        $status = $registered ? '<span style="color:green">✓ Registered</span>' : '<span style="color:red">✗ Not Registered</span>';
        echo "<p>Shortcode: [$shortcode] - $status</p>";
    }
    
    // Check required files
    echo '<h2>Required Files</h2>';
    $files = [
        'teamflow.php',
        'includes/class-teamflow-shortcodes.php',
        'includes/class-teamflow-ajax.php',
        'includes/class-teamflow-admin.php',
        'includes/class-teamflow-database.php'
    ];
    
    foreach ($files as $file) {
        $path = plugin_dir_path(__FILE__) . $file;
        $exists = file_exists($path);
        $status = $exists ? '<span style="color:green">✓ Exists</span>' : '<span style="color:red">✗ Missing</span>';
        echo "<p>File: $file - $status</p>";
    }
    
    echo '</div>';
}

// Add debug page to admin
function teamflow_add_debug_page() {
    add_submenu_page(
        null, // hidden page
        'TeamFlow Debug',
        'TeamFlow Debug',
        'manage_options',
        'teamflow_debug',
        'teamflow_debug_page'
    );
}
add_action('admin_menu', 'teamflow_add_debug_page');