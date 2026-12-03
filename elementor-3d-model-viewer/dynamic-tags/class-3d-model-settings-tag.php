<?php
/**
 * Dynamic Tag: 3D Model Settings (JSON)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as DynamicTags_Module;

class Elementor_3D_Model_Settings_Tag extends Tag {

    public function get_name() {
        return '3d-model-settings';
    }

    public function get_title() {
        return __( '3D Model Settings (JSON)', 'elementor-3d-model' );
    }

    public function get_group() {
        return [ '3d-model' ];
    }

    public function get_categories() {
        return [ DynamicTags_Module::POST_META_CATEGORY ];
    }

    protected function register_controls() {
        $this->add_control(
            'post_id',
            [
                'label'       => __( 'Post ID', 'elementor-3d-model' ),
                'type'        => Data_Tag::TEXT,
                'default'     => '',
                'description' => __( 'Leave empty for current post', 'elementor-3d-model' ),
            ]
        );

        $this->add_control(
            'output_format',
            [
                'label'   => __( 'Output Format', 'elementor-3d-model' ),
                'type'    => Data_Tag::SELECT,
                'default' => 'json',
                'options' => [
                    'json' => __( 'JSON String', 'elementor-3d-model' ),
                    'url'  => __( 'Data Attribute String', 'elementor-3d-model' ),
                ],
            ]
        );
    }

    public function get_value( array $options = [] ) {
        $post_id       = $this->get_settings( 'post_id' ) ?: get_the_ID();
        $output_format = $this->get_settings( 'output_format' ) ?: 'json';

        if ( ! $post_id || ! function_exists( 'get_field' ) ) {
            return $output_format === 'json' ? '{}' : '';
        }

        // Get all 3D model related fields
        $settings = [
            'camera_position'  => $this->get_camera_position( $post_id ),
            'lighting'         => $this->get_lighting_settings( $post_id ),
            'background_color' => get_field( 'background_color', $post_id ) ?? '#f0f0f0',
            'auto_rotate'      => get_field( 'auto_rotate', $post_id ) ?? false,
            'auto_rotate_speed'=> get_field( 'auto_rotate_speed', $post_id ) ?? 0.005,
            'enable_controls'  => get_field( 'enable_controls', $post_id ) ?? true,
            'enable_shadows'   => get_field( 'enable_shadows', $post_id ) ?? true,
        ];

        if ( $output_format === 'json' ) {
            return wp_json_encode( $settings );
        }

        // Data attribute string format
        $attrs = [];
        foreach ( $settings as $key => $value ) {
            if ( is_array( $value ) ) {
                $attrs[] = 'data-' . esc_attr( $key ) . '="' . esc_attr( wp_json_encode( $value ) ) . '"';
            } else {
                $attrs[] = 'data-' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
            }
        }

        return implode( ' ', $attrs );
    }

    private function get_camera_position( $post_id ) {
        $camera = get_field( 'camera_position', $post_id );

        if ( $camera && isset( $camera[0] ) ) {
            return [
                'x' => (float) ( $camera[0]['x'] ?? 5 ),
                'y' => (float) ( $camera[0]['y'] ?? 3 ),
                'z' => (float) ( $camera[0]['z'] ?? 5 ),
            ];
        }

        return [ 'x' => 5, 'y' => 3, 'z' => 5 ];
    }

    private function get_lighting_settings( $post_id ) {
        $lighting = get_field( 'lighting', $post_id );

        if ( ! $lighting ) {
            return [
                'ambient' => [
                    'color'     => '#ffffff',
                    'intensity' => 0.5,
                ],
                'directional' => [
                    'color'     => '#ffffff',
                    'intensity' => 1,
                    'position'  => [ 'x' => 5, 'y' => 10, 'z' => 7.5 ],
                ],
            ];
        }

        $directional_pos = [ 'x' => 5, 'y' => 10, 'z' => 7.5 ];
        if ( isset( $lighting['directional_position'][0] ) ) {
            $directional_pos = [
                'x' => (float) ( $lighting['directional_position'][0]['x'] ?? 5 ),
                'y' => (float) ( $lighting['directional_position'][0]['y'] ?? 10 ),
                'z' => (float) ( $lighting['directional_position'][0]['z'] ?? 7.5 ),
            ];
        }

        return [
            'ambient' => [
                'color'     => $lighting['ambient_color'] ?? '#ffffff',
                'intensity' => (float) ( $lighting['ambient_intensity'] ?? 0.5 ),
            ],
            'directional' => [
                'color'     => $lighting['directional_color'] ?? '#ffffff',
                'intensity' => (float) ( $lighting['directional_intensity'] ?? 1 ),
                'position'  => $directional_pos,
            ],
        ];
    }
}