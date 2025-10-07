<?php
/**
 * TeamFlow Shortcodes - FIXED VERSION
 * Path: includes/class-teamflow-shortcodes.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TeamFlow_Shortcodes {
    
    public function __construct() {
        add_shortcode('teamflow_timer', array($this, 'timer_shortcode'));
        add_shortcode('teamflow_stats', array($this, 'stats_shortcode'));
        add_shortcode('teamflow_timesheet', array($this, 'timesheet_shortcode'));
        add_shortcode('teamflow_dashboard', array($this, 'dashboard_shortcode'));
    }
    
    /**
     * Timer Widget Shortcode
     * Usage: [teamflow_timer]
     */
    public function timer_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to use the timer.', 'teamflow') . '</p>';
        }
        
        if (!current_user_can('track_time')) {
            return '<p>' . __('You do not have permission to use the timer.', 'teamflow') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_projects' => 'yes',
            'show_stats' => 'yes',
        ), $atts);
        
        ob_start();
        ?>
        <div class="tf-timer-widget">
            <div class="tf-timer-header">
                <h3><i class="fas fa-clock"></i> <?php _e('Time Tracker', 'teamflow'); ?></h3>
            </div>
            <div class="tf-timer-body">
                <div class="tf-timer-display-container">
                    <div class="tf-timer-display">00:00:00</div>
                </div>
                <div class="tf-timer-controls">
                    <button class="tf-btn tf-btn-primary" id="tf-start-timer">
                        <i class="fas fa-play"></i> <?php _e('Start', 'teamflow'); ?>
                    </button>
                    <button class="tf-btn tf-btn-warning" id="tf-pause-timer" disabled>
                        <i class="fas fa-pause"></i> <?php _e('Pause', 'teamflow'); ?>
                    </button>
                    <button class="tf-btn tf-btn-danger" id="tf-stop-timer" disabled>
                        <i class="fas fa-stop"></i> <?php _e('Stop', 'teamflow'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Stats Shortcode
     * Usage: [teamflow_stats period="week"]
     */
    public function stats_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view stats.', 'teamflow') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'period' => 'week',
            'user_id' => get_current_user_id(),
        ), $atts);
        
        // Check permissions
        if ($atts['user_id'] != get_current_user_id() && !current_user_can('view_timesheets')) {
            return '<p>' . __('You do not have permission to view these stats.', 'teamflow') . '</p>';
        }
        
        $stats = TeamFlow_Database::get_user_stats($atts['user_id'], $atts['period']);
        
        if (!$stats) {
            return '<p>' . __('No stats available for this period.', 'teamflow') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="tf-stats-widget">
            <h3><?php printf(__('Your Stats (%s)', 'teamflow'), esc_html(ucfirst($atts['period']))); ?></h3>
            <div class="tf-stats-grid">
                <div class="tf-stat-box">
                    <span class="tf-stat-label"><?php _e('Total Hours', 'teamflow'); ?></span>
                    <span class="tf-stat-value"><?php echo round($stats->total_seconds / 3600, 1); ?>h</span>
                </div>
                <div class="tf-stat-box">
                    <span class="tf-stat-label"><?php _e('Activity Level', 'teamflow'); ?></span>
                    <span class="tf-stat-value"><?php echo round($stats->avg_activity); ?>%</span>
                </div>
                <div class="tf-stat-box">
                    <span class="tf-stat-label"><?php _e('Idle Time', 'teamflow'); ?></span>
                    <span class="tf-stat-value"><?php echo round($stats->total_idle / 60); ?>m</span>
                </div>
                <div class="tf-stat-box">
                    <span class="tf-stat-label"><?php _e('Sessions', 'teamflow'); ?></span>
                    <span class="tf-stat-value"><?php echo $stats->total_entries; ?></span>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Timesheet Shortcode
     * Usage: [teamflow_timesheet limit="10"]
     */
    public function timesheet_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view your timesheet.', 'teamflow') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'limit' => 10,
            'user_id' => get_current_user_id(),
        ), $atts);
        
        // Check permissions
        if ($atts['user_id'] != get_current_user_id() && !current_user_can('view_timesheets')) {
            return '<p>' . __('You do not have permission to view this timesheet.', 'teamflow') . '</p>';
        }
        
        $entries = TeamFlow_Database::get_time_entries(array(
            'user_id' => $atts['user_id'],
            'limit' => $atts['limit'],
        ));
        
        if (empty($entries)) {
            return '<p>' . __('No time entries found.', 'teamflow') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="tf-timesheet-widget">
            <h3><?php _e('Recent Time Entries', 'teamflow'); ?></h3>
            <table class="tf-timesheet-table">
                <thead>
                    <tr>
                        <th><?php _e('Date', 'teamflow'); ?></th>
                        <th><?php _e('Task', 'teamflow'); ?></th>
                        <th><?php _e('Duration', 'teamflow'); ?></th>
                        <th><?php _e('Activity', 'teamflow'); ?></th>
                        <th><?php _e('Status', 'teamflow'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry) : 
                        $hours = round($entry->elapsed_seconds / 3600, 2);
                        $date = date('M d, Y', strtotime($entry->start_time));
                    ?>
                    <tr>
                        <td><?php echo esc_html($date); ?></td>
                        <td><?php echo esc_html($entry->task_name); ?></td>
                        <td><?php echo esc_html($hours); ?>h</td>
                        <td>
                            <div class="tf-activity-indicator">
                                <div class="tf-activity-bar-small">
                                    <div class="tf-activity-fill-small" style="width: <?php echo $entry->activity_level; ?>%"></div>
                                </div>
                                <span><?php echo $entry->activity_level; ?>%</span>
                            </div>
                        </td>
                        <td><span class="tf-status-badge tf-status-<?php echo $entry->status; ?>"><?php echo ucfirst($entry->status); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Dashboard Shortcode
     * Usage: [teamflow_dashboard]
     */
    public function dashboard_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view the dashboard.', 'teamflow') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="tf-frontend-dashboard">
            <div class="tf-dashboard-header">
                <h2><?php _e('My Dashboard', 'teamflow'); ?></h2>
            </div>
            <div class="tf-dashboard-grid">
                <div class="tf-dashboard-section">
                    <h3><?php _e('Today\'s Summary', 'teamflow'); ?></h3>
                    <?php echo do_shortcode('[teamflow_stats period="today"]'); ?>
                </div>
                <div class="tf-dashboard-section">
                    <h3><?php _e('This Week', 'teamflow'); ?></h3>
                    <?php echo do_shortcode('[teamflow_stats period="week"]'); ?>
                </div>
                <div class="tf-dashboard-section tf-full-width">
                    <h3><?php _e('Recent Activity', 'teamflow'); ?></h3>
                    <?php echo do_shortcode('[teamflow_timesheet limit="5"]'); ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}