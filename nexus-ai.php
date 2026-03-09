<?php
/**
 * Plugin Name:       Nexus AI
 * Description:       Professional AI Support System with Context Memory, Lead Capture, and Customizable Themes.
 * Version:           1.2.0
 * Author:            Muhammad Murtaza
 * Text Domain:       nexus-ai
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Define Plugin Constants
 */
define( 'NEXUS_AI_VERSION', '1.0.0' );
define( 'NEXUS_AI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEXUS_AI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
class Nexus_AI {

    /**
     * Initialize the plugin and load dependencies.
     */
    public function __construct() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        // Database Handler
        require_once NEXUS_AI_PLUGIN_DIR . 'includes/class-nexus-db.php';
        
        // Admin Dashboard & Settings
        require_once NEXUS_AI_PLUGIN_DIR . 'admin/class-nexus-admin.php';
        
        // Public/Frontend Features & AJAX
        require_once NEXUS_AI_PLUGIN_DIR . 'public/class-nexus-public.php';
    }

    /**
     * Register all of the hooks related to the admin area functionality.
     */
    private function define_admin_hooks() {
        $plugin_admin = new Nexus_AI_Admin();
        add_action( 'admin_menu', array( $plugin_admin, 'add_plugin_admin_menu' ) );
        add_action( 'admin_init', array( $plugin_admin, 'register_settings' ) );
        
        // We will process the settings form saves safely here to avoid the overwrite bug
        add_action( 'admin_post_nexus_save_settings', array( $plugin_admin, 'save_settings' ) );
    }

    /**
     * Register all of the hooks related to the public-facing functionality.
     */
    private function define_public_hooks() {
        $plugin_public = new Nexus_AI_Public();
        add_action( 'wp_enqueue_scripts', array( $plugin_public, 'enqueue_scripts' ) );
        add_action( 'wp_footer', array( $plugin_public, 'render_chat_widget' ) );
        
        // AJAX Hooks for logged in and guest users
        add_action( 'wp_ajax_nexus_get_history', array( $plugin_public, 'get_chat_history' ) );
add_action( 'wp_ajax_nopriv_nexus_get_history', array( $plugin_public, 'get_chat_history' ) );
    }

    /**
     * Run the plugin.
     */
    public function run() {
        // Initialization can be expanded here if needed
    }
}

/**
 * Plugin Activation Hook
 */
register_activation_hook( __FILE__, 'nexus_ai_activate' );
function nexus_ai_activate() {
    require_once NEXUS_AI_PLUGIN_DIR . 'includes/class-nexus-db.php';
    Nexus_AI_DB::create_tables();
}

/**
 * Begins execution of the plugin.
 */
function run_nexus_ai() {
    $plugin = new Nexus_AI();
    $plugin->run();
}
run_nexus_ai();