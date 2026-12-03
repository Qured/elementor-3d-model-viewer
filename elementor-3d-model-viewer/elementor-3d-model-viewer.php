<?php
/**
 * Plugin Name: Elementor 3D Model Viewer
 * Description: Custom Elementor widget for displaying 3D models with lighting, integrated with ACF for per-post model configuration
 * Version: 1.0.1
 * Author: Johan Snöborgs
 * Text Domain: elementor-3d-model
 * Elementor tested up to: 4.4.2
 * Elementor Pro tested up to: 4.4.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

define( 'ELEMENTOR_3D_MODEL_VERSION', '1.0.1' );
define( 'ELEMENTOR_3D_MODEL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ELEMENTOR_3D_MODEL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Plugin file renamed to match folder for WP compatibility
define( 'ELEMENTOR_3D_MODEL_FILE', __FILE__ );

/**
 * Main Plugin Class
 */
class Elementor_3D_Model_Plugin {

    /**
     * Instance
     */
    private static $_instance = null;

    /**
     * Get Instance
     */
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action( 'plugins_loaded', [ $this, 'init' ] );
        add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );

        // Frontend scripts/styles - register on wp_enqueue_scripts for guaranteed availability
        add_action( 'wp_enqueue_scripts', [ $this, 'register_scripts' ], 20 );
        add_action( 'wp_enqueue_scripts', [ $this, 'register_styles' ], 20 );

        // Also register on Elementor hooks for editor
        add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
        add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'register_styles' ] );
        add_action( 'elementor/editor/after_register_scripts', [ $this, 'register_scripts' ] );
        add_action( 'elementor/editor/after_enqueue_styles', [ $this, 'register_styles' ] );

        // AJAX handlers - register early on init
        add_action( 'init', [ $this, 'register_ajax_handlers' ] );

        // ACF Integration
        if ( class_exists( 'ACF' ) ) {
            add_action( 'acf/init', [ $this, 'register_acf_fields' ] );
            // Dynamic tags disabled for Elementor 4.x compatibility - API changed significantly
            // add_filter( 'elementor/dynamic_tags/register_tags', [ $this, 'register_dynamic_tags' ] );
        }
    }

    /**
     * Register AJAX handlers (must be on init or earlier)
     */
    public function register_ajax_handlers() {
        add_action( 'wp_ajax_elementor_3d_model_save_camera', [ $this, 'ajax_save_camera_position' ] );
    }

    /**
     * Initialize Plugin
     */
    public function init() {
        // Check if Elementor is installed and activated
        if ( ! did_action( 'elementor/loaded' ) ) {
            add_action( 'admin_notices', [ $this, 'admin_notice_missing_elementor' ] );
            return;
        }

        // Check for minimum Elementor version
        if ( ! version_compare( ELEMENTOR_VERSION, '3.5.0', '>=' ) ) {
            add_action( 'admin_notices', [ $this, 'admin_notice_minimum_elementor_version' ] );
            return;
        }

        // Load translations
        load_plugin_textdomain( 'elementor-3d-model', false, basename( ELEMENTOR_3D_MODEL_PLUGIN_DIR ) . '/languages' );
    }

    /**
     * Admin notice for missing Elementor
     */
    public function admin_notice_missing_elementor() {
        echo '<div class="notice notice-warning is-dismissible"><p>';
        printf(
            esc_html__( '"%1$s" requires "%2$s" to be installed and activated.', 'elementor-3d-model' ),
            '<strong>Elementor 3D Model Viewer</strong>',
            '<strong>Elementor</strong>'
        );
        echo '</p></div>';
    }

    /**
     * Admin notice for minimum Elementor version
     */
    public function admin_notice_minimum_elementor_version() {
        echo '<div class="notice notice-warning is-dismissible"><p>';
        printf(
            esc_html__( '"%1$s" requires "%2$s" version 3.5.0 or greater.', 'elementor-3d-model' ),
            '<strong>Elementor 3D Model Viewer</strong>',
            '<strong>Elementor</strong>'
        );
        echo '</p></div>';
    }

    /**
     * Register Widgets
     */
    public function register_widgets( $widgets_manager ) {
        require_once ELEMENTOR_3D_MODEL_PLUGIN_DIR . 'widgets/class-3d-model-widget.php';
        $widgets_manager->register( new \Elementor_3D_Model_Widget() );
    }

    /**
     * Register Scripts
     * Using LOCAL Three.js UMD builds (v0.140.0 - last version with UMD loaders)
     */
    public function register_scripts() {
        $vendor_url = ELEMENTOR_3D_MODEL_PLUGIN_URL . 'assets/vendor/three/';

        // Three.js core - local UMD build
        wp_register_script(
            'three-js',
            $vendor_url . 'three.min.js',
            [],
            '0.140.0',
            true
        );

        // OrbitControls - local UMD build
        wp_register_script(
            'three-orbit-controls',
            $vendor_url . 'OrbitControls.js',
            [ 'three-js' ],
            '0.140.0',
            true
        );

        // GLTFLoader - local UMD build
        wp_register_script(
            'three-gltf-loader',
            $vendor_url . 'GLTFLoader.js',
            [ 'three-js' ],
            '0.140.0',
            true
        );

        // DRACOLoader - local UMD build
        wp_register_script(
            'three-draco-loader',
            $vendor_url . 'DRACOLoader.js',
            [ 'three-js' ],
            '0.140.0',
            true
        );

        // Main widget script
        wp_register_script(
            'elementor-3d-model-widget',
            ELEMENTOR_3D_MODEL_PLUGIN_URL . 'assets/js/3d-model-widget.js',
            [ 'three-js', 'three-orbit-controls', 'three-gltf-loader', 'three-draco-loader' ],
            ELEMENTOR_3D_MODEL_VERSION,
            true
        );

        // Localize script with plugin settings
        wp_localize_script( 'elementor-3d-model-widget', 'elementor3dModelConfig', [
            'pluginUrl'     => ELEMENTOR_3D_MODEL_PLUGIN_URL,
            'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'elementor_3d_model_nonce' ),
            'isAdmin'       => current_user_can( 'manage_options' ),
            'postId'        => get_the_ID(),
        ] );
    }

    /**
     * Register Styles
     */
    public function register_styles() {
        wp_register_style(
            'elementor-3d-model-widget',
            ELEMENTOR_3D_MODEL_PLUGIN_URL . 'assets/css/3d-model-widget.css',
            [],
            ELEMENTOR_3D_MODEL_VERSION
        );
    }

    /**
     * AJAX: Save Camera Position (Admin only)
     * Saves current camera position as default for this post/widget
     */
    public function ajax_save_camera_position() {
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'elementor_3d_model_nonce' ) ) {
            error_log( '3D Model Viewer: Invalid nonce in save_camera_position' );
            wp_send_json_error( [ 'message' => 'Invalid nonce', 'code' => 'invalid_nonce' ] );
        }

        // Check admin capability
        if ( ! current_user_can( 'manage_options' ) ) {
            error_log( '3D Model Viewer: Insufficient permissions in save_camera_position' );
            wp_send_json_error( [ 'message' => 'Insufficient permissions', 'code' => 'insufficient_permissions' ] );
        }

        $post_id = intval( $_POST['post_id'] ?? 0 );
        $widget_id = sanitize_text_field( $_POST['widget_id'] ?? '' );

        error_log( "3D Model Viewer: Saving camera for post_id=$post_id, widget_id=$widget_id" );

        if ( ! $post_id ) {
            error_log( '3D Model Viewer: Missing post ID' );
            wp_send_json_error( [ 'message' => 'Missing post ID', 'code' => 'missing_post_id' ] );
        }

        if ( ! $widget_id ) {
            error_log( '3D Model Viewer: Missing widget ID' );
            wp_send_json_error( [ 'message' => 'Missing widget ID', 'code' => 'missing_widget_id' ] );
        }

        // Get camera data
        $camera = [
            'x' => floatval( $_POST['camera_x'] ?? 5 ),
            'y' => floatval( $_POST['camera_y'] ?? 3 ),
            'z' => floatval( $_POST['camera_z'] ?? 5 ),
            'fov' => floatval( $_POST['camera_fov'] ?? 45 ),
        ];

        // Save to post meta with widget-specific key
        $meta_key = '_elementor_3d_model_camera_' . $widget_id;
        $result = update_post_meta( $post_id, $meta_key, $camera );

        if ( false === $result ) {
            // Meta doesn't exist, try add
            $result = add_post_meta( $post_id, $meta_key, $camera, true );
        }

        error_log( '3D Model Viewer: update_post_meta result: ' . ( $result ? 'success' : 'failed' ) );

        wp_send_json_success( [
            'message' => 'Camera position saved as default',
            'camera'  => $camera,
        ] );
    }

    /**
     * Register ACF Fields for 3D Model Post Type
     */
    public function register_acf_fields() {
        if ( function_exists( 'acf_add_local_field_group' ) ) {
            acf_add_local_field_group( [
                'key'                   => 'group_3d_model_settings',
                'title'                 => __( '3D Model Settings', 'elementor-3d-model' ),
                'fields'                => [
                    [
                        'key'               => 'field_3d_model_file',
                        'label'             => __( '3D Model File', 'elementor-3d-model' ),
                        'name'              => 'model_file',
                        'type'              => 'file',
                        'instructions'      => __( 'Upload a .glb or .gltf 3D model file', 'elementor-3d-model' ),
                        'required'          => 1,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'return_format'     => 'array',
                        'library'           => 'all',
                        'min_size'          => '',
                        'max_size'          => '',
                        'mime_types'        => 'glb,gltf',
                    ],
                    [
                        'key'               => 'field_3d_model_preview_image',
                        'label'             => __( 'Preview Image (Poster)', 'elementor-3d-model' ),
                        'name'              => 'preview_image',
                        'type'              => 'image',
                        'instructions'      => __( 'Image shown while model loads', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'return_format'     => 'array',
                        'preview_size'      => 'medium',
                        'library'           => 'all',
                        'min_width'         => '',
                        'min_height'        => '',
                        'min_size'          => '',
                        'max_width'         => '',
                        'max_height'        => '',
                        'max_size'          => '',
                        'mime_types'        => '',
                    ],
                    [
                        'key'               => 'field_3d_model_camera_position',
                        'label'             => __( 'Initial Camera Position', 'elementor-3d-model' ),
                        'name'              => 'camera_position',
                        'type'              => 'repeater',
                        'instructions'      => __( 'Set initial camera position (x, y, z)', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'layout'            => 'row',
                        'button_label'      => __( 'Add Position', 'elementor-3d-model' ),
                        'min'               => 1,
                        'max'               => 1,
                        'sub_fields'        => [
                            [
                                'key'      => 'field_3d_camera_x',
                                'label'    => __( 'X', 'elementor-3d-model' ),
                                'name'     => 'x',
                                'type'     => 'number',
                                'default_value' => 5,
                                'step'     => 0.1,
                            ],
                            [
                                'key'      => 'field_3d_camera_y',
                                'label'    => __( 'Y', 'elementor-3d-model' ),
                                'name'     => 'y',
                                'type'     => 'number',
                                'default_value' => 3,
                                'step'     => 0.1,
                            ],
                            [
                                'key'      => 'field_3d_camera_z',
                                'label'    => __( 'Z', 'elementor-3d-model' ),
                                'name'     => 'z',
                                'type'     => 'number',
                                'default_value' => 5,
                                'step'     => 0.1,
                            ],
                        ],
                    ],
                    [
                        'key'               => 'field_3d_model_lighting',
                        'label'             => __( 'Lighting Setup', 'elementor-3d-model' ),
                        'name'              => 'lighting',
                        'type'              => 'group',
                        'instructions'      => __( 'Configure scene lighting', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'layout'            => 'block',
                        'sub_fields'        => [
                            [
                                'key'      => 'field_3d_ambient_light',
                                'label'    => __( 'Ambient Light Color', 'elementor-3d-model' ),
                                'name'     => 'ambient_color',
                                'type'     => 'color_picker',
                                'default_value' => '#ffffff',
                            ],
                            [
                                'key'      => 'field_3d_ambient_intensity',
                                'label'    => __( 'Ambient Light Intensity', 'elementor-3d-model' ),
                                'name'     => 'ambient_intensity',
                                'type'     => 'number',
                                'default_value' => 0.5,
                                'step'     => 0.1,
                                'min'      => 0,
                                'max'      => 2,
                            ],
                            [
                                'key'      => 'field_3d_directional_light',
                                'label'    => __( 'Directional Light Color', 'elementor-3d-model' ),
                                'name'     => 'directional_color',
                                'type'     => 'color_picker',
                                'default_value' => '#ffffff',
                            ],
                            [
                                'key'      => 'field_3d_directional_intensity',
                                'label'    => __( 'Directional Light Intensity', 'elementor-3d-model' ),
                                'name'     => 'directional_intensity',
                                'type'     => 'number',
                                'default_value' => 1,
                                'step'     => 0.1,
                                'min'      => 0,
                                'max'      => 3,
                            ],
                            [
                                'key'      => 'field_3d_directional_position',
                                'label'    => __( 'Directional Light Position', 'elementor-3d-model' ),
                                'name'     => 'directional_position',
                                'type'     => 'repeater',
                                'layout'   => 'row',
                                'button_label' => __( 'Set Position', 'elementor-3d-model' ),
                                'min'      => 1,
                                'max'      => 1,
                                'sub_fields' => [
                                    [
                                        'key'   => 'field_3d_dir_x',
                                        'label' => __( 'X', 'elementor-3d-model' ),
                                        'name'  => 'x',
                                        'type'  => 'number',
                                        'default_value' => 5,
                                        'step'  => 0.1,
                                    ],
                                    [
                                        'key'   => 'field_3d_dir_y',
                                        'label' => __( 'Y', 'elementor-3d-model' ),
                                        'name'  => 'y',
                                        'type'  => 'number',
                                        'default_value' => 10,
                                        'step'  => 0.1,
                                    ],
                                    [
                                        'key'   => 'field_3d_dir_z',
                                        'label' => __( 'Z', 'elementor-3d-model' ),
                                        'name'  => 'z',
                                        'type'  => 'number',
                                        'default_value' => 7.5,
                                        'step'  => 0.1,
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'key'               => 'field_3d_model_background',
                        'label'             => __( 'Background Color', 'elementor-3d-model' ),
                        'name'              => 'background_color',
                        'type'              => 'color_picker',
                        'instructions'      => __( 'Scene background color', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'default_value'     => '#f0f0f0',
                    ],
                    [
                        'key'               => 'field_3d_model_auto_rotate',
                        'label'             => __( 'Auto Rotate', 'elementor-3d-model' ),
                        'name'              => 'auto_rotate',
                        'type'              => 'true_false',
                        'instructions'      => __( 'Enable automatic model rotation', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'default_value'     => 0,
                        'ui'                => 1,
                        'ui_on_text'        => __( 'On', 'elementor-3d-model' ),
                        'ui_off_text'       => __( 'Off', 'elementor-3d-model' ),
                    ],
                    [
                        'key'               => 'field_3d_model_auto_rotate_speed',
                        'label'             => __( 'Auto Rotate Speed', 'elementor-3d-model' ),
                        'name'              => 'auto_rotate_speed',
                        'type'              => 'number',
                        'instructions'      => __( 'Rotation speed (radians per frame)', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => [
                            [
                                [
                                    'field'    => 'field_3d_model_auto_rotate',
                                    'operator' => '==',
                                    'value'    => '1',
                                ],
                            ],
                        ],
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'default_value'     => 0.005,
                        'step'              => 0.001,
                        'min'               => 0,
                        'max'               => 0.1,
                    ],
                    [
                        'key'               => 'field_3d_model_enable_controls',
                        'label'             => __( 'Enable Orbit Controls', 'elementor-3d-model' ),
                        'name'              => 'enable_controls',
                        'type'              => 'true_false',
                        'instructions'      => __( 'Allow user to rotate/zoom/pan the model', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'default_value'     => 1,
                        'ui'                => 1,
                        'ui_on_text'        => __( 'Enabled', 'elementor-3d-model' ),
                        'ui_off_text'       => __( 'Disabled', 'elementor-3d-model' ),
                    ],
                    [
                        'key'               => 'field_3d_model_shadows',
                        'label'             => __( 'Enable Shadows', 'elementor-3d-model' ),
                        'name'              => 'enable_shadows',
                        'type'              => 'true_false',
                        'instructions'      => __( 'Enable shadow rendering', 'elementor-3d-model' ),
                        'required'          => 0,
                        'conditional_logic' => 0,
                        'wrapper'           => [
                            'width' => '',
                            'class' => '',
                            'id'    => '',
                        ],
                        'default_value'     => 1,
                        'ui'                => 1,
                        'ui_on_text'        => __( 'Enabled', 'elementor-3d-model' ),
                        'ui_off_text'       => __( 'Disabled', 'elementor-3d-model' ),
                    ],
                ],
                'location'              => [
                    [
                        [
                            'param'    => 'post_type',
                            'operator' => '==',
                            'value'    => 'post',
                        ],
                    ],
                    [
                        [
                            'param'    => 'post_type',
                            'operator' => '==',
                            'value'    => '3d-model',
                        ],
                    ],
                    [
                        [
                            'param'    => 'post_type',
                            'operator' => '==',
                            'value'    => '3d-post',
                        ],
                    ],
                    [
                        [
                            'param'    => 'post_type',
                            'operator' => '==',
                            'value'    => 'model',
                        ],
                    ],
                ],
                'menu_order'            => 0,
                'position'              => 'normal',
                'style'                 => 'default',
                'label_placement'       => 'top',
                'instruction_placement' => 'label',
                'hide_on_screen'        => '',
                'active'                => true,
                'description'           => __( 'Configure 3D model settings for this post', 'elementor-3d-model' ),
                'show_in_rest'          => 1,
            ] );
        }
    }

    /**
     * Register Dynamic Tags for Elementor
     * DISABLED: Elementor 4.x uses completely different Dynamic Tags API
     * TODO: Implement using new Elementor 4.x Dynamic Tags API when needed
     */
    // public function register_dynamic_tags( $dynamic_tags ) {
    //     require_once ELEMENTOR_3D_MODEL_PLUGIN_DIR . 'dynamic-tags/class-3d-model-file-tag.php';
    //     require_once ELEMENTOR_3D_MODEL_PLUGIN_DIR . 'dynamic-tags/class-3d-model-preview-tag.php';
    //     require_once ELEMENTOR_3D_MODEL_PLUGIN_DIR . 'dynamic-tags/class-3d-model-settings-tag.php';
    //
    //     $dynamic_tags->register( 'Elementor_3D_Model_File_Tag' );
    //     $dynamic_tags->register( 'Elementor_3D_Model_Preview_Tag' );
    //     $dynamic_tags->register( 'Elementor_3D_Model_Settings_Tag' );
    //
    //     return $dynamic_tags;
    // }
}

// Initialize the plugin
Elementor_3D_Model_Plugin::instance();