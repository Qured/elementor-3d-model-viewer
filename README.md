# Elementor 3D Model Viewer

A custom Elementor widget for displaying 3D models (GLTF/GLB) with lighting, integrated with Advanced Custom Fields (ACF) for per-post model configuration.

## Features

- 🎯 **3D Model Display** - Render GLTF/GLB models using Three.js
- 💡 **Advanced Lighting** - Ambient, directional, and hemisphere lighting with shadow support
- 🎮 **Interactive Controls** - OrbitControls for rotate, zoom, and pan
- 🔄 **Auto-Rotation** - Optional automatic model rotation
- 📱 **Responsive** - Adapts to container size automatically
- ⚡ **ACF Integration** - Set custom models per post using ACF fields
- 🏷️ **Dynamic Tags** - Use ACF data in other Elementor widgets
- 🎨 **Full Styling** - Customizable container, loading, and error states

## Requirements

- WordPress 5.8+
- Elementor 3.5+ (tested with 4.4.2)
- Advanced Custom Fields 6.0+ (tested with 6.8.12)
- PHP 7.4+
- Modern browser with WebGL support

## Installation

### Method 1: Upload via WordPress Admin

1. Download the plugin as a ZIP file
2. Go to **Plugins → Add New → Upload Plugin**
3. Select the ZIP file and click **Install Now**
4. Activate the plugin

### Method 2: Manual Installation

1. Upload the `elementor-3d-model-plugin` folder to `/wp-content/plugins/`
2. Go to **Plugins** in WordPress admin
3. Activate **Elementor 3D Model Viewer**

## Configuration

### 1. Create a Custom Post Type (Optional)

If you want a dedicated "3D Model" post type, use **Custom Post Type UI** (already installed):

1. Go to **CPT UI → Add/Edit Post Types**
2. Create a new post type:
   - **Post Type Slug**: `3d-model`
   - **Plural Label**: `3D Models`
   - **Singular Label**: `3D Model`
3. Under **Settings**, enable:
   - **Show in REST API**: `True`
   - **Has Archive**: `True`
4. Save

### 2. ACF Field Group (Auto-created)

The plugin automatically registers an ACF field group called **"3D Model Settings"** with these fields:

| Field Name | Type | Description |
|------------|------|-------------|
| `model_file` | File | Upload .glb/.gltf model (required) |
| `preview_image` | Image | Poster image shown while loading |
| `camera_position` | Repeater | Initial camera X, Y, Z position |
| `lighting` | Group | Ambient & directional light settings |
| `background_color` | Color Picker | Scene background color |
| `auto_rotate` | True/False | Enable auto-rotation |
| `auto_rotate_speed` | Number | Rotation speed (radians/frame) |
| `enable_controls` | True/False | Allow user interaction |
| `enable_shadows` | True/False | Enable shadow rendering |

**Note**: By default, the field group is assigned to the `post` post type. To use with a custom post type (e.g., `3d-model`), edit the `location` rule in `elementor-3d-model.php` line ~180.

### 3. Add 3D Model to a Post

1. Edit any post (or your custom 3D Model post type)
2. Scroll to **3D Model Settings** meta box
3. Upload a `.glb` or `.gltf` file in **3D Model File**
4. Optionally configure lighting, camera, and behavior settings
5. Save the post

## Usage

### Adding the Widget

1. Edit a page with Elementor
2. Search for **"3D Model Viewer"** in the widget panel
3. Drag it to your layout

### Widget Settings

#### Content Tab → Model Source

| Source | Description |
|--------|-------------|
| **ACF Field (Current Post)** | Uses the `model_file` ACF field from the current post |
| **Custom URL** | Enter a direct URL to a .glb/.gltf file |
| **Media Library** | Select a model uploaded to WordPress media library |

#### Content Tab → Camera Settings
- **Camera X/Y/Z Position** - Initial camera position
- **Field of View** - Camera FOV (10-120°)

#### Content Tab → Lighting
- **Ambient Light Color/Intensity** - Global ambient illumination
- **Directional Light Color/Intensity/Position** - Main directional light (casts shadows)

#### Content Tab → Behavior
- **Auto Rotate** - Automatically rotate the model
- **Auto Rotate Speed** - Rotation speed
- **Enable Orbit Controls** - Allow user to rotate/zoom/pan
- **Enable Shadows** - Render shadows
- **Enable Damping** - Smooth camera movement

#### Style Tab
- **Container** - Width, height, border, shadow, border radius, background
- **Loading Indicator** - Spinner color, background, text styling
- **Error Message** - Error display styling

## Dynamic Tags

The plugin registers three dynamic tags for use in other Elementor widgets:

### 1. 3D Model File URL
Returns the model file URL from ACF.
- **Field Name**: ACF field name (default: `model_file`)
- **Post ID**: Leave empty for current post

### 2. 3D Model Preview Image
Returns the preview image URL from ACF.
- **Field Name**: ACF field name (default: `preview_image`)
- **Post ID**: Leave empty for current post
- **Image Size**: Thumbnail, Medium, Large, Full, etc.

### 3. 3D Model Settings (JSON)
Returns all 3D model settings as JSON or data attributes.
- **Post ID**: Leave empty for current post
- **Output Format**: JSON String or Data Attribute String

## Supported Model Formats

- **GLB** (Binary GLTF) - Recommended, single file
- **GLTF** (JSON) - Requires accompanying `.bin` and texture files

### Model Preparation Tips

1. **Optimize models** - Use [gltf-transform](https://gltf-transform.donmccurdy.com/) or [GLTF Report](https://gltf-report.donmccurdy.com/)
2. **Draco Compression** - Compress with Draco for smaller files (plugin supports it automatically)
3. **Textures** - Use power-of-2 textures (512x512, 1024x1024)
4. **Scale** - Models are auto-scaled to fit, but ~1-10 units works best
5. **Units** - Use meters for real-world scale

## Troubleshooting

### Model Not Loading

1. **Check browser console** for CORS errors
2. **Verify file URL** is accessible (test in browser)
3. **Check file format** - Must be .glb or .gltf
4. **Server MIME types** - Ensure server serves correct types:
   ```apache
   AddType model/gltf-binary .glb
   AddType model/gltf+json .gltf
   ```

### Shadows Not Working

1. Enable **Enable Shadows** in widget settings
2. Ensure model has geometry that can cast/receive shadows
3. Check that directional light position illuminates the model

### Performance Issues

1. Reduce model complexity (polygon count)
2. Compress textures
3. Enable Draco compression
4. Reduce shadow map size in code (modify `shadow.mapSize` in widget JS)

### ACF Fields Not Showing

1. Verify ACF Pro or Free is active
2. Check field group location rules match your post type
3. Clear caches (WP Super Cache, browser cache)

## Customization

### Adding Custom Post Type Support

Edit `elementor-3d-model.php` line ~180:

```php
'location' => [
    [
        [
            'param'    => 'post_type',
            'operator' => '==',
            'value'    => 'your-post-type-slug', // Change this
        ],
    ],
],
```

### Custom Lighting Presets

Add to your theme's `functions.php`:

```php
add_filter( 'elementor_3d_model_lighting_presets', function( $presets ) {
    $presets['studio'] = [
        'label' => 'Studio Lighting',
        'ambient' => ['color' => '#ffffff', 'intensity' => 0.3],
        'directional' => ['color' => '#fff5e6', 'intensity' => 1.5, 'position' => ['x' => 5, 'y' => 10, 'z' => 5]],
    ];
    return $presets;
});
```

### Extending with Custom Loaders

The widget uses Three.js loaders. To add support for other formats (OBJ, FBX, etc.):

1. Register the loader script in `register_scripts()`
2. Modify `loadModel()` in `3d-model-widget.js` to use the appropriate loader

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 11+
- Edge 79+
- Mobile browsers with WebGL 2 support

## Performance

- Lazy loads Three.js only on pages with the widget
- Uses CDN for Three.js libraries (jsDelivr)
- Automatic model scaling and centering
- Efficient shadow mapping
- RequestAnimationFrame render loop

## License

GPL v2 or later

## Changelog

### 1.0.0
- Initial release
- 3D Model Viewer widget
- ACF field group integration
- Dynamic tags for model URL, preview, and settings
- Lighting system (ambient, directional, hemisphere)
- OrbitControls with damping
- Auto-rotation
- Shadow support
- Loading states and error handling
- Full Elementor styling controls

## Support

For issues and feature requests, please visit the GitHub repository.

---

**Built for Elementor + ACF** ⚡