<?php
/**
 * Clase utilitaria para la conversión de imágenes a WebP en WordPress.
 *
 * @package Servitechnology_WebP_Converter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Servitech_WebP_Converter_Helper {

    /**
     * Comprueba si el servidor tiene soporte activo para WebP (GD o Imagick).
     *
     * @return bool True si es compatible, false en caso contrario.
     */
    public static function server_supports_webp() {
        // 1. Comprobar GD
        if ( extension_loaded( 'gd' ) ) {
            $gd_info = gd_info();
            if ( isset( $gd_info['WebP Support'] ) && $gd_info['WebP Support'] ) {
                return true;
            }
        }

        // 2. Comprobar Imagick
        if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) ) {
            try {
                $imagick = new Imagick();
                $formats = $imagick->queryFormats( 'WEBP' );
                if ( in_array( 'WEBP', $formats, true ) ) {
                    return true;
                }
            } catch ( Exception $e ) {
                // Omitir excepciones.
            }
        }

        return false;
    }

    /**
     * Convierte un archivo de imagen física (JPEG/PNG) a WebP.
     *
     * @param string $file_path Ruta absoluta al archivo original.
     * @param int    $quality Calidad de compresión (0-100).
     * @param bool   $delete_original Si se debe eliminar el archivo original tras la conversión.
     * @return array|WP_Error Array con la nueva ruta o WP_Error en caso de fallo.
     */
    public static function convert_file_to_webp( $file_path, $quality = 80, $delete_original = true ) {
        if ( ! file_exists( $file_path ) ) {
            return new WP_Error( 'file_not_found', 'El archivo original no existe.' );
        }

        $image_editor = wp_get_image_editor( $file_path );
        if ( is_wp_error( $image_editor ) ) {
            return $image_editor;
        }

        // Ajustar la calidad de la imagen dentro de rango válido (1-100)
        $quality = max( 1, min( 100, (int) $quality ) );
        $image_editor->set_quality( $quality );

        $file_info = pathinfo( $file_path );
        $new_file_path = $file_info['dirname'] . '/' . $file_info['filename'] . '.webp';

        // Guardar la imagen en formato WebP
        $saved = $image_editor->save( $new_file_path, 'image/webp' );
        if ( is_wp_error( $saved ) ) {
            return $saved;
        }

        // Eliminar el archivo original si se requiere y no tiene el mismo nombre
        if ( $delete_original && $file_path !== $new_file_path ) {
            @unlink( $file_path );
        }

        return array(
            'path' => $new_file_path,
            'name' => basename( $new_file_path )
        );
    }

    /**
     * Convierte un adjunto de la Biblioteca de Medios (Attachment ID) y sus miniaturas a WebP.
     *
     * @param int $attachment_id ID del adjunto.
     * @param int $quality Calidad de compresión (0-100).
     * @return bool|WP_Error True en éxito, WP_Error en caso de fallo.
     */
    public static function convert_attachment_to_webp( $attachment_id, $quality = 80, $delete_original = null ) {
        $file_path = get_attached_file( $attachment_id );
        if ( ! $file_path || ! file_exists( $file_path ) ) {
            return new WP_Error( 'file_not_found', 'No se encontró la ruta del archivo adjunto.' );
        }

        $mime_type = get_post_mime_type( $attachment_id );
        if ( ! in_array( $mime_type, array( 'image/jpeg', 'image/png' ), true ) ) {
            return new WP_Error( 'invalid_mime_type', 'Solo se permite convertir imágenes JPEG y PNG.' );
        }

        if ( null === $delete_original ) {
            $delete_original = ( get_option( 'servitech_webp_delete_original', 'yes' ) === 'yes' );
        }

        // 1. Obtener la metadata antigua antes de realizar cambios para poder borrar las miniaturas antiguas si corresponde
        $old_meta = wp_get_attachment_metadata( $attachment_id );
        $dirname  = pathinfo( $file_path, PATHINFO_DIRNAME );

        // 2. Convertir el archivo original respetando la preferencia de eliminar original
        $webp_result = self::convert_file_to_webp( $file_path, $quality, (bool) $delete_original );
        if ( is_wp_error( $webp_result ) ) {
            return $webp_result;
        }

        $webp_path = $webp_result['path'];

        // 3. Eliminar físicamente los archivos antiguos de miniaturas PNG/JPG del disco solo si está habilitado
        if ( $delete_original && isset( $old_meta['sizes'] ) && is_array( $old_meta['sizes'] ) ) {
            foreach ( $old_meta['sizes'] as $size_info ) {
                if ( empty( $size_info['file'] ) ) {
                    continue;
                }
                $old_thumb_file = $dirname . '/' . $size_info['file'];
                if ( file_exists( $old_thumb_file ) && $old_thumb_file !== $webp_path ) {
                    @unlink( $old_thumb_file );
                }
            }
        }

        // 4. Actualizar el registro del adjunto en la Base de Datos
        // Actualizar la ruta del archivo asociado
        update_attached_file( $attachment_id, $webp_path );

        // Actualizar Mime Type y GUID (URL completa)
        $guid     = get_post_field( 'guid', $attachment_id );
        $old_name = basename( $file_path );
        $new_name = basename( $webp_path );
        $new_guid = str_replace( $old_name, $new_name, $guid );

        wp_update_post( array(
            'ID'             => $attachment_id,
            'post_mime_type' => 'image/webp',
            'guid'           => $new_guid
        ) );

        // 5. Regenerar todas las miniaturas en WebP a partir del nuevo archivo original
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $new_metadata = wp_generate_attachment_metadata( $attachment_id, $webp_path );
        
        if ( ! empty( $new_metadata ) && ! is_wp_error( $new_metadata ) ) {
            wp_update_attachment_metadata( $attachment_id, $new_metadata );
            return true;
        }

        return new WP_Error( 'metadata_failed', 'Se convirtió el archivo original pero falló la regeneración de miniaturas.' );
    }
}
