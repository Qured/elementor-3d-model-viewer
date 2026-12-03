<?php
/**
 * Dynamic Tag: 3D Model Preview Image
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as DynamicTags_Module;

class Elementor_3D_Model_Preview_Tag extends Tag {

    public function get_name() {
        return '3d-model-preview';
    }

    public function get_title() {
        return __( '3D Model Preview Image', 'elementor-3d-model' );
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
                'default'     => 'preview_image',
                'description' => __( 'The ACF field name containing the preview image', 'elementor-3d-model' ),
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

        $this->add_control(
            'size',
            [
                'label'   => __( 'Image Size', 'elementor-3d-model' ),
                'type'    => Data_Tag::SELECT,
                'default' => 'full',
                'options' => [
                    'thumbnail'       => __( 'Thumbnail', 'elementor-3d-model' ),
                    'medium'          => __( 'Medium', 'elementor-3d-model' ),
                    'medium_large'    => __( 'Medium Large', 'elementor-3d-model' ),
                    'large'           => __( 'Large', 'elementor-3d-model' ),
                    'full'            => __( 'Full', 'elementor-3d-model' ),
                ],
            ]
        );
    }

    public function get_value( array $options = [] ) {
        $field_name = $this->get_settings( 'field_name' ) ?: 'preview_image';
        $post_id    = $this->get_settings( 'post_id' ) ?: get_the_ID();
        $size       = $this->get_settings( 'size' ) ?: 'full';

        if ( ! $post_id ) {
            return '';
        }

        // Try ACF get_field first
        if ( function_exists( 'get_field' ) ) {
            $field_value = get_field( $field_name, $post_id );
            if ( $field_value ) {
                if ( is_array( $field_value ) ) {
                    // ACF image field returns array with sizes
                    if ( isset( $field_value['sizes'][ $size ] ) ) {
                        return $field_value['sizes'][ $size ];
                    }
                    elseif ( isset( $field_value['url'] ) ) {
                        return $field_value['url'];
                    }
                }
                elseif ( is_numeric( $field_value ) ) {
                    // Image ID
                    return wp_get_attachment_image_url( $field_value, $size );
                }
            }
        }

        // Fallback to post meta
        $meta_value = get_post_meta( $post_id, $field_name, true );
        if ( $meta_value ) {
            if ( is_array( $meta_value ) && isset( $meta_value['url'] ) ) {
                return $meta_value['url'];
            }
            elseif ( is_numeric( $meta_value ) ) {
                return wp_get_attachment_image_url( $meta_value, $size );
            }
        }

        return '';
    }
}