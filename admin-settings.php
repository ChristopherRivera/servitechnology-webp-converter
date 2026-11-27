<?php
/**
 * Interfaz administrativa y gestión de ajustes para el plugin.
 *
 * @package Servitechnology_WebP_Converter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// 1. Agregar el menú lateral de nivel superior en la administración
add_action( 'admin_menu', 'servitech_webp_register_admin_menu' );
function servitech_webp_register_admin_menu() {
    add_menu_page(
        'Servitech WebP Converter',
        'Servitech WebP',
        'manage_options',
        'servitech-webp-settings',
        'servitech_webp_render_settings_page',
        'dashicons-format-image',
        80
    );
}

// 2. Procesar el formulario de ajustes generales en el guardado
add_action( 'admin_init', 'servitech_webp_register_settings' );
function servitech_webp_register_settings() {
    register_setting( 'servitech_webp_options_group', 'servitech_webp_quality', 'servitech_webp_sanitize_quality' );
    register_setting( 'servitech_webp_options_group', 'servitech_webp_auto_convert', 'servitech_webp_sanitize_checkbox' );
    register_setting( 'servitech_webp_options_group', 'servitech_webp_delete_original', 'servitech_webp_sanitize_checkbox' );
    register_setting( 'servitech_webp_options_group', 'servitech_webp_language', 'servitech_webp_sanitize_language' );
}

function servitech_webp_sanitize_quality( $value ) {
    return max( 1, min( 100, intval( $value ) ) );
}

function servitech_webp_sanitize_checkbox( $value ) {
    return ( 'yes' === $value ) ? 'yes' : 'no';
}

function servitech_webp_sanitize_language( $value ) {
    return in_array( $value, array( 'auto', 'es', 'en' ), true ) ? $value : 'auto';
}

// 3. Renderizado de la página administrativa
function servitech_webp_render_settings_page() {
    // Comprobar soporte del servidor
    $server_supports_webp = Servitech_WebP_Converter_Helper::server_supports_webp();
    $gd_active            = extension_loaded( 'gd' );
    $imagick_active       = extension_loaded( 'imagick' );

    // Paginación y búsqueda para la galería
    $paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
    $s     = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
    $status_filter = isset( $_GET['status_filter'] ) ? sanitize_text_field( $_GET['status_filter'] ) : 'all';

    // Construir query para imágenes
    $args = array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 12,
        'paged'          => $paged,
        's'              => $s,
    );

    if ( 'pending' === $status_filter ) {
        $args['post_mime_type'] = array( 'image/jpeg', 'image/png' );
    } elseif ( 'optimized' === $status_filter ) {
        $args['post_mime_type'] = array( 'image/webp' );
    } else {
        $args['post_mime_type'] = array( 'image/jpeg', 'image/png', 'image/webp' );
    }

    $media_query = new WP_Query( $args );
    $total_pages = $media_query->max_num_pages;

    // Valores guardados en opciones generales
    $global_quality   = intval( get_option( 'servitech_webp_quality', 80 ) );
    $auto_convert     = get_option( 'servitech_webp_auto_convert', 'yes' );
    $delete_original  = get_option( 'servitech_webp_delete_original', 'yes' );
    $language         = get_option( 'servitech_webp_language', 'auto' );

    ?>
    <div class="wrap servitech-webp-wrap">
        <h1 class="wp-heading-inline">Servitechnology WebP Converter</h1>
        <hr class="wp-header-end">

        <!-- Contenedor con distribución de dos columnas en escritorio -->
        <div class="servitech-layout-container">
            
            <!-- Columna Principal -->
            <div class="servitech-main-content">
                
                <!-- 1. Panel de Diagnóstico de Librerías -->
                <div class="servitech-card status-card <?php echo $server_supports_webp ? 'status-ok' : 'status-error'; ?>">
                    <div class="status-header">
                        <h3><?php esc_html_e( 'Server Diagnostics', 'servitechnology-webp-converter' ); ?></h3>
                        <span class="badge"><?php echo $server_supports_webp ? 'Compatible' : 'Incompatible'; ?></span>
                    </div>
                    <div class="status-grid">
                        <div class="status-item">
                            <strong><?php esc_html_e( 'GD Library:', 'servitechnology-webp-converter' ); ?></strong> 
                            <span><?php echo $gd_active ? 'Instalada 🟢' : 'No detectada 🔴'; ?></span>
                            <div class="servitech-tooltip">
                                <span class="dashicons dashicons-editor-help servitech-help-icon"></span>
                                <div class="servitech-tooltip-text">
                                    <strong>Librería GD</strong>
                                    <?php if ( $gd_active ) : ?>
                                        <p>La librería GD está activa. Se utiliza para procesar y convertir imágenes a formato WebP de manera predeterminada.</p>
                                    <?php else : ?>
                                        <p>GD no está activa. Sin ella, no se pueden realizar conversiones. Soluciones:</p>
                                        <ul>
                                            <li><strong>Local (XAMPP):</strong> Abre <code>php.ini</code>, busca <code>;extension=gd</code>, quita el punto y coma (<code>;</code>) y reinicia Apache.</li>
                                            <li><strong>Hosting/cPanel:</strong> Ve a "Seleccionar versión de PHP" -> pestaña "Extensiones" y activa <strong>gd</strong>.</li>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="status-item">
                            <strong><?php esc_html_e( 'Imagick Library:', 'servitechnology-webp-converter' ); ?></strong> 
                            <span><?php echo $imagick_active ? 'Instalada 🟢' : 'No detectada 🔴'; ?></span>
                            <div class="servitech-tooltip">
                                <span class="dashicons dashicons-editor-help servitech-help-icon"></span>
                                <div class="servitech-tooltip-text">
                                    <strong>Librería Imagick</strong>
                                    <?php if ( $imagick_active ) : ?>
                                        <p>La librería Imagick está activa. Ofrece una mejor calidad de compresión y un procesamiento más rápido de imágenes.</p>
                                    <?php else : ?>
                                        <p>Imagick no está activa. No es obligatoria (GD se usará en su lugar), pero es altamente recomendada. Soluciones:</p>
                                        <ul>
                                            <li><strong>Hosting/cPanel:</strong> Ve a "Seleccionar versión de PHP" -> "Extensiones" y marca la casilla <strong>imagick</strong>.</li>
                                            <li><strong>Local (XAMPP):</strong> Requiere instalar la extensión php_imagick manualmente. Si no la necesitas, puedes ignorar esta advertencia.</li>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="status-item">
                            <strong><?php esc_html_e( 'Native WebP Support:', 'servitechnology-webp-converter' ); ?></strong> 
                            <span><?php echo $server_supports_webp ? 'Habilitado 🟢' : 'No disponible 🔴'; ?></span>
                            <div class="servitech-tooltip">
                                <span class="dashicons dashicons-editor-help servitech-help-icon"></span>
                                <div class="servitech-tooltip-text">
                                    <strong>Soporte WebP Nativo</strong>
                                    <?php if ( $server_supports_webp ) : ?>
                                        <p>¡Todo listo! Tu servidor tiene soporte nativo para codificar imágenes a formato WebP utilizando las librerías activas (GD o Imagick).</p>
                                    <?php else : ?>
                                        <p>Tu servidor no tiene soporte nativo de WebP. Soluciones:</p>
                                        <ul>
                                            <li>Asegúrate de que la extensión <strong>GD</strong> o <strong>Imagick</strong> esté habilitada en la configuración de PHP.</li>
                                            <li>Verifica que la versión de PHP sea 7.4 o superior.</li>
                                            <li>Si estás en un hosting compartido, solicita soporte para habilitar el formato WebP en PHP.</li>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ( ! $server_supports_webp ) : ?>
                        <div class="alert-warning">
                            <strong>⚠️ ATENCIÓN:</strong> Tu servidor local o host no tiene el soporte WebP activo. 
                            Si utilizas XAMPP en Windows, puedes habilitarlo abriendo tu archivo <code>php.ini</code>, buscando la línea <code>;extension=gd</code>, quitando el punto y coma (<code>;</code>) del inicio y reiniciando el servicio de Apache en el panel de control de XAMPP.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. Menú de Pestañas (Tabs) -->
                <h2 class="nav-tab-wrapper">
                    <a href="#tab-settings" class="nav-tab nav-tab-active" onclick="switchTab(event, 'tab-settings')"><?php esc_html_e( 'General Settings', 'servitechnology-webp-converter' ); ?></a>
                    <a href="#tab-gallery" class="nav-tab" onclick="switchTab(event, 'tab-gallery')"><?php esc_html_e( 'Conversion Gallery', 'servitechnology-webp-converter' ); ?></a>
                    <a href="#tab-banner-creator" class="nav-tab" onclick="switchTab(event, 'tab-banner-creator')"><?php esc_html_e( 'Editor / Crop Images', 'servitechnology-webp-converter' ); ?></a>
                    <a href="#tab-bg-remover" class="nav-tab" onclick="switchTab(event, 'tab-bg-remover')"><?php esc_html_e( 'Remove Background (AI) ✨', 'servitechnology-webp-converter' ); ?></a>
                </h2>

                <!-- 3. Contenido de Pestaña: Ajustes Generales -->
                <div id="tab-settings" class="tab-content" style="display: block;">
                    <div class="servitech-card">
                        <form method="post" action="options.php">
                            <?php settings_fields( 'servitech_webp_options_group' ); ?>
                            <table class="form-table">
                                <tr valign="top">
                                    <th scope="row"><?php esc_html_e( 'Default WebP Quality', 'servitechnology-webp-converter' ); ?></th>
                                    <td>
                                        <input type="number" name="servitech_webp_quality" value="<?php echo esc_attr( $global_quality ); ?>" min="1" max="100" class="small-text" /> %
                                        <p class="description"><?php esc_html_e( 'Sets the default compression (Recommended: 80%). A lower percentage reduces file size more but lowers quality.', 'servitechnology-webp-converter' ); ?></p>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row"><?php esc_html_e( 'Conversion on Upload', 'servitechnology-webp-converter' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="servitech_webp_auto_convert" value="yes" <?php checked( $auto_convert, 'yes' ); ?> />
                                            <?php esc_html_e( 'Automatically convert uploaded JPEG/PNG images to the media library.', 'servitechnology-webp-converter' ); ?>
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row"><?php esc_html_e( 'Delete Original File', 'servitechnology-webp-converter' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="servitech_webp_delete_original" value="yes" <?php checked( $delete_original, 'yes' ); ?> />
                                            <?php esc_html_e( 'Delete the original JPG/PNG image after converting to WebP to save disk space.', 'servitechnology-webp-converter' ); ?>
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row"><?php esc_html_e( 'Plugin Language', 'servitechnology-webp-converter' ); ?></th>
                                    <td>
                                        <select name="servitech_webp_language">
                                            <option value="auto" <?php selected( $language, 'auto' ); ?>><?php esc_html_e( 'Auto (Site Default)', 'servitechnology-webp-converter' ); ?></option>
                                            <option value="es" <?php selected( $language, 'es' ); ?>>Español</option>
                                            <option value="en" <?php selected( $language, 'en' ); ?>>English</option>
                                        </select>
                                        <p class="description"><?php esc_html_e( 'Force the plugin UI to display in English or Spanish.', 'servitechnology-webp-converter' ); ?></p>
                                    </td>
                                </tr>
                            </table>
                            <?php submit_button(); ?>
                        </form>
                    </div>
                </div>

                <!-- 4. Contenido de Pestaña: Galería de Conversión -->
                <div id="tab-gallery" class="tab-content" style="display: none;">
                    <!-- Barra de Filtros y Búsqueda -->
                    <div class="gallery-filters">
                        <form method="get" action="">
                            <input type="hidden" name="page" value="servitech-webp-settings" />
                            <input type="hidden" name="tab" value="gallery" />
                            
                            <select name="status_filter" onchange="this.form.submit()">
                                <option value="all" <?php selected( $status_filter, 'all' ); ?>><?php esc_html_e( 'All images', 'servitechnology-webp-converter' ); ?></option>
                                <option value="pending" <?php selected( $status_filter, 'pending' ); ?>><?php esc_html_e( 'Only JPEG/PNG (Pending)', 'servitechnology-webp-converter' ); ?></option>
                                <option value="optimized" <?php selected( $status_filter, 'optimized' ); ?>><?php esc_html_e( 'Only WebP (Optimized)', 'servitechnology-webp-converter' ); ?></option>
                            </select>

                            <input type="search" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Search images...', 'servitechnology-webp-converter' ); ?>" />
                            <input type="submit" class="button" value="Buscar" />
                            
                            <?php if ( ! empty( $s ) || 'all' !== $status_filter ) : ?>
                                <a href="?page=servitech-webp-settings#tab-gallery" class="button button-link"><?php esc_html_e( 'Clear filters', 'servitechnology-webp-converter' ); ?></a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <!-- Tabla/Grilla de la Galería -->
                    <div class="table-responsive">
                        <table class="wp-list-table widefat fixed striped media-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-thumbnail"><?php esc_html_e( 'Thumbnail', 'servitechnology-webp-converter' ); ?></th>
                                    <th scope="col" class="column-title"><?php esc_html_e( 'File', 'servitechnology-webp-converter' ); ?></th>
                                    <th scope="col" class="column-format"><?php esc_html_e( 'Format', 'servitechnology-webp-converter' ); ?></th>
                                    <th scope="col" class="column-status"><?php esc_html_e( 'Status', 'servitechnology-webp-converter' ); ?></th>
                                    <th scope="col" class="column-quality"><?php esc_html_e( 'Output Quality', 'servitechnology-webp-converter' ); ?></th>
                                    <th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'servitechnology-webp-converter' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ( $media_query->have_posts() ) : ?>
                                    <?php while ( $media_query->have_posts() ) : $media_query->the_post(); 
                                        $id = get_the_ID();
                                        $file = get_attached_file( $id );
                                        $mime = get_post_mime_type( $id );
                                        $is_webp = ( 'image/webp' === $mime );
                                        $filename = basename( $file );
                                        $filesize = file_exists( $file ) ? size_format( filesize( $file ) ) : 'N/A';
                                        ?>
                                        <tr id="media-row-<?php echo esc_attr( $id ); ?>">
                                            <td class="column-thumbnail">
                                                <?php echo wp_get_attachment_image( $id, array( 60, 60 ), true, array( 'class' => 'media-preview' ) ); ?>
                                            </td>
                                            <td class="column-title">
                                                <strong><?php the_title(); ?></strong>
                                                <div class="file-meta">
                                                    <span class="filename"><?php echo esc_html( $filename ); ?></span> | 
                                                    <span class="filesize"><?php echo esc_html( $filesize ); ?></span>
                                                </div>
                                            </td>
                                            <td class="column-format">
                                                <span class="format-badge <?php echo esc_attr( str_replace( 'image/', '', $mime ) ); ?>">
                                                    <?php echo esc_html( strtoupper( str_replace( 'image/', '', $mime ) ) ); ?>
                                                </span>
                                            </td>
                                            <td class="column-status">
                                                <?php if ( $is_webp ) : ?>
                                                    <span class="status-badge opt-yes"><?php esc_html_e( 'Optimized 🟢', 'servitechnology-webp-converter' ); ?></span>
                                                <?php else : ?>
                                                    <span class="status-badge opt-no"><?php esc_html_e( 'Pending 🟡', 'servitechnology-webp-converter' ); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="column-quality">
                                                <?php if ( ! $is_webp ) : ?>
                                                    <input type="number" id="quality-input-<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $global_quality ); ?>" min="1" max="100" class="quality-picker" /> %
                                                <?php else : ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="column-actions">
                                                <?php if ( ! $is_webp ) : ?>
                                                    <button class="button button-primary convert-btn" 
                                                            data-id="<?php echo esc_attr( $id ); ?>" 
                                                            onclick="convertImage(this)">
                                                        <?php esc_html_e( 'Convert to WebP 🚀', 'servitechnology-webp-converter' ); ?>
                                                    </button>
                                                <?php else : ?>
                                                    <span class="success-check"><?php esc_html_e( '✓ Redesigned', 'servitechnology-webp-converter' ); ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; wp_reset_postdata(); ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="6" class="text-center"><?php esc_html_e( 'No compatible images found in the library.', 'servitechnology-webp-converter' ); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <?php if ( $total_pages > 1 ) : ?>
                        <div class="tablenav">
                            <div class="tablenav-pages">
                                <span class="displaying-num"><?php echo esc_html( $media_query->found_posts ); ?> <?php esc_html_e( 'items', 'servitechnology-webp-converter' ); ?></span>
                                <span class="pagination-links">
                                    <?php if ( $paged > 1 ) : ?>
                                        <a class="prev-page button" href="?page=servitech-webp-settings&paged=<?php echo esc_attr( $paged - 1 ); ?>&status_filter=<?php echo esc_attr( $status_filter ); ?>&s=<?php echo esc_attr( $s ); ?>#tab-gallery">‹</a>
                                    <?php endif; ?>
                                    <span class="paging-input">
                                        <span class="current-page"><?php echo esc_html( $paged ); ?></span> <?php esc_html_e( 'of', 'servitechnology-webp-converter' ); ?> <span class="total-pages"><?php echo esc_html( $total_pages ); ?></span>
                                    </span>
                                    <?php if ( $paged < $total_pages ) : ?>
                                        <a class="next-page button" href="?page=servitech-webp-settings&paged=<?php echo esc_attr( $paged + 1 ); ?>&status_filter=<?php echo esc_attr( $status_filter ); ?>&s=<?php echo esc_attr( $s ); ?>#tab-gallery">›</a>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 5. Contenido de Pestaña: Editor / Recortar Imágenes -->
                <div id="tab-banner-creator" class="tab-content" style="display: none;">
                    <link rel="stylesheet" href="https://unpkg.com/cropperjs@1.6.1/dist/cropper.css">
                    <script src="https://unpkg.com/cropperjs@1.6.1/dist/cropper.js"></script>

                    <!-- Tarjeta informativa de imagen guardada con éxito -->
                    <div id="banner-success-alert" class="banner-success-card" style="display: none;">
                        <div class="banner-success-header">
                            <span class="dashicons dashicons-yes-alt" style="font-size: 20px; width: 20px; height: 20px; color: #10b981;"></span>
                            <span id="banner-success-msg"><?php esc_html_e( 'Image saved successfully!', 'servitechnology-webp-converter' ); ?></span>
                        </div>
                        <div style="font-size: 13px; color: #065f46; display: flex; flex-direction: column; gap: 4px;">
                            <div><strong><?php esc_html_e( 'File Name:', 'servitechnology-webp-converter' ); ?></strong> <span id="banner-success-filename"></span></div>
                            <div><strong><?php esc_html_e( 'WebP Path:', 'servitechnology-webp-converter' ); ?></strong> <a href="" id="banner-success-link" target="_blank" style="color: #047857; text-decoration: underline; font-weight: 600;"><?php esc_html_e( 'View image in Media Library ↗', 'servitechnology-webp-converter' ); ?></a></div>
                        </div>
                    </div>

                    <!-- Vista de selección inicial -->
                    <div id="banner-selector-view" class="banner-creator-box">
                        <span class="dashicons dashicons-images-alt2" style="font-size: 64px; width: 64px; height: 64px; color: #cbd5e1; margin-bottom: 15px;"></span>
                        <h3 style="margin: 0 0 10px 0; font-size: 18px; color: #334155;"><?php esc_html_e( 'Select an image', 'servitechnology-webp-converter' ); ?></h3>
                        <p style="color: #64748b; font-size: 13px; max-width: 450px; margin: 0 0 20px 0; text-align: center; line-height: 1.5;"><?php esc_html_e( 'Upload or select a photo from the media library to crop, resize, and scale it according to your needs.', 'servitechnology-webp-converter' ); ?></p>
                        <button class="button button-primary button-large" id="btn-select-banner-image"><?php esc_html_e( 'Select Image', 'servitechnology-webp-converter' ); ?></button>
                    </div>

                    <!-- Vista de edición de recorte -->
                    <div id="banner-editor-view" style="display: none;">
                        <div class="banner-editor-layout">
                            <!-- Visor de recorte -->
                            <div class="banner-crop-container">
                                <img id="banner-crop-image" src="" alt="Recorte de banner" style="max-width: 100%; display: block;">
                            </div>
                            
                            <!-- Controles laterales -->
                            <div class="banner-controls-panel">
                                <h4 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 700; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;"><?php esc_html_e( 'Crop Settings', 'servitechnology-webp-converter' ); ?></h4>
                                
                                <!-- Presets -->
                                <div class="control-group">
                                    <label class="control-label"><?php esc_html_e( 'Aspect and Dimensions:', 'servitechnology-webp-converter' ); ?></label>
                                    <div class="aspect-ratio-buttons">
                                        <button type="button" class="aspect-btn active" data-ratio="3.2" data-w="1920" data-h="600">1920 × 600 px (3.2:1)</button>
                                        <button type="button" class="aspect-btn" data-ratio="2.4" data-w="1920" data-h="800">1920 × 800 px (2.4:1)</button>
                                        <button type="button" class="aspect-btn" data-ratio="2.4" data-w="1200" data-h="500">1200 × 500 px (2.4:1)</button>
                                        <button type="button" class="aspect-btn" data-ratio="2.0" data-w="1200" data-h="600">1200 × 600 px (2.0:1)</button>
                                        <button type="button" class="aspect-btn" data-ratio="3.0" data-w="1800" data-h="600"><?php esc_html_e( '3:1 Ratio', 'servitechnology-webp-converter' ); ?></button>
                                        <button type="button" class="aspect-btn" data-ratio="1.77777777778" data-w="1920" data-h="1080"><?php esc_html_e( '16:9 Ratio', 'servitechnology-webp-converter' ); ?></button>
                                        <button type="button" class="aspect-btn" data-ratio="1.33333333333" data-w="1024" data-h="768"><?php esc_html_e( '4:3 Ratio', 'servitechnology-webp-converter' ); ?></button>
                                        <button type="button" class="aspect-btn" data-ratio="1.0" data-w="1000" data-h="1000"><?php esc_html_e( '1:1 Ratio', 'servitechnology-webp-converter' ); ?></button>
                                        <button type="button" class="aspect-btn" data-ratio="custom" data-w="1200" data-h="600"><?php esc_html_e( 'Custom px', 'servitechnology-webp-converter' ); ?></button>
                                        <button type="button" class="aspect-btn" data-ratio="free" data-w="" data-h=""><?php esc_html_e( 'Free Ratio', 'servitechnology-webp-converter' ); ?></button>
                                    </div>
                                </div>

                                <!-- Inputs personalizados -->
                                <div class="control-group custom-dimensions-group" style="display: none;">
                                    <label class="control-label"><?php esc_html_e( 'Custom Output Size:', 'servitechnology-webp-converter' ); ?></label>
                                    <div style="display: flex; gap: 8px; align-items: center;">
                                        <input type="number" id="banner-custom-width" value="1200" placeholder="<?php esc_attr_e( 'Width (px)', 'servitechnology-webp-converter' ); ?>" style="width: 100%; height: 32px;" min="50">
                                        <span style="color: #64748b; font-size: 14px;">×</span>
                                        <input type="number" id="banner-custom-height" value="600" placeholder="<?php esc_attr_e( 'Height (px)', 'servitechnology-webp-converter' ); ?>" style="width: 100%; height: 32px;" min="50">
                                    </div>
                                    <p class="description" style="margin: 0; font-size: 11px; color: #64748b;"><?php esc_html_e( 'Enter the dimensions to force the final scale.', 'servitechnology-webp-converter' ); ?></p>
                                </div>

                                <!-- Nombre del archivo -->
                                <div class="control-group">
                                    <label class="control-label" for="banner-filename">Nombre del Archivo:</label>
                                    <input type="text" id="banner-filename" style="width: 100%; height: 32px;" placeholder="banner-imagen.webp">
                                    <p class="description" style="margin: 0; font-size: 11px; color: #64748b;"><?php esc_html_e( 'The file will be saved in WebP format.', 'servitechnology-webp-converter' ); ?></p>
                                </div>

                                <!-- Calidad de imagen -->
                                <div class="control-group">
                                    <label class="control-label"><?php esc_html_e( 'WebP Quality (Compression):', 'servitechnology-webp-converter' ); ?></label>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <input type="range" id="banner-quality-range" min="10" max="100" value="80" style="flex: 1; margin: 0; height: 18px;">
                                        <span id="banner-quality-value" style="font-weight: 700; font-size: 13px; min-width: 32px; text-align: right; color: #334155;">80%</span>
                                    </div>
                                </div>

                                <div style="margin-top: 15px; display: flex; flex-direction: column; gap: 8px;">
                                    <button type="button" class="button button-primary button-large" id="btn-save-banner" style="display: flex; align-items: center; justify-content: center; gap: 8px; font-weight: 700; height: 36px;">
                                        <?php esc_html_e( 'Generate and Save WebP 🚀', 'servitechnology-webp-converter' ); ?>
                                    </button>
                                    <button type="button" class="button" id="btn-cancel-banner" style="color: #f43f5e; border-color: #fca5a5; display: flex; align-items: center; justify-content: center; gap: 5px; height: 36px;">
                                        <?php esc_html_e( 'Cancel / Change Image ✕', 'servitechnology-webp-converter' ); ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. Contenido de Pestaña: Quitar Fondo (IA) -->
                <div id="tab-bg-remover" class="tab-content" style="display: none;">
                    <script type="module">
                        import imglyRemoveBackground from "https://esm.sh/@imgly/background-removal@1.4.3";
                        window.imglyRemoveBackground = imglyRemoveBackground;
                    </script>

                    <div id="bgremover-success-alert" class="banner-success-card" style="display: none;">
                        <div class="banner-success-header">
                            <span class="dashicons dashicons-yes-alt" style="font-size: 20px; width: 20px; height: 20px; color: #10b981;"></span>
                            <span id="bgremover-success-msg"><?php esc_html_e( 'Image without background saved successfully!', 'servitechnology-webp-converter' ); ?></span>
                        </div>
                        <div style="font-size: 13px; color: #065f46; display: flex; flex-direction: column; gap: 4px;">
                            <div><strong><?php esc_html_e( 'File Name:', 'servitechnology-webp-converter' ); ?></strong> <span id="bgremover-success-filename"></span></div>
                            <div><strong><?php esc_html_e( 'WebP Path:', 'servitechnology-webp-converter' ); ?></strong> <a href="" id="bgremover-success-link" target="_blank" style="color: #047857; text-decoration: underline; font-weight: 600;"><?php esc_html_e( 'View image in Media Library ↗', 'servitechnology-webp-converter' ); ?></a></div>
                        </div>
                    </div>

                    <div id="bgremover-selector-view" class="banner-creator-box">
                        <span class="dashicons dashicons-visibility" style="font-size: 64px; width: 64px; height: 64px; color: #cbd5e1; margin-bottom: 15px;"></span>
                        <h3 style="margin: 0 0 10px 0; font-size: 18px; color: #334155;"><?php esc_html_e( 'Select an image', 'servitechnology-webp-converter' ); ?></h3>
                        <p style="color: #64748b; font-size: 13px; max-width: 450px; margin: 0 0 20px 0; text-align: center; line-height: 1.5;"><?php esc_html_e( 'Select an image from the library to magically remove the background using AI right in your browser. Ideal for product photos!', 'servitechnology-webp-converter' ); ?></p>
                        <button class="button button-primary button-large" id="btn-select-bgremover-image"><?php esc_html_e( 'Select Image', 'servitechnology-webp-converter' ); ?></button>
                    </div>

                    <div id="bgremover-editor-view" style="display: none;">
                        <div class="banner-editor-layout">
                            <div class="banner-crop-container" style="background: repeating-linear-gradient(45deg, #e2e8f0 25%, transparent 25%, transparent 75%, #e2e8f0 75%, #e2e8f0), repeating-linear-gradient(45deg, #e2e8f0 25%, #f8fafc 25%, #f8fafc 75%, #e2e8f0 75%, #e2e8f0); background-position: 0 0, 9px 9px; background-size: 18px 18px;">
                                <img id="bgremover-preview-image" src="" alt="Vista previa sin fondo" style="max-width: 100%; display: block;">
                            </div>
                            
                            <div class="banner-controls-panel">
                                <h4 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 700; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;"><?php esc_html_e( 'AI Options', 'servitechnology-webp-converter' ); ?></h4>
                                
                                <div class="control-group" id="bgremover-progress-container" style="display: none;">
                                    <label class="control-label"><?php esc_html_e( 'Processing with AI (may take a moment)...', 'servitechnology-webp-converter' ); ?></label>
                                    <div style="background: #e2e8f0; border-radius: 4px; height: 10px; overflow: hidden; margin-top: 5px;">
                                        <div id="bgremover-progress-bar" style="background: #8b5cf6; width: 0%; height: 100%; transition: width 0.2s;"></div>
                                    </div>
                                    <p id="bgremover-progress-text" style="margin: 5px 0 0 0; font-size: 11px; color: #64748b; text-align: right;">0%</p>
                                </div>

                                <div class="control-group">
                                    <label class="control-label" for="bgremover-filename"><?php esc_html_e( 'Output File Name:', 'servitechnology-webp-converter' ); ?></label>
                                    <input type="text" id="bgremover-filename" style="width: 100%; height: 32px;" placeholder="sin-fondo.webp">
                                    <p class="description" style="margin: 0; font-size: 11px; color: #64748b;"><?php esc_html_e( 'The file will be saved as WebP to preserve transparency and size.', 'servitechnology-webp-converter' ); ?></p>
                                </div>

                                <div style="margin-top: 15px; display: flex; flex-direction: column; gap: 8px;">
                                    <button type="button" class="button button-primary button-large" id="btn-process-bgremover" style="display: flex; align-items: center; justify-content: center; gap: 8px; font-weight: 700; height: 36px; background: #8b5cf6; border-color: #7c3aed;">
                                        <?php esc_html_e( '✨ Magically Remove Background', 'servitechnology-webp-converter' ); ?>
                                    </button>
                                    <button type="button" class="button button-primary button-large" id="btn-save-bgremover" style="display: none; align-items: center; justify-content: center; gap: 8px; font-weight: 700; height: 36px;">
                                        <?php esc_html_e( 'Save to Library 🚀', 'servitechnology-webp-converter' ); ?>
                                    </button>
                                    <button type="button" class="button" id="btn-cancel-bgremover" style="color: #f43f5e; border-color: #fca5a5; display: flex; align-items: center; justify-content: center; gap: 5px; height: 36px;">
                                        <?php esc_html_e( 'Cancel / Another Image ✕', 'servitechnology-webp-converter' ); ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barra Lateral con la Tarjeta del Desarrollador -->
            <div class="servitech-sidebar">
                <div class="servitech-card dev-card">
                    <div class="dev-header">
                        <div class="dev-avatar">CR</div>
                        <div class="dev-titles">
                            <h3>Christopher Rivera</h3>
                            <span class="dev-company">Servitechnology</span>
                        </div>
                    </div>
                    
                    <p class="dev-bio">
                        Desarrollador de software especializado en la creación de soluciones a medida, integraciones avanzadas de WooCommerce y optimización de rendimiento web.
                    </p>
                    
                    <hr class="dev-divider">
                    
                    <div class="dev-links">
                        <a href="https://www.servitechnology.cl/" target="_blank" rel="noopener noreferrer" class="dev-link-btn portfolio-btn">
                            <span class="dashicons dashicons-admin-links"></span> Mi Portafolio
                        </a>
                        <a href="https://www.linkedin.com/in/christopher-rivera-a07107260/" target="_blank" rel="noopener noreferrer" class="dev-link-btn linkedin-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg> Perfil de LinkedIn
                        </a>
                        <a href="https://github.com/ChristopherRivera" target="_blank" rel="noopener noreferrer" class="dev-link-btn github-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.332-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/></svg> Perfil de GitHub
                        </a>
                        <a href="mailto:cris.orwen@gmail.com" class="dev-link-btn email-btn">
                            <span class="dashicons dashicons-email"></span> Correo de Contacto
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Estilos de Diseño Premium Incorporados -->
    <style>
        .servitech-webp-wrap {
            max-width: 1200px;
            margin-top: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
        }
        
        /* Layout flex de dos columnas */
        .servitech-layout-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 20px;
        }
        .servitech-main-content {
            flex: 3;
            min-width: 0;
        }
        .servitech-sidebar {
            flex: 1;
            min-width: 300px;
        }
        @media (min-width: 960px) {
            .servitech-layout-container {
                flex-direction: row;
            }
        }

        .servitech-card {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            padding: 24px;
            margin-bottom: 24px;
            transition: all 0.3s ease;
        }
        .status-card {
            border-left: 5px solid #10b981;
        }
        .status-card.status-error {
            border-left: 5px solid #f43f5e;
        }
        
        /* Tarjeta del Desarrollador */
        .dev-card {
            border-top: 4px solid #6366f1;
            background: #fafafa;
        }
        .dev-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        .dev-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #6366f1;
            color: #fff;
            font-weight: 900;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.2);
        }
        .dev-titles h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
        }
        .dev-company {
            font-size: 12px;
            color: #6366f1;
            font-weight: 600;
        }
        .dev-bio {
            font-size: 13px;
            color: #475569;
            line-height: 1.5;
            margin-bottom: 15px;
        }
        .dev-divider {
            border: 0;
            height: 1px;
            background: #e2e8f0;
            margin: 15px 0;
        }
        .dev-links {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .dev-link-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .dev-link-btn span, .dev-link-btn svg {
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .portfolio-btn { background: #6366f1; color: #fff !important; }
        .portfolio-btn:hover { background: #4f46e5; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }
        
        .linkedin-btn { background: #0077b5; color: #fff !important; }
        .linkedin-btn:hover { background: #005f92; box-shadow: 0 4px 12px rgba(0, 119, 181, 0.3); }
        
        .github-btn { background: #1f2937; color: #fff !important; }
        .github-btn:hover { background: #111827; box-shadow: 0 4px 12px rgba(31, 41, 55, 0.3); }
        
        .email-btn { background: #fff; color: #334155 !important; border: 1px solid #cbd5e1; }
        .email-btn:hover { background: #f8fafc; color: #0f172a !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); }

        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .status-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }
        .status-header .badge {
            background: #e6fcf5;
            color: #0ca678;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 8px;
            border-radius: 6px;
        }
        .status-card.status-error .status-header .badge {
            background: #fff5f5;
            color: #f03e3e;
        }
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .status-item {
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .alert-warning {
            background: #fff9db;
            border-left: 4px solid #f59f00;
            padding: 12px 16px;
            margin-top: 15px;
            border-radius: 4px;
            font-size: 13px;
            line-height: 1.5;
            color: #664d03;
        }
        .nav-tab-wrapper {
            margin-bottom: 20px;
            border-bottom: 1px solid #ccd0d4;
        }
        .tab-content {
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .gallery-filters {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            background: #fff;
            padding: 15px;
            border: 1px solid #ccd0d4;
            border-radius: 8px;
        }
        .gallery-filters select, .gallery-filters input[type="search"] {
            height: 32px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        .media-table {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            min-width: 600px;
        }
        .media-preview {
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            object-fit: cover;
            width: 50px;
            height: 50px;
            display: block;
        }
        .file-meta {
            font-size: 11px;
            color: #64748b;
            margin-top: 4px;
        }
        .format-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .format-badge.png { background: #e0f2fe; color: #0369a1; }
        .format-badge.jpeg, .format-badge.jpg { background: #ffedd5; color: #c2410c; }
        .format-badge.webp { background: #dcfce7; color: #15803d; }
        .status-badge {
            font-size: 12px;
            font-weight: 600;
        }
        .quality-picker {
            width: 60px !important;
            height: 28px !important;
            border-radius: 6px !important;
            padding: 2px 6px !important;
            text-align: center;
        }
        .success-check {
            color: #10b981;
            font-weight: bold;
            font-size: 13px;
        }
        .text-muted { color: #94a3b8; }
        .text-center { text-align: center; padding: 24px !important; color: #64748b; }
        
        /* Spinner CSS de Carga */
        .spinner-active {
            position: relative;
            pointer-events: none;
            opacity: 0.7;
        }
        .spinner-active::after {
            content: '';
            position: absolute;
            width: 14px;
            height: 14px;
            top: 50%;
            left: 50%;
            margin-top: -7px;
            margin-left: -7px;
            border: 2px solid transparent;
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Estilos del Creador de Banners */
        .banner-creator-box {
            background: #fff;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 50px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .banner-creator-box:hover {
            border-color: #6366f1;
            background: #f8fafc;
        }
        .banner-editor-layout {
            display: flex;
            flex-direction: column;
            gap: 20px;
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        @media (min-width: 960px) {
            .banner-editor-layout {
                flex-direction: row;
            }
        }
        .banner-crop-container {
            flex: 2;
            background: #f1f5f9;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            min-height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .banner-controls-panel {
            flex: 1;
            min-width: 280px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .control-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .control-label {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .aspect-ratio-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 6px;
        }
        .aspect-btn {
            background: #fff;
            border: 1px solid #cbd5e1;
            padding: 8px 6px;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            border-radius: 6px;
            cursor: pointer;
            text-align: center;
            transition: all 0.2s ease;
        }
        .aspect-btn:hover {
            border-color: #6366f1;
            color: #6366f1;
            background: #f5f3ff;
        }
        .aspect-btn.active {
            background: #6366f1;
            color: #fff;
            border-color: #6366f1;
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.2);
        }
        
        .cropper-line {
            background-color: #6366f1;
        }
        .cropper-point {
            background-color: #6366f1;
        }
        .cropper-bg {
            background-image: repeating-linear-gradient(45deg, #e2e8f0 25%, transparent 25%, transparent 75%, #e2e8f0 75%, #e2e8f0), repeating-linear-gradient(45deg, #e2e8f0 25%, #f8fafc 25%, #f8fafc 75%, #e2e8f0 75%, #e2e8f0);
            background-position: 0 0, 9px 9px;
            background-size: 18px 18px;
        }
        
        .banner-success-card {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            animation: fadeIn 0.3s ease;
        }
        .banner-success-header {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #065f46;
            font-weight: 700;
            font-size: 14px;
        }

        /* Tooltip Container */
        .servitech-tooltip {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }
        
        .servitech-help-icon {
            color: #94a3b8;
            font-size: 16px !important;
            width: 16px !important;
            height: 16px !important;
            transition: color 0.2s ease;
            vertical-align: middle;
        }
        
        .servitech-tooltip:hover .servitech-help-icon {
            color: #6366f1;
        }
        
        /* Tooltip Text */
        .servitech-tooltip .servitech-tooltip-text {
            visibility: hidden;
            width: 280px;
            background-color: #0f0f1a;
            color: #e2e8f0;
            text-align: left;
            border-radius: 8px;
            padding: 12px 14px;
            position: absolute;
            z-index: 99999;
            bottom: 130%; /* Position above the icon */
            left: 50%;
            transform: translateX(-50%) translateY(10px);
            opacity: 0;
            transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3), 0 4px 6px -4px rgba(0, 0, 0, 0.3);
            border: 1px solid #2d2d3f;
            font-size: 12px;
            line-height: 1.4;
            font-weight: normal;
            pointer-events: none; /* Avoid blocking hover */
        }
        
        /* Tooltip Arrow */
        .servitech-tooltip .servitech-tooltip-text::after {
            content: "";
            position: absolute;
            top: 100%; /* At the bottom of the tooltip */
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: #2d2d3f transparent transparent transparent;
        }

        /* Show on hover */
        .servitech-tooltip:hover .servitech-tooltip-text {
            visibility: visible;
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
        
        /* Tooltip content spacing and lists */
        .servitech-tooltip-text strong {
            color: #fff;
            display: block;
            margin-bottom: 4px;
        }
        .servitech-tooltip-text p {
            margin: 0 0 6px 0 !important;
            color: #e2e8f0;
        }
        .servitech-tooltip-text p:last-child {
            margin-bottom: 0 !important;
        }
        .servitech-tooltip-text ul {
            margin: 6px 0 0 0 !important;
            padding-left: 16px !important;
            list-style-type: disc !important;
        }
        .servitech-tooltip-text li {
            margin-bottom: 4px !important;
            font-size: 11px !important;
            line-height: 1.3 !important;
            color: #cbd5e1;
        }
        .servitech-tooltip-text li:last-child {
            margin-bottom: 0 !important;
        }
    </style>

    <!-- JavaScript del Dashboard e Interactividad AJAX -->
    <script>
        // Función para cambiar de pestañas en la UI
        function switchTab(event, tabId) {
            event.preventDefault();
            
            // Desactivar todas las pestañas
            document.querySelectorAll('.nav-tab').forEach(function(tab) {
                tab.classList.remove('nav-tab-active');
            });
            document.querySelectorAll('.tab-content').forEach(function(content) {
                content.style.display = 'none';
            });
            
            // Activar la seleccionada
            event.currentTarget.classList.add('nav-tab-active');
            document.getElementById(tabId).style.display = 'block';
            
            // Mantener estado en la URL de forma interna
            window.location.hash = tabId;
        }

        // Recuperar pestaña del hash al cargar
        document.addEventListener('DOMContentLoaded', function() {
            var hash = window.location.hash;
            if (hash) {
                var activeTab = document.querySelector('a[href="' + hash + '"]');
                if (activeTab) {
                    activeTab.click();
                }
            }
        });

        // Función para ejecutar la conversión por AJAX
        function convertImage(button) {
            var attachmentId = button.getAttribute('data-id');
            var qualityInput = document.getElementById('quality-input-' + attachmentId);
            var quality = qualityInput ? qualityInput.value : 80;
            var row = document.getElementById('media-row-' + attachmentId);

            // Activar spinner y deshabilitar botón
            button.classList.add('spinner-active');
            button.textContent = '';
            
            var data = new URLSearchParams();
            data.append('action', 'servitech_webp_convert_image');
            data.append('attachment_id', attachmentId);
            data.append('quality', quality);
            data.append('security', '<?php echo esc_js( wp_create_nonce( "servitech_webp_nonce" ) ); ?>');

            fetch(ajaxurl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: data
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(result) {
                button.classList.remove('spinner-active');
                
                if (result.success) {
                    // Actualizar fila de la tabla dinámicamente
                    // 1. Cambiar el formato en la columna formato
                    var formatCol = row.querySelector('.column-format');
                    if (formatCol) {
                        formatCol.innerHTML = '<span class="format-badge webp">WEBP</span>';
                    }
                    
                    // 2. Cambiar badge en la columna de estado
                    var statusCol = row.querySelector('.column-status');
                    if (statusCol) {
                        statusCol.innerHTML = '<span class="status-badge opt-yes"><?php esc_html_e( 'Optimized 🟢', 'servitechnology-webp-converter' ); ?></span>';
                    }

                    // 3. Ocultar el selector de calidad
                    var qualityCol = row.querySelector('.column-quality');
                    if (qualityCol) {
                        qualityCol.innerHTML = '<span class="text-muted">—</span>';
                    }

                    // 4. Cambiar el botón por texto de éxito
                    var actionCol = row.querySelector('.column-actions');
                    if (actionCol) {
                        actionCol.innerHTML = '<span class="success-check"><?php esc_html_e( '✓ Redesigned', 'servitechnology-webp-converter' ); ?></span>';
                    }

                    // 5. Actualizar el nombre de archivo en la columna de metadatos
                    var filenameEl = row.querySelector('.filename');
                    if (filenameEl && result.data.filename) {
                        filenameEl.textContent = result.data.filename;
                    }
                } else {
                    button.textContent = 'Reintentar 🚀';
                    alert('Error: ' + (result.data.message || 'Ocurrió un error desconocido.'));
                }
            })
            .catch(function(error) {
                button.classList.remove('spinner-active');
                button.textContent = 'Reintentar 🚀';
                alert('Error de conexión al servidor.');
                console.error(error);
            });
        }

        // --- Creador de Banners JS Logic ---
        var bannerCropperInstance = null;
        var selectedBannerImageUrl = null;
        var selectedBannerFilename = '';
        var activeRatio = 3.2; // default (1920/600)
        var activeTargetW = 1920;
        var activeTargetH = 600;

        document.addEventListener('DOMContentLoaded', function() {
            var btnSelect = document.getElementById('btn-select-banner-image');
            var btnCancel = document.getElementById('btn-cancel-banner');
            var btnSave = document.getElementById('btn-save-banner');
            var bannerImg = document.getElementById('banner-crop-image');
            var qualityRange = document.getElementById('banner-quality-range');
            var qualityValue = document.getElementById('banner-quality-value');
            var filenameInput = document.getElementById('banner-filename');
            var aspectBtns = document.querySelectorAll('.aspect-btn');
            var customWidthInput = document.getElementById('banner-custom-width');
            var customHeightInput = document.getElementById('banner-custom-height');
            var customGroup = document.querySelector('.custom-dimensions-group');

            // Actualizar valor de calidad dinámicamente
            if (qualityRange && qualityValue) {
                qualityRange.addEventListener('input', function() {
                    qualityValue.textContent = qualityRange.value + '%';
                });
            }

            // Selector de Imagen usando WordPress Media Library Frame
            if (btnSelect) {
                btnSelect.addEventListener('click', function(e) {
                    e.preventDefault();

                    var frame = wp.media({
                        title: 'Seleccionar Imagen para Banner',
                        button: {
                            text: 'Usar esta imagen'
                        },
                        multiple: false,
                        library: {
                            type: 'image'
                        }
                    });

                    frame.on('select', function() {
                        var attachment = frame.state().get('selection').first().toJSON();
                        selectedBannerImageUrl = attachment.url;
                        selectedBannerFilename = attachment.filename;

                        // Prefijar nombre para el WebP guardado
                        var originalName = selectedBannerFilename.substring(0, selectedBannerFilename.lastIndexOf('.')) || selectedBannerFilename;
                        if (filenameInput) {
                            filenameInput.value = originalName + '-banner.webp';
                        }

                        // Ocultar selector, mostrar editor
                        document.getElementById('banner-selector-view').style.display = 'none';
                        document.getElementById('banner-editor-view').style.display = 'block';

                        // Limpiar cualquier alerta previa de éxito
                        document.getElementById('banner-success-alert').style.display = 'none';

                        // Inicializar Cropper.js
                        if (bannerImg) {
                            bannerImg.src = selectedBannerImageUrl;
                            
                            // Si ya existe instancia, destruirla primero
                            if (bannerCropperInstance) {
                                bannerCropperInstance.destroy();
                            }

                            // Asegurar que la imagen cargó antes de inicializar Cropper
                            bannerImg.onload = function() {
                                bannerCropperInstance = new Cropper(bannerImg, {
                                    aspectRatio: activeRatio,
                                    viewMode: 1,
                                    autoCropArea: 1,
                                    dragMode: 'move',
                                    responsive: true,
                                    restore: true
                                });
                            };
                        }
                    });

                    frame.open();
                });
            }

            // Cambiar de preset de Aspect Ratio / Proporción
            aspectBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    aspectBtns.forEach(function(b) { b.classList.remove('active'); });
                    btn.classList.add('active');

                    var ratioStr = btn.getAttribute('data-ratio');
                    var targetW = btn.getAttribute('data-w');
                    var targetH = btn.getAttribute('data-h');

                    if (ratioStr === 'free') {
                        activeRatio = NaN;
                        activeTargetW = null;
                        activeTargetH = null;
                        customGroup.style.display = 'none';
                    } else if (ratioStr === 'custom' || !ratioStr) {
                        // Custom ratio
                        customGroup.style.display = 'block';
                        var w = parseInt(customWidthInput.value) || 1200;
                        var h = parseInt(customHeightInput.value) || 600;
                        activeRatio = w / h;
                        activeTargetW = w;
                        activeTargetH = h;
                    } else {
                        // Preset ratio
                        activeRatio = parseFloat(ratioStr);
                        activeTargetW = parseInt(targetW) || null;
                        activeTargetH = parseInt(targetH) || null;
                        customGroup.style.display = 'none';
                    }

                    if (bannerCropperInstance) {
                        bannerCropperInstance.setAspectRatio(activeRatio);
                    }
                });
            });

            // Sincronizar inputs personalizados
            if (customWidthInput && customHeightInput) {
                var updateCustomRatio = function() {
                    var w = parseInt(customWidthInput.value) || 1200;
                    var h = parseInt(customHeightInput.value) || 600;
                    activeRatio = w / h;
                    activeTargetW = w;
                    activeTargetH = h;
                    if (bannerCropperInstance) {
                        bannerCropperInstance.setAspectRatio(activeRatio);
                    }
                };
                customWidthInput.addEventListener('input', updateCustomRatio);
                customHeightInput.addEventListener('input', updateCustomRatio);
            }

            // Cancelar y restaurar vista
            if (btnCancel) {
                btnCancel.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (bannerCropperInstance) {
                        bannerCropperInstance.destroy();
                        bannerCropperInstance = null;
                    }
                    if (bannerImg) {
                        bannerImg.src = '';
                    }
                    document.getElementById('banner-selector-view').style.display = 'flex';
                    document.getElementById('banner-editor-view').style.display = 'none';
                });
            }

            // Guardar Banner recortado y AJAX
            if (btnSave) {
                btnSave.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (!bannerCropperInstance) return;

                    // Deshabilitar botón e inyectar spinner
                    btnSave.classList.add('spinner-active');
                    btnSave.textContent = '';

                    var options = {};
                    // Si hay dimensiones finales predefinidas, forzar escala
                    if (activeTargetW && activeTargetH) {
                        options.width = activeTargetW;
                        options.height = activeTargetH;
                    }

                    // Obtener canvas recortado
                    var canvas = bannerCropperInstance.getCroppedCanvas(options);
                    var quality = parseInt(qualityRange.value) / 100;
                    
                    // Convertir a WebP
                    var base64Data = canvas.toDataURL('image/webp', quality);
                    var filename = filenameInput.value.trim() || 'banner.webp';

                    var data = new URLSearchParams();
                    data.append('action', 'servitech_webp_save_banner');
                    data.append('image_data', base64Data);
                    data.append('filename', filename);
                    data.append('security', '<?php echo esc_js( wp_create_nonce( "servitech_webp_nonce" ) ); ?>');

                    fetch(ajaxurl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: data
                    })
                    .then(function(response) {
                        return response.json();
                    })
                    .then(function(result) {
                        btnSave.classList.remove('spinner-active');
                        btnSave.textContent = '<?php esc_html_e( 'Generate and Save WebP 🚀', 'servitechnology-webp-converter' ); ?>';

                        if (result.success) {
                            // Limpiar y resetear editor
                            if (bannerCropperInstance) {
                                bannerCropperInstance.destroy();
                                bannerCropperInstance = null;
                            }
                            if (bannerImg) {
                                bannerImg.src = '';
                            }

                            // Mostrar vista selector
                            document.getElementById('banner-selector-view').style.display = 'flex';
                            document.getElementById('banner-editor-view').style.display = 'none';

                            // Mostrar alerta de éxito con links
                            var successAlert = document.getElementById('banner-success-alert');
                            document.getElementById('banner-success-filename').textContent = result.data.filename;
                            
                            var successLink = document.getElementById('banner-success-link');
                            // Redireccionar al adjunto en WP admin
                            successLink.href = 'post.php?post=' + result.data.id + '&action=edit';
                            
                            successAlert.style.display = 'block';
                            successAlert.scrollIntoView({ behavior: 'smooth' });
                        } else {
                            alert('Error al guardar el banner: ' + (result.data.message || 'Error desconocido.'));
                        }
                    })
                    .catch(function(error) {
                        btnSave.classList.remove('spinner-active');
                        btnSave.textContent = '<?php esc_html_e( 'Generate and Save WebP 🚀', 'servitechnology-webp-converter' ); ?>';
                        alert('Error de red al guardar el banner.');
                        console.error(error);
                    });
                });
            }

            // --- Quitar Fondo (IA) JS Logic ---
            var selectedBgRemoverImageUrl = null;
            var selectedBgRemoverFilename = '';
            var bgRemoverCanvasDataUrl = null;

            var btnSelectBg = document.getElementById('btn-select-bgremover-image');
            var btnCancelBg = document.getElementById('btn-cancel-bgremover');
            var btnProcessBg = document.getElementById('btn-process-bgremover');
            var btnSaveBg = document.getElementById('btn-save-bgremover');
            var bgImg = document.getElementById('bgremover-preview-image');
            var filenameInputBg = document.getElementById('bgremover-filename');
            var progressContainer = document.getElementById('bgremover-progress-container');
            var progressBar = document.getElementById('bgremover-progress-bar');
            var progressText = document.getElementById('bgremover-progress-text');

            if (btnSelectBg) {
                btnSelectBg.addEventListener('click', function(e) {
                    e.preventDefault();
                    var frame = wp.media({
                        title: 'Seleccionar Imagen para Quitar Fondo',
                        button: { text: 'Usar esta imagen' },
                        multiple: false,
                        library: { type: 'image' }
                    });

                    frame.on('select', function() {
                        var attachment = frame.state().get('selection').first().toJSON();
                        selectedBgRemoverImageUrl = attachment.url;
                        selectedBgRemoverFilename = attachment.filename;

                        var originalName = selectedBgRemoverFilename.substring(0, selectedBgRemoverFilename.lastIndexOf('.')) || selectedBgRemoverFilename;
                        if (filenameInputBg) {
                            filenameInputBg.value = originalName + '-sin-fondo.webp';
                        }

                        document.getElementById('bgremover-selector-view').style.display = 'none';
                        document.getElementById('bgremover-editor-view').style.display = 'block';
                        document.getElementById('bgremover-success-alert').style.display = 'none';
                        
                        btnProcessBg.style.display = 'flex';
                        btnSaveBg.style.display = 'none';
                        bgRemoverCanvasDataUrl = null;

                        if (bgImg) {
                            bgImg.src = selectedBgRemoverImageUrl;
                        }
                    });
                    frame.open();
                });
            }

            if (btnCancelBg) {
                btnCancelBg.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('bgremover-selector-view').style.display = 'flex';
                    document.getElementById('bgremover-editor-view').style.display = 'none';
                    progressContainer.style.display = 'none';
                    btnProcessBg.classList.remove('spinner-active');
                    btnProcessBg.textContent = '<?php esc_html_e( '✨ Magically Remove Background', 'servitechnology-webp-converter' ); ?>';
                });
            }

            if (btnProcessBg) {
                btnProcessBg.addEventListener('click', async function(e) {
                    e.preventDefault();
                    if (!selectedBgRemoverImageUrl || !window.imglyRemoveBackground) {
                        if (!window.imglyRemoveBackground) alert("La librería de IA aún no ha cargado. Espera unos segundos o verifica tu conexión a internet.");
                        return;
                    }

                    btnProcessBg.classList.add('spinner-active');
                    btnProcessBg.textContent = '';
                    progressContainer.style.display = 'block';
                    progressBar.style.width = '0%';
                    progressText.textContent = '0%';

                    try {
                        const config = {
                            publicPath: 'https://unpkg.com/@imgly/background-removal-data@1.4.3/dist/',
                            progress: (key, current, total) => {
                                const percent = Math.round((current / total) * 100);
                                progressBar.style.width = percent + '%';
                                progressText.textContent = percent + '%';
                            }
                        };

                        const blob = await imglyRemoveBackground(selectedBgRemoverImageUrl, config);
                        const url = URL.createObjectURL(blob);
                        bgImg.src = url;

                        // Create canvas to convert to webp data URL
                        const tempImg = new Image();
                        tempImg.onload = function() {
                            const canvas = document.createElement('canvas');
                            canvas.width = tempImg.width;
                            canvas.height = tempImg.height;
                            const ctx = canvas.getContext('2d');
                            ctx.drawImage(tempImg, 0, 0);
                            bgRemoverCanvasDataUrl = canvas.toDataURL('image/webp', 0.9);
                            
                            btnProcessBg.style.display = 'none';
                            btnSaveBg.style.display = 'flex';
                            progressContainer.style.display = 'none';
                            btnProcessBg.classList.remove('spinner-active');
                        };
                        tempImg.src = url;

                    } catch (err) {
                        alert('Error al quitar el fondo: ' + err.message);
                        btnProcessBg.classList.remove('spinner-active');
                        btnProcessBg.textContent = '<?php esc_html_e( '✨ Magically Remove Background', 'servitechnology-webp-converter' ); ?>';
                        progressContainer.style.display = 'none';
                    }
                });
            }

            if (btnSaveBg) {
                btnSaveBg.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (!bgRemoverCanvasDataUrl) return;

                    btnSaveBg.classList.add('spinner-active');
                    btnSaveBg.textContent = '';

                    var data = new URLSearchParams();
                    data.append('action', 'servitech_webp_save_banner');
                    data.append('image_data', bgRemoverCanvasDataUrl);
                    data.append('filename', filenameInputBg.value.trim() || 'sin-fondo.webp');
                    data.append('security', '<?php echo esc_js( wp_create_nonce( "servitech_webp_nonce" ) ); ?>');

                    fetch(ajaxurl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: data
                    })
                    .then(function(response) {
                        return response.json();
                    })
                    .then(function(result) {
                        btnSaveBg.classList.remove('spinner-active');
                        btnSaveBg.textContent = '<?php esc_html_e( 'Save to Library 🚀', 'servitechnology-webp-converter' ); ?>';

                        if (result.success) {
                            document.getElementById('bgremover-selector-view').style.display = 'flex';
                            document.getElementById('bgremover-editor-view').style.display = 'none';

                            var successAlert = document.getElementById('bgremover-success-alert');
                            document.getElementById('bgremover-success-filename').textContent = result.data.filename;
                            document.getElementById('bgremover-success-link').href = 'post.php?post=' + result.data.id + '&action=edit';
                            
                            successAlert.style.display = 'block';
                            successAlert.scrollIntoView({ behavior: 'smooth' });
                        } else {
                            alert('Error: ' + (result.data.message || 'Error desconocido.'));
                        }
                    })
                    .catch(function(err) {
                        btnSaveBg.classList.remove('spinner-active');
                        btnSaveBg.textContent = '<?php esc_html_e( 'Save to Library 🚀', 'servitechnology-webp-converter' ); ?>';
                        alert('Error de red al guardar.');
                        console.error(err);
                    });
                });
            }

        });
    </script>
    <?php
}
