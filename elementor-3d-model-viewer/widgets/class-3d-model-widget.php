<?php
/**
 * Elementor 3D Model Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Control_Media;

class Elementor_3D_Model_Widget extends Widget_Base {

    /**
     * Get widget name
     */
    public function get_name() {
        return '3d-model-viewer';
    }

    /**
     * Get widget title
     */
    public function get_title() {
        return __( '3D Model Viewer', 'elementor-3d-model' );
    }

    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-code';
    }

    /**
     * Get widget categories
     */
    public function get_categories() {
        return [ 'general' ];
    }

    /**
     * Get widget keywords
     */
    public function get_keywords() {
        return [ '3d', 'model', 'viewer', 'gltf', 'glb', 'threejs', 'webgl' ];
    }

    /**
     * Get custom help URL
     */
    public function get_custom_help_url() {
        return 'https://github.com/your-repo/elementor-3d-model-viewer';
    }

    /**
     * Get script dependencies
     */
    public function get_script_depends() {
        return [ 'elementor-3d-model-widget' ];
    }

    /**
     * Get style dependencies
     */
    public function get_style_depends() {
        return [ 'elementor-3d-model-widget' ];
    }

    /**
     * Register widget controls
     */
    protected function register_controls() {

        // Content Tab - Model Source
        $this->start_controls_section(
            'section_model_source',
            [
                'label' => __( 'Model Source', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'model_source',
            [
                'label'   => __( 'Model Source', 'elementor-3d-model' ),
                'type'    => Controls_Manager::SELECT,
                'default' => 'acf',
                'options' => [
                    'acf'      => __( 'ACF Field (Current Post)', 'elementor-3d-model' ),
                    'custom'   => __( 'Custom URL', 'elementor-3d-model' ),
                    'media'    => __( 'Media Library', 'elementor-3d-model' ),
                ],
                'label_block' => true,
            ]
        );

        // ACF Field selection
        $this->add_control(
            'acf_field_name',
            [
                'label'       => __( 'ACF Field Name', 'elementor-3d-model' ),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'model_file',
                'description' => __( 'The ACF field name that contains the 3D model file (default: model_file)', 'elementor-3d-model' ),
                'condition'   => [
                    'model_source' => 'acf',
                ],
            ]
        );

        // Custom URL
        $this->add_control(
            'custom_model_url',
            [
                'label'       => __( 'Model URL', 'elementor-3d-model' ),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'https://example.com/model.glb',
                'condition'   => [
                    'model_source' => 'custom',
                ],
                'dynamic' => [
                    'active' => true,
                ],
            ]
        );

        // Media Library
        $this->add_control(
            'media_model_file',
            [
                'label'      => __( 'Model File', 'elementor-3d-model' ),
                'type'       => Controls_Manager::MEDIA,
                'media_types' => [ 'application/octet-stream', 'model/gltf-binary', 'model/gltf+json' ],
                'condition'  => [
                    'model_source' => 'media',
                ],
                'dynamic' => [
                    'active' => true,
                ],
            ]
        );

        // Preview Image
        $this->add_control(
            'preview_image',
            [
                'label'      => __( 'Preview Image (Poster)', 'elementor-3d-model' ),
                'type'       => Controls_Manager::MEDIA,
                'default'    => [
                    'url' => '',
                ],
                'dynamic' => [
                    'active' => true,
                ],
            ]
        );

        $this->end_controls_section();

        // Content Tab - Camera Settings
        $this->start_controls_section(
            'section_camera',
            [
                'label' => __( 'Camera Settings', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'camera_position_x',
            [
                'label'       => __( 'Camera X Position', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 5,
                'step'        => 0.1,
                'min'         => -100,
                'max'         => 100,
            ]
        );

        $this->add_control(
            'camera_position_y',
            [
                'label'       => __( 'Camera Y Position', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 3,
                'step'        => 0.1,
                'min'         => -100,
                'max'         => 100,
            ]
        );

        $this->add_control(
            'camera_position_z',
            [
                'label'       => __( 'Camera Z Position', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 5,
                'step'        => 0.1,
                'min'         => -100,
                'max'         => 100,
            ]
        );

        $this->add_control(
            'camera_fov',
            [
                'label'       => __( 'Field of View', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 45,
                'step'        => 1,
                'min'         => 10,
                'max'         => 120,
            ]
        );

        $this->end_controls_section();

        // Content Tab - Lighting Settings
        $this->start_controls_section(
            'section_lighting',
            [
                'label' => __( 'Lighting', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        // Ambient Light
        $this->add_control(
            'ambient_light_color',
            [
                'label'     => __( 'Ambient Light Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-canvas' => '--ambient-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'ambient_light_intensity',
            [
                'label'       => __( 'Ambient Light Intensity', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 0.5,
                'step'        => 0.1,
                'min'         => 0,
                'max'         => 2,
            ]
        );

        // Directional Light
        $this->add_control(
            'directional_light_color',
            [
                'label'     => __( 'Directional Light Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
            ]
        );

        $this->add_control(
            'directional_light_intensity',
            [
                'label'       => __( 'Directional Light Intensity', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 1,
                'step'        => 0.1,
                'min'         => 0,
                'max'         => 3,
            ]
        );

        $this->add_control(
            'directional_light_position_x',
            [
                'label'       => __( 'Directional Light X', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 5,
                'step'        => 0.1,
                'min'         => -50,
                'max'         => 50,
            ]
        );

        $this->add_control(
            'directional_light_position_y',
            [
                'label'       => __( 'Directional Light Y', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 10,
                'step'        => 0.1,
                'min'         => -50,
                'max'         => 50,
            ]
        );

        $this->add_control(
            'directional_light_position_z',
            [
                'label'       => __( 'Directional Light Z', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 7.5,
                'step'        => 0.1,
                'min'         => -50,
                'max'         => 50,
            ]
        );

        $this->end_controls_section();

        // Content Tab - Behavior Settings
        $this->start_controls_section(
            'section_behavior',
            [
                'label' => __( 'Behavior', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'auto_rotate',
            [
                'label'        => __( 'Auto Rotate', 'elementor-3d-model' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __( 'On', 'elementor-3d-model' ),
                'label_off'    => __( 'Off', 'elementor-3d-model' ),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_control(
            'auto_rotate_speed',
            [
                'label'       => __( 'Auto Rotate Speed', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 0.005,
                'step'        => 0.001,
                'min'         => 0,
                'max'         => 0.1,
                'condition'   => [
                    'auto_rotate' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'enable_controls',
            [
                'label'        => __( 'Enable Orbit Controls', 'elementor-3d-model' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __( 'Enabled', 'elementor-3d-model' ),
                'label_off'    => __( 'Disabled', 'elementor-3d-model' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'enable_shadows',
            [
                'label'        => __( 'Enable Shadows', 'elementor-3d-model' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __( 'Enabled', 'elementor-3d-model' ),
                'label_off'    => __( 'Disabled', 'elementor-3d-model' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'enable_damping',
            [
                'label'        => __( 'Enable Damping (Smooth Controls)', 'elementor-3d-model' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __( 'Enabled', 'elementor-3d-model' ),
                'label_off'    => __( 'Disabled', 'elementor-3d-model' ),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'damping_factor',
            [
                'label'       => __( 'Damping Factor', 'elementor-3d-model' ),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 0.05,
                'step'        => 0.01,
                'min'         => 0,
                'max'         => 1,
                'condition'   => [
                    'enable_damping' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // Style Tab - Container
        $this->start_controls_section(
            'section_container_style',
            [
                'label' => __( 'Container', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'container_width',
            [
                'label'       => __( 'Width', 'elementor-3d-model' ),
                'type'        => Controls_Manager::SLIDER,
                'size_units'  => [ 'px', '%', 'vw' ],
                'range'       => [
                    'px' => [
                        'min' => 200,
                        'max' => 1920,
                    ],
                    '%'  => [
                        'min' => 10,
                        'max' => 100,
                    ],
                ],
                'default'     => [
                    'unit' => '%',
                    'size' => 100,
                ],
                'selectors'   => [
                    '{{WRAPPER}} .elementor-3d-model-container' => 'width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'container_height',
            [
                'label'       => __( 'Height', 'elementor-3d-model' ),
                'type'        => Controls_Manager::SLIDER,
                'size_units'  => [ 'px', 'vh' ],
                'range'       => [
                    'px' => [
                        'min' => 200,
                        'max' => 1080,
                    ],
                    'vh' => [
                        'min' => 10,
                        'max' => 100,
                    ],
                ],
                'default'     => [
                    'unit' => 'px',
                    'size' => 400,
                ],
                'selectors'   => [
                    '{{WRAPPER}} .elementor-3d-model-container' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'container_border',
                'selector'  => '{{WRAPPER}} .elementor-3d-model-container',
                'separator' => 'before',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'container_shadow',
                'selector' => '{{WRAPPER}} .elementor-3d-model-container',
            ]
        );

        $this->add_control(
            'border_radius',
            [
                'label'      => __( 'Border Radius', 'elementor-3d-model' ),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'selectors'  => [
                    '{{WRAPPER}} .elementor-3d-model-container' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'background_color',
            [
                'label'     => __( 'Background Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f0f0f0',
                'description' => __( 'Leave empty for transparent background', 'elementor-3d-model' ),
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-container' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        // Transparent background switch
        $this->add_control(
            'background_transparent',
            [
                'label'        => __( 'Transparent Background', 'elementor-3d-model' ),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __( 'Enabled', 'elementor-3d-model' ),
                'label_off'    => __( 'Disabled', 'elementor-3d-model' ),
                'return_value' => 'yes',
                'default'      => 'no',
                'description'  => __( 'Enable for fully transparent background (overrides background color)', 'elementor-3d-model' ),
            ]
        );

        $this->end_controls_section();

        // Style Tab - Loading Indicator
        $this->start_controls_section(
            'section_loading_style',
            [
                'label' => __( 'Loading Indicator', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'loading_color',
            [
                'label'     => __( 'Loading Spinner Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0073aa',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-loader' => 'border-top-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'loading_bg_color',
            [
                'label'     => __( 'Loading Background', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.9)',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-loading-overlay' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'loading_text_color',
            [
                'label'     => __( 'Loading Text Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#333333',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-loading-text' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'loading_typography',
                'selector' => '{{WRAPPER}} .elementor-3d-model-loading-text',
            ]
        );

        $this->end_controls_section();

        // Style Tab - Error Message
        $this->start_controls_section(
            'section_error_style',
            [
                'label' => __( 'Error Message', 'elementor-3d-model' ),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'error_bg_color',
            [
                'label'     => __( 'Error Background', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#fff0f0',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-error' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'error_text_color',
            [
                'label'     => __( 'Error Text Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#cc0000',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-error' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'error_border_color',
            [
                'label'     => __( 'Error Border Color', 'elementor-3d-model' ),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#cc0000',
                'selectors' => [
                    '{{WRAPPER}} .elementor-3d-model-error' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'error_typography',
                'selector' => '{{WRAPPER}} .elementor-3d-model-error',
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Get model URL from various sources
     */
    private function get_model_url() {
        $settings = $this->get_settings_for_display();
        $source = $settings['model_source'];

        switch ( $source ) {
            case 'acf':
                $field_name = ! empty( $settings['acf_field_name'] ) ? $settings['acf_field_name'] : 'model_file';

                // Get current post ID
                $post_id = get_the_ID();

                // Try to get ACF field value
                if ( function_exists( 'get_field' ) ) {
                    $field_value = get_field( $field_name, $post_id );

                    if ( $field_value ) {
                        // ACF file field returns array with url
                        if ( is_array( $field_value ) && isset( $field_value['url'] ) ) {
                            return $field_value['url'];
                        }
                        // Or it might return just the URL string
                        elseif ( is_string( $field_value ) ) {
                            return $field_value;
                        }
                    }
                }

                // Fallback: try post meta directly
                $meta_value = get_post_meta( $post_id, $field_name, true );
                if ( $meta_value ) {
                    if ( is_array( $meta_value ) && isset( $meta_value['url'] ) ) {
                        return $meta_value['url'];
                    }
                    elseif ( is_string( $meta_value ) ) {
                        return $meta_value;
                    }
                }
                break;

            case 'custom':
                return $settings['custom_model_url'];

            case 'media':
                if ( ! empty( $settings['media_model_file']['url'] ) ) {
                    return $settings['media_model_file']['url'];
                }
                break;
        }

        return '';
    }

    /**
     * Get preview image URL
     */
    private function get_preview_image_url() {
        $settings = $this->get_settings_for_display();

        // First try ACF preview_image field
        if ( function_exists( 'get_field' ) ) {
            $preview = get_field( 'preview_image', get_the_ID() );
            if ( $preview && isset( $preview['url'] ) ) {
                return $preview['url'];
            }
        }

        // Fallback to widget setting
        if ( ! empty( $settings['preview_image']['url'] ) ) {
            return $settings['preview_image']['url'];
        }

        return '';
    }

    /**
     * Get ACF lighting settings
     */
    private function get_acf_lighting_settings() {
        if ( ! function_exists( 'get_field' ) ) {
            return null;
        }

        $post_id = get_the_ID();
        $lighting = get_field( 'lighting', $post_id );

        if ( ! $lighting ) {
            return null;
        }

        return [
            'ambient_color'          => $lighting['ambient_color'] ?? '#ffffff',
            'ambient_intensity'      => $lighting['ambient_intensity'] ?? 0.5,
            'directional_color'      => $lighting['directional_color'] ?? '#ffffff',
            'directional_intensity'  => $lighting['directional_intensity'] ?? 1,
            'directional_position'   => $lighting['directional_position'][0] ?? [
                'x' => 5, 'y' => 10, 'z' => 7.5
            ],
            'background_color'       => get_field( 'background_color', $post_id ) ?? '#f0f0f0',
            'auto_rotate'            => get_field( 'auto_rotate', $post_id ) ?? false,
            'auto_rotate_speed'      => get_field( 'auto_rotate_speed', $post_id ) ?? 0.005,
            'enable_controls'        => get_field( 'enable_controls', $post_id ) ?? true,
            'enable_shadows'         => get_field( 'enable_shadows', $post_id ) ?? true,
        ];
    }

    /**
     * Get saved camera position from post meta
     */
    private function get_saved_camera_position() {
        $widget_id = $this->get_id();
        $post_id = get_the_ID();
        $meta_key = '_elementor_3d_model_camera_' . $widget_id;

        $saved = get_post_meta( $post_id, $meta_key, true );

        if ( $saved && is_array( $saved ) ) {
            return [
                'x'   => floatval( $saved['x'] ?? 5 ),
                'y'   => floatval( $saved['y'] ?? 3 ),
                'z'   => floatval( $saved['z'] ?? 5 ),
                'fov' => floatval( $saved['fov'] ?? 45 ),
            ];
        }

        return null;
    }

    /**
     * Merge settings with ACF overrides and saved camera position
     */
    private function get_merged_settings() {
        $widget_settings = $this->get_settings_for_display();
        $acf_settings = $this->get_acf_lighting_settings();

        // If ACF settings exist, they override widget settings for lighting
        if ( $acf_settings ) {
            $widget_settings = array_merge( $widget_settings, $acf_settings );
        }

        // Override camera position with saved position if available
        $saved_camera = $this->get_saved_camera_position();
        if ( $saved_camera ) {
            $widget_settings['camera_position_x'] = $saved_camera['x'];
            $widget_settings['camera_position_y'] = $saved_camera['y'];
            $widget_settings['camera_position_z'] = $saved_camera['z'];
            $widget_settings['camera_fov'] = $saved_camera['fov'];
        }

        return $widget_settings;
    }

    /**
     * Render widget output
     */
    protected function render() {
        $settings = $this->get_merged_settings();
        $model_url = $this->get_model_url();
        $preview_url = $this->get_preview_image_url();

        // Generate unique ID for this widget instance
        $widget_id = $this->get_id();
        $canvas_id = 'elementor-3d-model-canvas-' . $widget_id;

        // Prepare data attributes for JavaScript
        $data_attributes = [
            'data-widget-id'             => $widget_id,
            'data-model-url'             => esc_url( $model_url ),
            'data-preview-url'           => esc_url( $preview_url ),
            'data-camera-x'              => $settings['camera_position_x'],
            'data-camera-y'              => $settings['camera_position_y'],
            'data-camera-z'              => $settings['camera_position_z'],
            'data-camera-fov'            => $settings['camera_fov'],
            'data-ambient-color'         => $settings['ambient_light_color'],
            'data-ambient-intensity'     => $settings['ambient_light_intensity'],
            'data-directional-color'     => $settings['directional_light_color'],
            'data-directional-intensity' => $settings['directional_light_intensity'],
            'data-directional-pos-x'     => $settings['directional_light_position_x'],
            'data-directional-pos-y'     => $settings['directional_light_position_y'],
            'data-directional-pos-z'     => $settings['directional_light_position_z'],
            'data-auto-rotate'           => $settings['auto_rotate'] === 'yes' ? 'true' : 'false',
            'data-auto-rotate-speed'     => $settings['auto_rotate_speed'],
            'data-enable-controls'       => $settings['enable_controls'] === 'yes' ? 'true' : 'false',
            'data-enable-shadows'        => $settings['enable_shadows'] === 'yes' ? 'true' : 'false',
            'data-enable-damping'        => $settings['enable_damping'] === 'yes' ? 'true' : 'false',
            'data-damping-factor'        => $settings['damping_factor'],
            'data-background-color'      => $settings['background_color'],
            'data-background-transparent'=> $settings['background_transparent'] === 'yes' ? 'true' : 'false',
        ];

        $data_attrs = '';
        foreach ( $data_attributes as $key => $value ) {
            $data_attrs .= ' ' . $key . '="' . esc_attr( $value ) . '"';
        }
        ?>
        <div class="elementor-3d-model-wrapper" <?php echo $data_attrs; ?>>
            <div class="elementor-3d-model-container">
                <div class="elementor-3d-model-loading-overlay">
                    <div class="elementor-3d-model-loader"></div>
                    <div class="elementor-3d-model-loading-text"><?php esc_html_e( 'Loading 3D Model...', 'elementor-3d-model' ); ?></div>
                </div>
                <canvas
                    id="<?php echo esc_attr( $canvas_id ); ?>"
                    class="elementor-3d-model-canvas"
                    style="display: none;"
                ></canvas>
                <div class="elementor-3d-model-error" style="display: none;"></div>
            </div>
        </div>
        <?php
    }

    /**
     * Render widget in editor (Backbone/Underscore template)
     * Outputs raw template - NO PHP logic inside, only Underscore syntax
     * Note: Variables only exist in template if they have non-default values
     */
    protected function _content_template() {
        ?>
        <div class="elementor-3d-model-wrapper">
            <div class="elementor-3d-model-container">
                <div class="elementor-3d-model-loading-overlay">
                    <div class="elementor-3d-model-loader"></div>
                    <div class="elementor-3d-model-loading-text">Loading 3D Model...</div>
                </div>
                <canvas class="elementor-3d-model-canvas" style="display: none;"></canvas>
                <div class="elementor-3d-model-error" style="display: none;"></div>
            </div>
        </div>
        <#
        // Safely access preview_image - may be undefined if not set
        var previewUrl = ( typeof preview_image !== 'undefined' && preview_image && preview_image.url ) ? preview_image.url : '';
        if ( previewUrl ) {
        #>
            <style>
                .elementor-3d-model-canvas {
                    display: block !important;
                    background-image: url('{{{ previewUrl }}}');
                    background-size: cover;
                    background-position: center;
                }
                .elementor-3d-model-loading-overlay {
                    display: none !important;
                }
            </style>
        <# } #>
        <?php
    }
}