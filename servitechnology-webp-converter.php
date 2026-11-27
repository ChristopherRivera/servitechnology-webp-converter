<?php
/**
 * Plugin Name: Servitechnology WebP Converter
 * Description: Convierte automáticamente imágenes JPEG y PNG a WebP al subirlas, y ofrece una galería interactiva para optimizar imágenes existentes y sus miniaturas (thumbnails).
 * Version: 1.1.0
 * Author: Christopher Rivera
 * License: GPLv2 or later
 * Text Domain: servitechnology-webp-converter
 *
 * @package Servitechnology_WebP_Converter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Definir constantes del plugin
define( 'SERVITECH_WEBP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SERVITECH_WEBP_URL', plugin_dir_url( __FILE__ ) );
define( 'SERVITECH_WEBP_VERSION', '1.1.0' );

// 1. Cargar archivos requeridos
require_once SERVITECH_WEBP_PATH . 'converter-helper.php';
require_once SERVITECH_WEBP_PATH . 'admin-settings.php';

// 1.5. Cargar dominio de texto y traducciones personalizadas
add_action( 'plugins_loaded', 'servitech_webp_load_textdomain' );
function servitech_webp_load_textdomain() {
    load_plugin_textdomain( 'servitechnology-webp-converter', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
}

add_filter( 'gettext', 'servitech_webp_custom_translations', 10, 3 );
function servitech_webp_custom_translations( $translated_text, $text, $domain ) {
    if ( $domain !== 'servitechnology-webp-converter' ) {
        return $translated_text;
    }

    static $resolved_lang = null;
    if ( $resolved_lang === null ) {
        $lang = get_option( 'servitech_webp_language', 'auto' );
        if ( $lang === 'auto' ) {
            $locale = get_locale();
            $resolved_lang = ( strpos( $locale, 'es_' ) === 0 ) ? 'es' : 'en';
        } else {
            $resolved_lang = $lang;
        }
    }

    if ( $resolved_lang === 'es' ) {
        static $translations = null;
        if ( $translations === null ) {
            $dict_path = plugin_dir_path( __FILE__ ) . 'languages/translations.php';
            if ( file_exists( $dict_path ) ) {
                $dict = include $dict_path;
                $translations = isset( $dict['es'] ) ? $dict['es'] : array();
            } else {
                $translations = array();
            }
        }
        if ( isset( $translations[ $text ] ) ) {
            return $translations[ $text ];
        }
    }

    return $translated_text;
}

// 2. Registro del hook para conversión AUTOMÁTICA en la subida
add_filter( 'wp_handle_upload', 'servitech_webp_auto_convert_on_upload' );
function servitech_webp_auto_convert_on_upload( $upload ) {
    // Verificar si la conversión automática está habilitada (por defecto sí)
    $auto_convert = get_option( 'servitech_webp_auto_convert', 'yes' );
    if ( 'yes' !== $auto_convert ) {
        return $upload;
    }

    $file_path = $upload['file'];
    $file_type = $upload['type'];

    // Solo procesar JPEG y PNG
    if ( ! in_array( $file_type, array( 'image/jpeg', 'image/png' ) ) ) {
        return $upload;
    }

    // Verificar si el servidor soporta WebP
    if ( ! Servitech_WebP_Converter_Helper::server_supports_webp() ) {
        return $upload;
    }

    $global_quality = max( 1, min( 100, (int) get_option( 'servitech_webp_quality', 80 ) ) );
    $delete_original = get_option( 'servitech_webp_delete_original', 'yes' ) === 'yes';

    // Realizar la conversión usando nuestro helper
    $result = Servitech_WebP_Converter_Helper::convert_file_to_webp( $file_path, $global_quality, $delete_original );

    if ( $result && ! is_wp_error( $result ) ) {
        $upload['file'] = $result['path'];
        $upload['url']  = str_replace( basename( $upload['url'] ), basename( $result['path'] ), $upload['url'] );
        $upload['type'] = 'image/webp';
    }

    return $upload;
}

// 3. Registrar el endpoint AJAX para la galería interactiva
add_action( 'wp_ajax_servitech_webp_convert_image', 'servitech_webp_ajax_convert_image_handler' );
function servitech_webp_ajax_convert_image_handler() {
    // Validar seguridad mediante nonce
    check_ajax_referer( 'servitech_webp_nonce', 'security' );

    // Validar permisos del usuario
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Permisos insuficientes.' ) );
    }

    $attachment_id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
    $quality       = isset( $_POST['quality'] ) ? max( 1, min( 100, intval( $_POST['quality'] ) ) ) : 80;

    if ( ! $attachment_id ) {
        wp_send_json_error( array( 'message' => 'ID de adjunto no válido.' ) );
    }

    // Realizar conversión y regeneración
    $status = Servitech_WebP_Converter_Helper::convert_attachment_to_webp( $attachment_id, $quality );

    if ( is_wp_error( $status ) ) {
        wp_send_json_error( array( 'message' => $status->get_error_message() ) );
    }

    wp_send_json_success( array(
        'message'  => '¡Imagen optimizada exitosamente a WebP!',
        'new_url'  => wp_get_attachment_url( $attachment_id ),
        'filename' => basename( get_attached_file( $attachment_id ) )
    ) );
}

// 4. Encolar scripts en el panel de administración
add_action( 'admin_enqueue_scripts', 'servitech_webp_admin_enqueue_media' );
function servitech_webp_admin_enqueue_media( $hook ) {
    if ( 'toplevel_page_servitech-webp-settings' === $hook ) {
        wp_enqueue_media();
    }
}

// 5. Endpoint AJAX para guardar el banner recortado como WebP
add_action( 'wp_ajax_servitech_webp_save_banner', 'servitech_webp_ajax_save_banner_handler' );
function servitech_webp_ajax_save_banner_handler() {
    // Validar seguridad mediante nonce
    check_ajax_referer( 'servitech_webp_nonce', 'security' );

    // Validar permisos del usuario
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Permisos insuficientes.' ) );
    }

    $image_data = isset( $_POST['image_data'] ) ? wp_unslash( $_POST['image_data'] ) : '';
    $filename   = isset( $_POST['filename'] ) ? sanitize_text_field( wp_unslash( $_POST['filename'] ) ) : '';

    if ( empty( $image_data ) || ! is_string( $image_data ) ) {
        wp_send_json_error( array( 'message' => 'No se recibieron datos de la imagen.' ) );
    }

    // Permitir únicamente formatos de imagen rasterizados seguros (bloquear SVG u otros)
    if ( preg_match( '/^data:image\/(webp|png|jpeg|jpg);base64,/', $image_data, $type ) ) {
        $declared_ext = strtolower( $type[1] );
        $raw_base64   = substr( $image_data, strpos( $image_data, ',' ) + 1 );
    } else {
        wp_send_json_error( array( 'message' => 'Formato de imagen no válido. Solo se permiten WebP, PNG o JPEG.' ) );
    }

    $decoded_data = base64_decode( $raw_base64, true );
    if ( false === $decoded_data || empty( $decoded_data ) ) {
        wp_send_json_error( array( 'message' => 'Fallo al decodificar la imagen.' ) );
    }

    // Limitar tamaño máximo a 15 MB para evitar agotamiento de memoria/disco
    if ( strlen( $decoded_data ) > 15 * 1024 * 1024 ) {
        wp_send_json_error( array( 'message' => 'La imagen excede el tamaño máximo permitido (15 MB).' ) );
    }

    // Verificar firma binaria real de imagen (evita subir archivos maliciosos disfrazados)
    $img_info = @getimagesizefromstring( $decoded_data );
    $allowed_mimes = array( 'image/webp', 'image/png', 'image/jpeg' );
    if ( false === $img_info || empty( $img_info['mime'] ) || ! in_array( $img_info['mime'], $allowed_mimes, true ) ) {
        wp_send_json_error( array( 'message' => 'El contenido recibido no corresponde a una imagen válida.' ) );
    }

    // Asegurarse de que el nombre del archivo termina en .webp
    if ( empty( $filename ) ) {
        $filename = 'banner-' . time() . '.webp';
    } else {
        $path_info = pathinfo( $filename );
        $base_name = ! empty( $path_info['filename'] ) ? $path_info['filename'] : 'banner-' . time();
        $filename  = $base_name . '.webp';
    }
    $filename = sanitize_file_name( $filename );

    $upload_dir = wp_upload_dir();
    if ( ! empty( $upload_dir['error'] ) ) {
        wp_send_json_error( array( 'message' => 'Error de directorio de subidas: ' . $upload_dir['error'] ) );
    }

    // Si los bytes reales son PNG o JPEG, escribir temporal y convertir a WebP real en el servidor
    if ( 'image/webp' !== $img_info['mime'] ) {
        $tmp_ext      = ( 'image/png' === $img_info['mime'] ) ? '.png' : '.jpg';
        $tmp_name     = wp_unique_filename( $upload_dir['path'], pathinfo( $filename, PATHINFO_FILENAME ) . $tmp_ext );
        $tmp_filepath = $upload_dir['path'] . '/' . $tmp_name;

        if ( false === file_put_contents( $tmp_filepath, $decoded_data ) ) {
            wp_send_json_error( array( 'message' => 'No se pudo escribir el archivo temporal en el disco.' ) );
        }

        $quality = max( 1, min( 100, (int) get_option( 'servitech_webp_quality', 80 ) ) );
        $conv    = Servitech_WebP_Converter_Helper::convert_file_to_webp( $tmp_filepath, $quality, true );
        if ( is_wp_error( $conv ) ) {
            @unlink( $tmp_filepath );
            wp_send_json_error( array( 'message' => 'Error convirtiendo imagen a WebP: ' . $conv->get_error_message() ) );
        }
        $filepath = $conv['path'];
    } else {
        $unique_filename = wp_unique_filename( $upload_dir['path'], $filename );
        $filepath        = $upload_dir['path'] . '/' . $unique_filename;

        $write_status = file_put_contents( $filepath, $decoded_data );
        if ( false === $write_status ) {
            wp_send_json_error( array( 'message' => 'No se pudo escribir el archivo en el disco.' ) );
        }
    }

    // Preparar el adjunto para insertarlo en la biblioteca
    $filetype = wp_check_filetype( basename( $filepath ), null );
    $attachment = array(
        'guid'           => $upload_dir['url'] . '/' . basename( $filepath ), 
        'post_mime_type' => $filetype['type'],
        'post_title'     => preg_replace( '/\.[^.]+$/', '', basename( $filepath ) ),
        'post_content'   => '',
        'post_status'    => 'inherit'
    );

    // Insertar el adjunto
    $attach_id = wp_insert_attachment( $attachment, $filepath );
    if ( is_wp_error( $attach_id ) || ! $attach_id ) {
        wp_send_json_error( array( 'message' => 'Error al registrar el archivo en la base de datos.' ) );
    }

    // Generar metadatos del adjunto y miniaturas (requiere archivos nativos de imagen)
    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    $attach_data = wp_generate_attachment_metadata( $attach_id, $filepath );
    wp_update_attachment_metadata( $attach_id, $attach_data );

    wp_send_json_success( array(
        'message'  => '¡Banner WebP creado y guardado con éxito!',
        'id'       => $attach_id,
        'url'      => wp_get_attachment_url( $attach_id ),
        'filename' => basename( $filepath )
    ) );
}
