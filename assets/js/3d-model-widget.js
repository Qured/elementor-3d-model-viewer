/**
 * Elementor 3D Model Widget - Frontend JavaScript
 * Handles Three.js initialization, model loading, and rendering
 */

( function( $ ) {
    'use strict';

    // Store widget instances
    const widgetInstances = new Map();

    /**
     * 3D Model Viewer Class
     */
    class Elementor3DModelViewer {
        constructor( container ) {
            this.container = container;
            this.canvas = container.querySelector( '.elementor-3d-model-canvas' );
            this.loadingOverlay = container.querySelector( '.elementor-3d-model-loading-overlay' );
            this.errorElement = container.querySelector( '.elementor-3d-model-error' );

            // Three.js objects
            this.scene = null;
            this.camera = null;
            this.renderer = null;
            this.controls = null;
            this.model = null;
            this.animationId = null;

            // Settings from data attributes
            this.settings = this.parseSettings();

            // State
            this.isInitialized = false;
            this.isLoading = false;

            this.init();
        }

        parseSettings() {
            const wrapper = this.container.closest( '.elementor-3d-model-wrapper' );
            if ( ! wrapper ) return {};

            const dataset = wrapper.dataset;
            return {
                modelUrl: dataset.modelUrl || '',
                previewUrl: dataset.previewUrl || '',
                camera: {
                    x: parseFloat( dataset.cameraX ) || 5,
                    y: parseFloat( dataset.cameraY ) || 3,
                    z: parseFloat( dataset.cameraZ ) || 5,
                    fov: parseFloat( dataset.cameraFov ) || 45,
                },
                ambientLight: {
                    color: dataset.ambientColor || '#ffffff',
                    intensity: parseFloat( dataset.ambientIntensity ) || 0.5,
                },
                directionalLight: {
                    color: dataset.directionalColor || '#ffffff',
                    intensity: parseFloat( dataset.directionalIntensity ) || 1,
                    position: {
                        x: parseFloat( dataset.directionalPosX ) || 5,
                        y: parseFloat( dataset.directionalPosY ) || 10,
                        z: parseFloat( dataset.directionalPosZ ) || 7.5,
                    },
                },
                autoRotate: dataset.autoRotate === 'true',
                autoRotateSpeed: parseFloat( dataset.autoRotateSpeed ) || 0.005,
                enableControls: dataset.enableControls === 'true',
                enableShadows: dataset.enableShadows === 'true',
                enableDamping: dataset.enableDamping === 'true',
                dampingFactor: parseFloat( dataset.dampingFactor ) || 0.05,
                backgroundColor: dataset.backgroundColor || '#f0f0f0',
                backgroundTransparent: dataset.backgroundTransparent === 'true',
                widgetId: dataset.widgetId || '',
            };
        }

        getConfig() {
            return window.elementor3dModelConfig || {};
        }

        async init() {
            // Check if Three.js is loaded
            if ( typeof THREE === 'undefined' ) {
                this.showError( 'Three.js library not loaded. Scripts may be blocked or failed to load. Check browser console for errors.' );
                return;
            }

            // Check for model URL - use local Duck.glb as fallback
            if ( ! this.settings.modelUrl ) {
                // Get plugin URL from localized script or fallback
                const pluginUrl = ( window.elementor3dModelConfig && window.elementor3dModelConfig.pluginUrl )
                    ? window.elementor3dModelConfig.pluginUrl
                    : '/wp-content/plugins/elementor-3d-model-plugin/';
                this.settings.modelUrl = pluginUrl + 'assets/Duck.glb';
            }

            // Fix GitHub blob URLs to raw/CDN URLs for direct file access
            this.settings.modelUrl = this.fixGitHubUrl( this.settings.modelUrl );

            // Show preview image if available
            if ( this.settings.previewUrl ) {
                this.canvas.style.backgroundImage = `url(${this.settings.previewUrl})`;
                this.canvas.style.backgroundSize = 'cover';
                this.canvas.style.backgroundPosition = 'center';
            }

            // Wait for container to be visible and have dimensions
            // This handles Elementor's lazy loading and layout delays
            await this.waitForElementVisible();

            // Initialize Three.js
            await this.initThreeJS();

            // Load model
            await this.loadModel();

            // Start render loop
            this.animate();
        }

        /**
         * Wait for the container element to be visible in the DOM
         * Handles Elementor's layout delays and lazy loading
         */
        async waitForElementVisible( maxWaitMs = 10000 ) {
            const startTime = Date.now();

            // Quick check first
            if ( this.isElementVisible( this.container ) ) {
                return;
            }

            // Use IntersectionObserver to wait for visibility
            if ( window.IntersectionObserver ) {
                await new Promise( ( resolve ) => {
                    const observer = new IntersectionObserver( ( entries ) => {
                        for ( const entry of entries ) {
                            if ( entry.isIntersecting ) {
                                observer.disconnect();
                                // Small delay to let layout settle
                                setTimeout( resolve, 50 );
                                return;
                            }
                        }
                    }, {
                        root: null,
                        rootMargin: '0px',
                        threshold: 0.01,
                    });
                    observer.observe( this.container );

                    // Fallback timeout
                    setTimeout( () => {
                        observer.disconnect();
                        resolve();
                    }, maxWaitMs );
                });
            } else {
                // Polling fallback
                while ( Date.now() - startTime < maxWaitMs ) {
                    if ( this.isElementVisible( this.container ) ) {
                        await new Promise( r => setTimeout( r, 50 ) );
                        return;
                    }
                    await new Promise( r => setTimeout( r, 100 ) );
                }
            }
        }

        /**
         * Convert GitHub blob URLs to raw/CDN URLs for direct file access
         */
        fixGitHubUrl( url ) {
            if ( ! url ) return url;

            // GitHub blob URL -> raw URL
            if ( url.includes( 'github.com' ) && url.includes( '/blob/' ) ) {
                return url
                    .replace( 'github.com', 'raw.githubusercontent.com' )
                    .replace( '/blob/', '/' );
            }

            // GitHub raw URL via jsDelivr CDN (more reliable, handles CORS)
            if ( url.includes( 'raw.githubusercontent.com' ) ) {
                return url.replace( 'raw.githubusercontent.com', 'cdn.jsdelivr.net/gh' );
            }

            return url;
        }

        /**
         * Wait for container to have valid dimensions
         * Handles cases where Elementor hasn't laid out the widget yet
         */
        async waitForContainerDimensions( maxWaitMs = 5000 ) {
            const startTime = Date.now();

            // Check if already has dimensions
            let rect = this.container.getBoundingClientRect();
            if ( rect.width > 0 && rect.height > 0 ) {
                return { width: rect.width, height: rect.height };
            }

            // Check computed styles
            const style = window.getComputedStyle( this.container );
            const styleWidth = parseFloat( style.width );
            const styleHeight = parseFloat( style.height );
            if ( styleWidth > 0 && styleHeight > 0 ) {
                return { width: styleWidth, height: styleHeight };
            }

            // Wait for layout - use ResizeObserver if available
            if ( window.ResizeObserver ) {
                await new Promise( ( resolve ) => {
                    const observer = new ResizeObserver( ( entries ) => {
                        for ( const entry of entries ) {
                            if ( entry.contentRect.width > 0 && entry.contentRect.height > 0 ) {
                                observer.disconnect();
                                resolve( { width: entry.contentRect.width, height: entry.contentRect.height } );
                                return;
                            }
                        }
                    });
                    observer.observe( this.container );

                    // Fallback timeout
                    setTimeout( () => {
                        observer.disconnect();
                        resolve( null );
                    }, maxWaitMs );
                });
            }

            // Poll for dimensions
            while ( Date.now() - startTime < maxWaitMs ) {
                rect = this.container.getBoundingClientRect();
                if ( rect.width > 0 && rect.height > 0 ) {
                    return { width: rect.width, height: rect.height };
                }

                // Check if element is visible
                if ( this.isElementVisible( this.container ) ) {
                    const computedStyle = window.getComputedStyle( this.container );
                    const w = parseFloat( computedStyle.width ) || rect.width;
                    const h = parseFloat( computedStyle.height ) || rect.height;
                    if ( w > 0 && h > 0 ) {
                        return { width: w, height: h };
                    }
                }

                await new Promise( r => requestAnimationFrame( r ) );
            }

            // Final fallback - use reasonable defaults
            console.warn( 'Container dimensions not resolved, using defaults' );
            return { width: 400, height: 300 };
        }

        /**
         * Check if element is visible in viewport
         */
        isElementVisible( el ) {
            const rect = el.getBoundingClientRect();
            const style = window.getComputedStyle( el );
            return (
                rect.width > 0 &&
                rect.height > 0 &&
                style.display !== 'none' &&
                style.visibility !== 'hidden' &&
                style.opacity !== '0'
            );
        }

        async initThreeJS() {
            // Scene
            this.scene = new THREE.Scene();

            // Handle transparent background
            if ( this.settings.backgroundTransparent ) {
                this.scene.background = null; // Transparent background
                // Ensure container has no CSS background
                this.container.style.backgroundColor = 'transparent';
            } else {
                this.scene.background = new THREE.Color( this.settings.backgroundColor );
            }

            // Wait for container to have valid dimensions
            const dimensions = await this.waitForContainerDimensions();
            const width = dimensions.width;
            const height = dimensions.height;

            const aspect = width / height;
            this.camera = new THREE.PerspectiveCamera(
                this.settings.camera.fov,
                aspect,
                0.1,
                1000
            );
            this.camera.position.set(
                this.settings.camera.x,
                this.settings.camera.y,
                this.settings.camera.z
            );

            // Ensure canvas is visible and has explicit dimensions
            this.canvas.style.display = 'block';
            this.canvas.style.width = width + 'px';
            this.canvas.style.height = height + 'px';
            this.canvas.width = width;
            this.canvas.height = height;

            // Firefox-specific: Try to create WebGL context manually with proper attributes
            // This helps Firefox which is stricter about context creation
            let gl = null;
            const isFirefox = navigator.userAgent.toLowerCase().includes( 'firefox' );

            // Context attributes that work better cross-browser
            const contextAttributes = {
                alpha: true,
                antialias: true,
                depth: true,
                stencil: false,
                preserveDrawingBuffer: true,
                // Firefox: allow software rendering fallback instead of failing
                failIfMajorPerformanceCaveat: false,
                // Prefer hardware acceleration but allow fallback
                powerPreference: 'high-performance',
            };

            // Try to get WebGL2 context first (better performance)
            try {
                gl = this.canvas.getContext( 'webgl2', contextAttributes );
                if ( gl ) {
                    console.log( 'WebGL2 context created successfully' );
                }
            } catch ( e ) {
                console.warn( 'WebGL2 context creation failed:', e );
            }

            // Fallback to WebGL1
            if ( ! gl ) {
                try {
                    gl = this.canvas.getContext( 'webgl', contextAttributes ) ||
                         this.canvas.getContext( 'experimental-webgl', contextAttributes );
                    if ( gl ) {
                        console.log( 'WebGL1 context created successfully' );
                    }
                } catch ( e ) {
                    console.warn( 'WebGL1 context creation failed:', e );
                }
            }

            // If we got a context, use it with Three.js
            if ( gl ) {
                try {
                    // Create renderer with existing context
                    this.renderer = new THREE.WebGLRenderer({
                        canvas: this.canvas,
                        context: gl,
                        antialias: true,
                        alpha: true,
                        preserveDrawingBuffer: true,
                    });
                    this.renderer.setSize( width, height );
                    this.renderer.setPixelRatio( Math.min( window.devicePixelRatio, 2 ) );
                    console.log( 'WebGLRenderer created with existing context:', width, 'x', height );
                } catch ( error ) {
                    console.error( 'WebGLRenderer with existing context failed:', error );
                    gl = null; // Force fallback
                }
            }

            // Fallback: Let Three.js create its own context with various options
            if ( ! this.renderer ) {
                const rendererOptionsList = [
                    // Option 1: Full options with failIfMajorPerformanceCaveat false
                    {
                        canvas: this.canvas,
                        antialias: true,
                        alpha: true,
                        preserveDrawingBuffer: true,
                        powerPreference: 'high-performance',
                        failIfMajorPerformanceCaveat: false,
                    },
                    // Option 2: Default power preference
                    {
                        canvas: this.canvas,
                        antialias: true,
                        alpha: true,
                        preserveDrawingBuffer: true,
                        powerPreference: 'default',
                        failIfMajorPerformanceCaveat: false,
                    },
                    // Option 3: Minimal options (most compatible)
                    {
                        canvas: this.canvas,
                        alpha: true,
                        failIfMajorPerformanceCaveat: false,
                    },
                    // Option 4: Absolute minimum
                    {
                        canvas: this.canvas,
                        alpha: true,
                    },
                ];

                for ( let i = 0; i < rendererOptionsList.length; i++ ) {
                    try {
                        console.log( `Trying renderer option ${i + 1}/${rendererOptionsList.length}...` );
                        this.renderer = new THREE.WebGLRenderer( rendererOptionsList[i] );
                        this.renderer.setSize( width, height );
                        this.renderer.setPixelRatio( Math.min( window.devicePixelRatio, 2 ) );
                        console.log( 'WebGLRenderer created successfully with option', i + 1 );
                        break;
                    } catch ( error ) {
                        console.warn( `Renderer option ${i + 1} failed:`, error.message );
                        if ( i === rendererOptionsList.length - 1 ) {
                            console.error( 'All WebGLRenderer creation attempts failed:', error );
                            this.showError( 'WebGL not supported in this browser. Please try a different browser or update your graphics drivers.' );
                            return;
                        }
                    }
                }
            }

            // Enable shadows
            if ( this.settings.enableShadows ) {
                this.renderer.shadowMap.enabled = true;
                this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
            }

            // Tone mapping for better colors
            this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
            this.renderer.toneMappingExposure = 1;

            // Show canvas
            this.canvas.style.display = 'block';

            // Lighting
            this.setupLighting();

            // Controls
            if ( this.settings.enableControls && typeof THREE.OrbitControls !== 'undefined' ) {
                this.setupControls();
            }

            // Handle resize
            this.handleResize();
            window.addEventListener( 'resize', this.handleResize.bind( this ) );

            this.isInitialized = true;
        }

        setupLighting() {
            // Ambient Light
            const ambientLight = new THREE.AmbientLight(
                this.settings.ambientLight.color,
                this.settings.ambientLight.intensity
            );
            this.scene.add( ambientLight );

            // Directional Light
            const directionalLight = new THREE.DirectionalLight(
                this.settings.directionalLight.color,
                this.settings.directionalLight.intensity
            );
            directionalLight.position.set(
                this.settings.directionalLight.position.x,
                this.settings.directionalLight.position.y,
                this.settings.directionalLight.position.z
            );

            if ( this.settings.enableShadows ) {
                directionalLight.castShadow = true;
                directionalLight.shadow.mapSize.width = 2048;
                directionalLight.shadow.mapSize.height = 2048;
                directionalLight.shadow.camera.near = 0.5;
                directionalLight.shadow.camera.far = 50;
                directionalLight.shadow.camera.left = -10;
                directionalLight.shadow.camera.right = 10;
                directionalLight.shadow.camera.top = 10;
                directionalLight.shadow.camera.bottom = -10;
                directionalLight.shadow.bias = -0.0005;
            }

            this.scene.add( directionalLight );

            // Add hemisphere light for better ambient lighting
            const hemisphereLight = new THREE.HemisphereLight(
                0xffffff,
                0x444444,
                0.3
            );
            this.scene.add( hemisphereLight );
        }

        setupControls() {
            this.controls = new THREE.OrbitControls( this.camera, this.renderer.domElement );
            this.controls.enableDamping = this.settings.enableDamping;
            this.controls.dampingFactor = this.settings.dampingFactor;
            this.controls.enablePan = true;
            this.controls.enableZoom = true;
            this.controls.enableRotate = true;
            this.controls.minDistance = 1;
            this.controls.maxDistance = 50;
            this.controls.target.set( 0, 0, 0 );
            this.controls.update();

            // Add "Save Camera Position" button for admins
            this.addSaveCameraButton();
        }

        /**
         * Add floating "Save Camera Position" button for admins
         */
        addSaveCameraButton() {
            const config = this.getConfig();

            // Only show for admins with manage_options capability
            if ( ! config.isAdmin ) {
                return;
            }

            // Create button
            this.saveCameraBtn = document.createElement( 'button' );
            this.saveCameraBtn.className = 'elementor-3d-model-save-camera-btn';
            this.saveCameraBtn.innerHTML = '💾 Save Camera Position';
            this.saveCameraBtn.title = 'Save current camera position as default for this widget';
            this.saveCameraBtn.style.cssText = `
                position: absolute;
                bottom: 12px;
                right: 12px;
                z-index: 100;
                padding: 8px 14px;
                background: #0073aa;
                color: #fff;
                border: none;
                border-radius: 4px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                opacity: 0.9;
                transition: opacity 0.2s, background 0.2s;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            `;

            // Hover effect
            this.saveCameraBtn.addEventListener( 'mouseenter', () => {
                this.saveCameraBtn.style.opacity = '1';
                this.saveCameraBtn.style.background = '#005a87';
            });
            this.saveCameraBtn.addEventListener( 'mouseleave', () => {
                this.saveCameraBtn.style.opacity = '0.9';
                this.saveCameraBtn.style.background = '#0073aa';
            });

            // Click handler
            this.saveCameraBtn.addEventListener( 'click', () => this.saveCameraPosition() );

            // Add to container
            this.container.style.position = 'relative';
            this.container.appendChild( this.saveCameraBtn );

            // Also listen for control changes to update button state
            this.controls.addEventListener( 'change', () => {
                if ( this.saveCameraBtn ) {
                    this.saveCameraBtn.style.background = '#d63638'; // Highlight when changed
                    this.saveCameraBtn.innerHTML = '💾 Save Camera Position*';
                }
            });
        }

        /**
         * Save current camera position via AJAX
         */
        async saveCameraPosition() {
            if ( ! this.saveCameraBtn ) return;

            const config = this.getConfig();
            if ( ! config.isAdmin || ! config.ajaxUrl || ! config.nonce ) {
                console.warn( 'Cannot save camera: missing config' );
                return;
            }

            const widgetId = this.settings.widgetId;
            if ( ! widgetId ) {
                console.warn( 'Cannot save camera: missing widget ID' );
                return;
            }

            // Disable button during save
            this.saveCameraBtn.disabled = true;
            this.saveCameraBtn.innerHTML = '⏳ Saving...';
            this.saveCameraBtn.style.background = '#777';
            this.saveCameraBtn.style.cursor = 'wait';

            const cameraData = {
                action: 'elementor_3d_model_save_camera',
                nonce: config.nonce,
                post_id: config.postId,
                widget_id: widgetId,
                camera_x: this.camera.position.x.toFixed( 3 ),
                camera_y: this.camera.position.y.toFixed( 3 ),
                camera_z: this.camera.position.z.toFixed( 3 ),
                camera_fov: this.camera.fov.toFixed( 1 ),
            };

            console.log( 'Saving camera with data:', cameraData );

            try {
                const response = await fetch( config.ajaxUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams( cameraData ),
                });

                const responseText = await response.text();
                console.log( 'Raw AJAX response:', responseText );

                let result;
                try {
                    result = JSON.parse( responseText );
                } catch ( e ) {
                    throw new Error( 'Invalid JSON response: ' + responseText );
                }

                if ( result.success ) {
                    this.saveCameraBtn.innerHTML = '✅ Saved!';
                    this.saveCameraBtn.style.background = '#46b450';
                    this.saveCameraBtn.style.cursor = 'default';

                    // Reset after 2 seconds
                    setTimeout( () => {
                        if ( this.saveCameraBtn ) {
                            this.saveCameraBtn.innerHTML = '💾 Save Camera Position';
                            this.saveCameraBtn.style.background = '#0073aa';
                            this.saveCameraBtn.style.cursor = 'pointer';
                            this.saveCameraBtn.disabled = false;
                        }
                    }, 2000 );

                    console.log( 'Camera position saved:', result.data.camera );
                } else {
                    throw new Error( result.data?.message || result.data || 'Unknown error (no data)' );
                }
            } catch ( error ) {
                console.error( 'Failed to save camera position:', error );
                this.saveCameraBtn.innerHTML = '❌ Failed';
                this.saveCameraBtn.style.background = '#d63638';

                setTimeout( () => {
                    if ( this.saveCameraBtn ) {
                        this.saveCameraBtn.innerHTML = '💾 Save Camera Position';
                        this.saveCameraBtn.style.background = '#0073aa';
                        this.saveCameraBtn.disabled = false;
                    }
                }, 3000 );
            }
        }

        handleResize() {
            if ( ! this.renderer || ! this.camera ) return;

            const containerRect = this.container.getBoundingClientRect();

            this.camera.aspect = containerRect.width / containerRect.height;
            this.camera.updateProjectionMatrix();

            this.renderer.setSize( containerRect.width, containerRect.height );
        }

        async loadModel() {
            if ( this.isLoading ) return;
            this.isLoading = true;

            // Check for GLTFLoader
            if ( typeof THREE.GLTFLoader === 'undefined' ) {
                this.showError( 'GLTFLoader not available. Please check plugin configuration.' );
                this.isLoading = false;
                return;
            }

            const loader = new THREE.GLTFLoader();

            // Set up DRACOLoader if available
            if ( typeof THREE.DRACOLoader !== 'undefined' ) {
                const dracoLoader = new THREE.DRACOLoader();
                // Use jsDelivr CDN for DRACO decoder (reliable, works with Three.js 0.140+)
                dracoLoader.setDecoderPath( 'https://www.gstatic.com/draco/versioned/decoders/1.5.6/' );
                loader.setDRACOLoader( dracoLoader );
            }

            // Add loading progress
            this.showLoading( true );

            try {
                const gltf = await new Promise( ( resolve, reject ) => {
                    loader.load(
                        this.settings.modelUrl,
                        resolve,
                        ( xhr ) => {
                            if ( xhr.lengthComputable ) {
                                const percent = Math.round( ( xhr.loaded / xhr.total ) * 100 );
                                this.updateLoadingProgress( percent );
                            }
                        },
                        reject
                    );
                });

                this.model = gltf.scene;

                // Process model
                this.processModel( this.model );

                // Center and scale model
                this.normalizeModel();

                // Add to scene
                this.scene.add( this.model );

                // Hide loading overlay
                this.showLoading( false );

            } catch ( error ) {
                console.error( 'Error loading model:', error );
                this.showError( `Failed to load 3D model: ${error.message}` );
                this.showLoading( false );
            }

            this.isLoading = false;
        }

        processModel( model ) {
            model.traverse( ( child ) => {
                if ( child.isMesh ) {
                    // Enable shadows
                    if ( this.settings.enableShadows ) {
                        child.castShadow = true;
                        child.receiveShadow = true;
                    }

                    // Ensure materials are properly configured
                    if ( child.material ) {
                        const materials = Array.isArray( child.material ) ? child.material : [ child.material ];
                        materials.forEach( material => {
                            // Enable physically correct rendering
                            material.needsUpdate = true;

                            // Ensure proper color space
                            if ( material.map ) {
                                material.map.colorSpace = THREE.SRGBColorSpace;
                            }
                            if ( material.emissiveMap ) {
                                material.emissiveMap.colorSpace = THREE.SRGBColorSpace;
                            }
                        });
                    }
                }
            });
        }

        normalizeModel() {
            if ( ! this.model ) return;

            // Compute bounding box
            const box = new THREE.Box3().setFromObject( this.model );
            const center = box.getCenter( new THREE.Vector3() );
            const size = box.getSize( new THREE.Vector3() );

            // Center the model
            this.model.position.sub( center );

            // Scale to fit in a reasonable size (max dimension = 5)
            const maxDim = Math.max( size.x, size.y, size.z );
            if ( maxDim > 0 ) {
                const scale = 5 / maxDim;
                this.model.scale.multiplyScalar( scale );
            }

            // Add ground plane for shadows
            if ( this.settings.enableShadows ) {
                this.addGroundPlane( size );
            }
        }

        addGroundPlane( modelSize ) {
            const groundSize = Math.max( modelSize.x, modelSize.z ) * 2;
            const groundGeometry = new THREE.PlaneGeometry( groundSize, groundSize );
            const groundMaterial = new THREE.ShadowMaterial({
                opacity: 0.2,
                color: 0x000000,
            });

            const ground = new THREE.Mesh( groundGeometry, groundMaterial );
            ground.rotation.x = -Math.PI / 2;
            ground.position.y = -modelSize.y / 2;
            ground.receiveShadow = true;
            this.scene.add( ground );
        }

        showLoading( show ) {
            if ( this.loadingOverlay ) {
                this.loadingOverlay.style.display = show ? 'flex' : 'none';
            }
        }

        updateLoadingProgress( percent ) {
            const loadingText = this.container.querySelector( '.elementor-3d-model-loading-text' );
            if ( loadingText ) {
                loadingText.textContent = `Loading 3D Model... ${percent}%`;
            }
        }

        showError( message ) {
            if ( this.errorElement ) {
                this.errorElement.textContent = message;
                this.errorElement.style.display = 'block';
            }
            this.showLoading( false );
            console.error( '3D Model Viewer Error:', message );
        }

        animate() {
            this.animationId = requestAnimationFrame( this.animate.bind( this ) );

            // Auto rotate
            if ( this.settings.autoRotate && this.model ) {
                this.model.rotation.y += this.settings.autoRotateSpeed;
            }

            // Update controls
            if ( this.controls ) {
                this.controls.update();
            }

            // Render
            if ( this.renderer && this.scene && this.camera ) {
                this.renderer.render( this.scene, this.camera );
            }
        }

        destroy() {
            if ( this.animationId ) {
                cancelAnimationFrame( this.animationId );
            }

            window.removeEventListener( 'resize', this.handleResize.bind( this ) );

            // Clean up save camera button
            if ( this.saveCameraBtn && this.saveCameraBtn.parentNode ) {
                this.saveCameraBtn.parentNode.removeChild( this.saveCameraBtn );
                this.saveCameraBtn = null;
            }

            if ( this.renderer ) {
                this.renderer.dispose();
            }

            if ( this.controls ) {
                this.controls.dispose();
            }

            // Clean up model
            if ( this.model ) {
                this.model.traverse( ( child ) => {
                    if ( child.geometry ) {
                        child.geometry.dispose();
                    }
                    if ( child.material ) {
                        if ( Array.isArray( child.material ) ) {
                            child.material.forEach( m => m.dispose() );
                        } else {
                            child.material.dispose();
                        }
                    }
                });
            }
        }
    }

    /**
     * Initialize all widget instances on page
     */
    function initWidgetInstances() {
        const wrappers = document.querySelectorAll( '.elementor-3d-model-wrapper' );

        wrappers.forEach( ( wrapper ) => {
            const widgetId = wrapper.dataset.widgetId;
            if ( widgetId && ! widgetInstances.has( widgetId ) ) {
                const container = wrapper.querySelector( '.elementor-3d-model-container' );
                if ( container ) {
                    const instance = new Elementor3DModelViewer( container );
                    widgetInstances.set( widgetId, instance );
                }
            }
        });
    }

    /**
     * Elementor Frontend Integration
     */
    function onElementorFrontendInit() {
        // Initialize on page load
        initWidgetInstances();

        // Re-initialize on Elementor preview changes
        if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
            window.elementorFrontend.hooks.addAction(
                'frontend/element_ready/3d-model-viewer.default',
                function( $scope ) {
                    const wrapper = $scope.find( '.elementor-3d-model-wrapper' )[0];
                    if ( wrapper ) {
                        const widgetId = wrapper.dataset.widgetId;
                        // Destroy existing instance if any
                        if ( widgetInstances.has( widgetId ) ) {
                            widgetInstances.get( widgetId ).destroy();
                            widgetInstances.delete( widgetId );
                        }
                        // Create new instance
                        const container = wrapper.querySelector( '.elementor-3d-model-container' );
                        if ( container ) {
                            const instance = new Elementor3DModelViewer( container );
                            widgetInstances.set( widgetId, instance );
                        }
                    }
                }
            );
        }
    }

    /**
     * Wait for Elementor to be fully ready
     */
    function waitForElementor() {
        // If Elementor is already loaded, init immediately
        if ( window.elementorFrontend ) {
            onElementorFrontendInit();
            return;
        }

        // Otherwise wait for elementor:init event
        document.addEventListener( 'elementor:init', onElementorFrontendInit );

        // Fallback: check periodically (max 5 seconds)
        let attempts = 0;
        const maxAttempts = 50;
        const interval = setInterval( () => {
            attempts++;
            if ( window.elementorFrontend ) {
                clearInterval( interval );
                onElementorFrontendInit();
            } else if ( attempts >= maxAttempts ) {
                clearInterval( interval );
                // Last resort: init anyway
                initWidgetInstances();
            }
        }, 100 );
    }

    // Initialize when DOM is ready
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', waitForElementor );
    } else {
        waitForElementor();
    }

    // Export for debugging
    window.Elementor3DModelViewer = Elementor3DModelViewer;
    window.elementor3dModelInstances = widgetInstances;

} )( jQuery );