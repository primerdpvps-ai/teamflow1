<?php
/**
 * Plugin Name: TeamFlow - Team Monitoring System
 * Plugin URI: https://yoursite.com/teamflow
 * Description: Comprehensive team time tracking, monitoring, and payroll management system
 * Version: 1.1.0
 * Author: Your Name
 * Author URI: https://yoursite.com
 * License: GPL v2 or later
 * Text Domain: teamflow
 * Requires PHP: 7.4
 * Requires at least: 5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*--------------------------------------------------------------
>>>  CONSTANTS
--------------------------------------------------------------*/
define( 'TEAMFLOW_VERSION', '1.1.0' );
define( 'TEAMFLOW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TEAMFLOW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TEAMFLOW_DEBUG', defined( 'WP_DEBUG' ) && WP_DEBUG );

/*--------------------------------------------------------------
>>>  CORE INCLUDES
--------------------------------------------------------------*/
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-logger.php';
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-database.php';
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-timer.php';
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-monitoring.php';
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-payroll.php';
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-ajax.php';
require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-shortcodes.php';

/*--------------------------------------------------------------
>>>  NEW SECURITY / PRIVACY / REST
--------------------------------------------------------------*/
if ( file_exists( TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-privacy.php' ) ) {
    require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-privacy.php';
}
if ( file_exists( TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-rest.php' ) ) {
    require_once TEAMFLOW_PLUGIN_DIR . 'includes/class-teamflow-rest.php';
}

/**
 * Main plugin class
 */
class TeamFlow {
    private static $instance = null;

    public static function get_instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        /* Hooks */
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        add_action( 'plugins_loaded', array( $this, 'init' ) );
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

        // Cron: daily cleanup + screenshot cleanup
        if ( ! wp_next_scheduled( 'teamflow_daily_cleanup' ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'teamflow_daily_cleanup' );
        }
        if ( ! wp_next_scheduled( 'teamflow_cleanup_screenshots' ) ) {
            wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'twicedaily', 'teamflow_cleanup_screenshots' );
        }
        add_action( 'teamflow_daily_cleanup', array( $this, 'daily_cleanup' ) );
        add_action( 'teamflow_cleanup_screenshots', array( $this, 'cleanup_screenshots' ) );

        /* Components */
        new TeamFlow_Database();
        new TeamFlow_Timer();
        new TeamFlow_Monitoring();
        new TeamFlow_Payroll();
        new TeamFlow_AJAX();
        new TeamFlow_Shortcodes();

        if ( class_exists( 'TeamFlow_Privacy' ) ) {
            TeamFlow_Privacy::init();
        }
        if ( class_exists( 'TeamFlow_REST' ) ) {
            TeamFlow_REST::init();
        }

        TeamFlow_Logger::info( 'TeamFlow initialized successfully' );
    }

    /**  Initialize after plugins_loaded */
    public function init() {
        // load translations
        load_plugin_textdomain( 'teamflow', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        $this->add_custom_roles();
    }

    /**  Activation */
    public function activate() {
        TeamFlow_Logger::info( 'Activating TeamFlow plugin' );

        TeamFlow_Database::create_tables();
        $this->add_custom_roles();
        $this->set_default_options();

        if ( ! wp_next_scheduled( 'teamflow_daily_cleanup' ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'teamflow_daily_cleanup' );
        }
        if ( ! wp_next_scheduled( 'teamflow_cleanup_screenshots' ) ) {
            wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'twicedaily', 'teamflow_cleanup_screenshots' );
        }

        flush_rewrite_rules();
        TeamFlow_Logger::info( 'TeamFlow activated successfully' );
    }

    /**  Deactivation */
    public function deactivate() {
        wp_clear_scheduled_hook( 'teamflow_daily_cleanup' );
        wp_clear_scheduled_hook( 'teamflow_cleanup_screenshots' );
        flush_rewrite_rules();
        TeamFlow_Logger::info( 'TeamFlow deactivated' );
    }

    /**  Daily cleanup */
    public function daily_cleanup() {
        TeamFlow_Logger::info( 'Running daily cleanup' );
        if ( get_option( 'teamflow_auto_cleanup_entries', false ) ) {
            $days = get_option( 'teamflow_cleanup_days', 365 );
            TeamFlow_Database::cleanup_old_entries( $days );
        }
        wp_cache_flush();
    }

    /**  Cleanup screenshots (hook placeholder) */
    public function cleanup_screenshots() {
        TeamFlow_Logger::info( 'Running screenshot cleanup job' );
        // implement per-file deletion or archival if desired
    }

    /**  Roles */
    private function add_custom_roles() {
        remove_role( 'team_manager' );
        remove_role( 'team_member' );

        add_role( 'team_manager', __( 'Team Manager', 'teamflow' ), array(
            'read'              => true,
            'manage_team'       => true,
            'view_timesheets'   => true,
            'manage_payroll'    => true,
            'view_monitoring'   => true,
            'track_time'        => true,
            'view_own_stats'    => true,
        ) );

        add_role( 'team_member', __( 'Team Member', 'teamflow' ), array(
            'read'           => true,
            'track_time'     => true,
            'view_own_stats' => true,
        ) );

        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $admin->add_cap( 'manage_team' );
            $admin->add_cap( 'view_timesheets' );
            $admin->add_cap( 'manage_payroll' );
            $admin->add_cap( 'view_monitoring' );
            $admin->add_cap( 'track_time' );
            $admin->add_cap( 'view_own_stats' );
        }
    }

    /**  Default options */
    private function set_default_options() {
        $defaults = array(
            'teamflow_screenshot_interval'      => 5,
            'teamflow_screenshot_quality'       => 'high',
            'teamflow_recording_fps'            => 'ultra-low',
            'teamflow_inactivity_threshold'     => 60,
            'teamflow_session_type'             => 'daily',
            'teamflow_blur_sensitive'           => true,
            'teamflow_auto_resume'              => false,
            'teamflow_track_keyboard'           => true,
            'teamflow_track_mouse'              => true,
            'teamflow_track_apps'               => true,
            'teamflow_track_urls'               => false,
            'teamflow_pay_period'               => 'monthly',
            'teamflow_tax_rate'                 => 20,
            'teamflow_auto_overtime'            => true,
            'teamflow_low_activity_alerts'      => true,
            'teamflow_idle_notifications'       => true,
            'teamflow_daily_summary'            => true,
            'teamflow_payroll_reminders'        => true,
            'teamflow_screenshot_retention_days'=> 30,
            'teamflow_auto_cleanup_entries'     => false,
            'teamflow_cleanup_days'             => 365,
            'teamflow_log_activity_updates'     => false,
        );

        foreach ( $defaults as $key => $value ) {
            if ( get_option( $key ) === false ) {
                add_option( $key, $value );
            }
        }
    }

    /*--------------------------------------------------------------
    >>>  ADMIN MENU / ASSETS
    --------------------------------------------------------------*/
    public function add_admin_menu() {
        add_menu_page(
            __( 'TeamFlow', 'teamflow' ),
            __( 'TeamFlow', 'teamflow' ),
            'manage_team',
            'teamflow',
            array( $this, 'render_dashboard' ),
            'dashicons-chart-line',
            30
        );

        add_submenu_page( 'teamflow', __( 'Dashboard', 'teamflow' ), __( 'Dashboard', 'teamflow' ), 'manage_team', 'teamflow', array( $this, 'render_dashboard' ) );
        add_submenu_page( 'teamflow', __( 'Team Members', 'teamflow' ), __( 'Team', 'teamflow' ), 'manage_team', 'teamflow-team', array( $this, 'render_team' ) );
        add_submenu_page( 'teamflow', __( 'Timesheets', 'teamflow' ), __( 'Timesheets', 'teamflow' ), 'view_timesheets', 'teamflow-timesheets', array( $this, 'render_timesheets' ) );
        add_submenu_page( 'teamflow', __( 'Payroll', 'teamflow' ), __( 'Payroll', 'teamflow' ), 'manage_payroll', 'teamflow-payroll', array( $this, 'render_payroll' ) );
        add_submenu_page( 'teamflow', __( 'Monitoring', 'teamflow' ), __( 'Monitoring', 'teamflow' ), 'view_monitoring', 'teamflow-monitoring', array( $this, 'render_monitoring' ) );
        add_submenu_page( 'teamflow', __( 'Settings', 'teamflow' ), __( 'Settings', 'teamflow' ), 'manage_options', 'teamflow-settings', array( $this, 'render_settings' ) );

        add_submenu_page( null, __( 'My Time', 'teamflow' ), __( 'My Time', 'teamflow' ), 'track_time', 'teamflow-my-time', array( $this, 'render_my_time' ) );
        add_submenu_page( null, __( 'My Stats', 'teamflow' ), __( 'My Stats', 'teamflow' ), 'view_own_stats', 'teamflow-my-stats', array( $this, 'render_my_stats' ) );

        if ( TEAMFLOW_DEBUG && current_user_can( 'manage_options' ) ) {
            add_submenu_page( 'teamflow', __( 'Debug Log', 'teamflow' ), __( 'Debug Log', 'teamflow' ), 'manage_options', 'teamflow-debug', array( $this, 'render_debug_log' ) );
        }
    }

    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'teamflow' ) === false ) {
            return;
        }
        wp_enqueue_style( 'teamflow-admin', TEAMFLOW_PLUGIN_URL . 'assets/css/admin.css', array(), TEAMFLOW_VERSION );
        wp_enqueue_style( 'teamflow-icons', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0' );
        wp_enqueue_script( 'teamflow-admin', TEAMFLOW_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'wp-api' ), TEAMFLOW_VERSION, true );

        if ( in_array( $hook, array( 'toplevel_page_teamflow', 'teamflow_page_teamflow-my-stats' ), true ) ) {
            wp_enqueue_script( 'chart-js', 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js', array(), '4.4.0', true );
        }

        wp_localize_script( 'teamflow-admin', 'teamflow', array(
            'ajax_url'        => admin_url( 'admin-ajax.php' ),
            'nonce'           => wp_create_nonce( 'teamflow_nonce' ),
            'current_user_id' => get_current_user_id(),
            'is_admin'        => current_user_can( 'manage_team' ),
        ) );
    }

    public function enqueue_frontend_assets() {
        global $post;
        if ( is_a( $post, 'WP_Post' ) &&
            ( has_shortcode( $post->post_content, 'teamflow_timer' ) ||
              has_shortcode( $post->post_content, 'teamflow_dashboard' ) ||
              has_shortcode( $post->post_content, 'teamflow_stats' ) ||
              has_shortcode( $post->post_content, 'teamflow_timesheet' ) ) ) {

            wp_enqueue_style( 'teamflow-frontend', TEAMFLOW_PLUGIN_URL . 'assets/css/frontend.css', array(), TEAMFLOW_VERSION );
            wp_enqueue_style( 'teamflow-icons', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0' );
            wp_enqueue_script( 'teamflow-frontend', TEAMFLOW_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery' ), TEAMFLOW_VERSION, true );

            if ( has_shortcode( $post->post_content, 'teamflow_stats' ) || has_shortcode( $post->post_content, 'teamflow_dashboard' ) ) {
                wp_enqueue_script( 'chart-js', 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js', array(), '4.4.0', true );
            }

            wp_localize_script( 'teamflow-frontend', 'teamflow', array(
                'ajax_url'        => admin_url( 'admin-ajax.php' ),
                'nonce'           => wp_create_nonce( 'teamflow_nonce' ),
                'current_user_id' => get_current_user_id(),
            ) );
        }
    }

    /*--------------------------------------------------------------
    >>>  PAGE RENDERING
    --------------------------------------------------------------*/
    public function render_dashboard()    { $this->guard_cap( 'manage_team', 'dashboard' );      include TEAMFLOW_PLUGIN_DIR . 'templates/admin/dashboard.php'; }
    public function render_team()         { $this->guard_cap( 'manage_team', 'team' );           include TEAMFLOW_PLUGIN_DIR . 'templates/admin/team.php'; }
    public function render_timesheets()   { $this->guard_cap( 'view_timesheets', 'timesheets' ); include TEAMFLOW_PLUGIN_DIR . 'templates/admin/timesheets.php'; }
    public function render_payroll()      { $this->guard_cap( 'manage_payroll', 'payroll' );     include TEAMFLOW_PLUGIN_DIR . 'templates/admin/payroll.php'; }
    public function render_monitoring()   { $this->guard_cap( 'view_monitoring', 'monitoring' ); include TEAMFLOW_PLUGIN_DIR . 'templates/admin/monitoring.php'; }
    public function render_settings()     { $this->guard_cap( 'manage_options', 'settings' );    include TEAMFLOW_PLUGIN_DIR . 'templates/admin/settings.php'; }
    public function render_my_time()      { $this->guard_cap( 'track_time', 'my-time' );         include TEAMFLOW_PLUGIN_DIR . 'templates/employee/my-time.php'; }
    public function render_my_stats()     { $this->guard_cap( 'view_own_stats', 'my-stats' );    include TEAMFLOW_PLUGIN_DIR . 'templates/employee/my-stats.php'; }

    private function guard_cap( $cap, $label ) {
        if ( ! current_user_can( $cap ) ) {
            wp_die( __( 'You do not have permission to access this page.', 'teamflow' ) . ' (' . esc_html( $label ) . ')' );
        }
    }

    /** Debug log page */
    public function render_debug_log() {
        $this->guard_cap( 'manage_options', 'debug-log' );
        if ( isset( $_POST['clear_log'] ) && check_admin_referer( 'teamflow_clear_log' ) ) {
            TeamFlow_Logger::clear_log();
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Log cleared successfully', 'teamflow' ) . '</p></div>';
        }
        $log_content = TeamFlow_Logger::get_log( 500 );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'TeamFlow Debug Log', 'teamflow' ); ?></h1>

            <form method="post" style="margin:20px 0;">
                <?php wp_nonce_field( 'teamflow_clear_log' ); ?>
                <button type="submit" name="clear_log" class="button button-secondary">
                    <i class="fas fa-trash"></i> <?php esc_html_e( 'Clear Log', 'teamflow' ); ?>
                </button>
                <button type="button" onclick="location.reload();" class="button">
                    <i class="fas fa-sync"></i> <?php esc_html_e( 'Refresh', 'teamflow' ); ?>
                </button>
            </form>

            <div style="background:#1e1e1e;color:#d4d4d4;padding:20px;border-radius:8px;font-family:'Courier New',monospace;font-size:13px;max-height:600px;overflow-y:auto;">
                <pre style="margin:0;white-space:pre-wrap;word-wrap:break-word;"><?php echo esc_html( $log_content ); ?></pre>
            </div>

            <p style="margin-top:20px;color:#666;">
                <strong><?php esc_html_e( 'Note:', 'teamflow' ); ?></strong>
                <?php esc_html_e( 'Debug logging is enabled. To disable, set', 'teamflow' ); ?>
                <code>WP_DEBUG</code> <?php esc_html_e( 'to', 'teamflow' ); ?> <code>false</code>
                <?php esc_html_e( 'in wp-config.php.', 'teamflow' ); ?>
            </p>
        </div>
        <?php
    }
}

/*--------------------------------------------------------------
>>>  BOOTSTRAP
--------------------------------------------------------------*/
function teamflow_init() {
    return TeamFlow::get_instance();
}
add_action( 'plugins_loaded', 'teamflow_init' );
