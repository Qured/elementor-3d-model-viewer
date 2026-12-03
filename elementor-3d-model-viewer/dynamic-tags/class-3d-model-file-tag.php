<?php
/**
 * Dynamic Tag: 3D Model File URL
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as DynamicTags_Module;

class Elementor_3D_Model_File_Tag extends Tag {

    public function get_name() {
        return '3d-model-file';
    }

    public function get_title() {
        return __( '3D Model File URL', 'elementor-3d-model' );
    }

    public function get_group() {
        return [ '3d-model' ];
    }

    public function get_categories() {
        return [ DynamicTags_Module::POST_META_CATEGORY ];
    }

    protected function register_controls() {
        $this->add_control(
            'field_name',
            [
                'label'       => __( 'ACF Field Name', 'elementor-3d-model' ),
                'type'        => Data_Tag::TEXT,
                'default'     => 'model_file',
                'description' => __( 'The ACF field name containing the 3D model file', 'elementor-3d-model' ),
            ]
        );

        $this->add_control(
            'post_id',
            [
                'label'       => __( 'Post ID', 'elementor-3d-model' ),
                'type'        => Data_Tag::TEXT,
                'default'     => '',
                'description' => __( 'Leave empty for current post', 'elementor-3d-model' ),
            ]
        );
    }

    public function get_value( array $options = [] ) {
        $field_name = $this->get_settings( 'field_name' ) ?: 'model_file';
        $post_id    = $this->get_settings( 'post_id' ) ?: get_the_ID();

        if ( ! $post_id ) {
            return '';
        }

        // Try ACF get_field first
        if ( function_exists( 'get_field' ) ) {
            $field_value = get_field( $field_name, $post_id );
            if ( $field_value ) {
                if ( is_array( $field_value ) && isset( $field_value['url'] ) ) {
                    return $field_value['url'];
                }
                elseif ( is_string( $field_value ) ) {
                    return $field_value;
                }
            }
        }

        // Fallback to post meta
        $meta_value = get_post_meta( $post_id, $field_name, true );
        if ( $meta_value ) {
            if ( is_array( $meta_value ) && isset( $meta_value['url'] ) ) {
                return $meta_value['url'];
            }
            elseif ( is_string( $meta_value ) ) {
                return $meta_value;
            }
        }

        return '';
    }
}