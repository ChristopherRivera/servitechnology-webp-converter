import os

file_path = r"c:\xampp\htdocs\wordpress\wp-content\plugins\servitechnology-webp-converter\admin-settings.php"

with open(file_path, 'r', encoding='utf-8') as f:
    content = f.read()

replacements = {
    "<h3>Diagnóstico del Servidor</h3>": "<h3><?php esc_html_e( 'Server Diagnostics', 'servitechnology-webp-converter' ); ?></h3>",
    "<strong>Librería GD:</strong>": "<strong><?php esc_html_e( 'GD Library:', 'servitechnology-webp-converter' ); ?></strong>",
    "<strong>Librería Imagick:</strong>": "<strong><?php esc_html_e( 'Imagick Library:', 'servitechnology-webp-converter' ); ?></strong>",
    "<strong>Soporte WebP Nativo:</strong>": "<strong><?php esc_html_e( 'Native WebP Support:', 'servitechnology-webp-converter' ); ?></strong>",
    "Ajustes Generales</a>": "<?php esc_html_e( 'General Settings', 'servitechnology-webp-converter' ); ?></a>",
    "Galería de Conversión</a>": "<?php esc_html_e( 'Conversion Gallery', 'servitechnology-webp-converter' ); ?></a>",
    "Editor / Recortar Imágenes</a>": "<?php esc_html_e( 'Editor / Crop Images', 'servitechnology-webp-converter' ); ?></a>",
    "Quitar Fondo (IA) ✨</a>": "<?php esc_html_e( 'Remove Background (AI) ✨', 'servitechnology-webp-converter' ); ?></a>",
    "<th scope=\"row\">Calidad WebP por Defecto</th>": "<th scope=\"row\"><?php esc_html_e( 'Default WebP Quality', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"row\">Conversión en la Subida</th>": "<th scope=\"row\"><?php esc_html_e( 'Conversion on Upload', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"row\">Eliminar Archivo Original</th>": "<th scope=\"row\"><?php esc_html_e( 'Delete Original File', 'servitechnology-webp-converter' ); ?></th>",
    "Convertir automáticamente al subir imágenes JPEG/PNG a la biblioteca de medios.": "<?php esc_html_e( 'Automatically convert uploaded JPEG/PNG images to the media library.', 'servitechnology-webp-converter' ); ?>",
    "Eliminar la imagen JPG/PNG original tras convertir a WebP para ahorrar espacio en disco.": "<?php esc_html_e( 'Delete the original JPG/PNG image after converting to WebP to save disk space.', 'servitechnology-webp-converter' ); ?>",
    "Establece la compresión por defecto (Recomendado: 80%). Menos porcentaje reduce más el tamaño de archivo pero baja la calidad.": "<?php esc_html_e( 'Sets the default compression (Recommended: 80%). A lower percentage reduces file size more but lowers quality.', 'servitechnology-webp-converter' ); ?>",
    "Todas las imágenes</option>": "<?php esc_html_e( 'All images', 'servitechnology-webp-converter' ); ?></option>",
    "Solo JPEG/PNG (Pendientes)</option>": "<?php esc_html_e( 'Only JPEG/PNG (Pending)', 'servitechnology-webp-converter' ); ?></option>",
    "Solo WebP (Optimizadas)</option>": "<?php esc_html_e( 'Only WebP (Optimized)', 'servitechnology-webp-converter' ); ?></option>",
    "placeholder=\"Buscar imágenes...\"": "placeholder=\"<?php esc_attr_e( 'Search images...', 'servitechnology-webp-converter' ); ?>\"",
    "Limpiar filtros</a>": "<?php esc_html_e( 'Clear filters', 'servitechnology-webp-converter' ); ?></a>",
    "<th scope=\"col\" class=\"column-thumbnail\">Miniatura</th>": "<th scope=\"col\" class=\"column-thumbnail\"><?php esc_html_e( 'Thumbnail', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"col\" class=\"column-title\">Archivo</th>": "<th scope=\"col\" class=\"column-title\"><?php esc_html_e( 'File', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"col\" class=\"column-format\">Formato</th>": "<th scope=\"col\" class=\"column-format\"><?php esc_html_e( 'Format', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"col\" class=\"column-status\">Estado</th>": "<th scope=\"col\" class=\"column-status\"><?php esc_html_e( 'Status', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"col\" class=\"column-quality\">Calidad de Salida</th>": "<th scope=\"col\" class=\"column-quality\"><?php esc_html_e( 'Output Quality', 'servitechnology-webp-converter' ); ?></th>",
    "<th scope=\"col\" class=\"column-actions\">Acciones</th>": "<th scope=\"col\" class=\"column-actions\"><?php esc_html_e( 'Actions', 'servitechnology-webp-converter' ); ?></th>",
    "Convertir a WebP 🚀": "<?php esc_html_e( 'Convert to WebP 🚀', 'servitechnology-webp-converter' ); ?>",
    "✓ Rediseñada": "<?php esc_html_e( '✓ Redesigned', 'servitechnology-webp-converter' ); ?>",
    "Optimizado 🟢": "<?php esc_html_e( 'Optimized 🟢', 'servitechnology-webp-converter' ); ?>",
    "Pendiente 🟡": "<?php esc_html_e( 'Pending 🟡', 'servitechnology-webp-converter' ); ?>",
    "No se encontraron imágenes compatibles en la biblioteca.": "<?php esc_html_e( 'No compatible images found in the library.', 'servitechnology-webp-converter' ); ?>",
    "elementos</span>": "<?php esc_html_e( 'items', 'servitechnology-webp-converter' ); ?></span>",
    "</span> de <span": "</span> <?php esc_html_e( 'of', 'servitechnology-webp-converter' ); ?> <span",
    "¡Imagen guardada con éxito!": "<?php esc_html_e( 'Image saved successfully!', 'servitechnology-webp-converter' ); ?>",
    "Nombre de Archivo:": "<?php esc_html_e( 'File Name:', 'servitechnology-webp-converter' ); ?>",
    "Ruta WebP:": "<?php esc_html_e( 'WebP Path:', 'servitechnology-webp-converter' ); ?>",
    "Ver imagen en Biblioteca de Medios ↗": "<?php esc_html_e( 'View image in Media Library ↗', 'servitechnology-webp-converter' ); ?>",
    "Seleccionar una imagen</h3>": "<?php esc_html_e( 'Select an image', 'servitechnology-webp-converter' ); ?></h3>",
    "Sube o selecciona una foto de la biblioteca de medios para recortarla, cambiar su tamaño y redimensionarla según tus necesidades.": "<?php esc_html_e( 'Upload or select a photo from the media library to crop, resize, and scale it according to your needs.', 'servitechnology-webp-converter' ); ?>",
    "Seleccionar Imagen</button>": "<?php esc_html_e( 'Select Image', 'servitechnology-webp-converter' ); ?></button>",
    "Ajustes de Recorte</h4>": "<?php esc_html_e( 'Crop Settings', 'servitechnology-webp-converter' ); ?></h4>",
    "Aspecto y Dimensiones:</label>": "<?php esc_html_e( 'Aspect and Dimensions:', 'servitechnology-webp-converter' ); ?></label>",
    "Proporción 3:1</button>": "<?php esc_html_e( '3:1 Ratio', 'servitechnology-webp-converter' ); ?></button>",
    "Proporción 16:9</button>": "<?php esc_html_e( '16:9 Ratio', 'servitechnology-webp-converter' ); ?></button>",
    "Proporción 4:3</button>": "<?php esc_html_e( '4:3 Ratio', 'servitechnology-webp-converter' ); ?></button>",
    "Proporción 1:1</button>": "<?php esc_html_e( '1:1 Ratio', 'servitechnology-webp-converter' ); ?></button>",
    "Personalizado px</button>": "<?php esc_html_e( 'Custom px', 'servitechnology-webp-converter' ); ?></button>",
    "Proporción Libre</button>": "<?php esc_html_e( 'Free Ratio', 'servitechnology-webp-converter' ); ?></button>",
    "Tamaño de Salida Personalizado:</label>": "<?php esc_html_e( 'Custom Output Size:', 'servitechnology-webp-converter' ); ?></label>",
    "Ancho (px)": "<?php esc_attr_e( 'Width (px)', 'servitechnology-webp-converter' ); ?>",
    "Alto (px)": "<?php esc_attr_e( 'Height (px)', 'servitechnology-webp-converter' ); ?>",
    "Ingresa las dimensiones para forzar la escala final.": "<?php esc_html_e( 'Enter the dimensions to force the final scale.', 'servitechnology-webp-converter' ); ?>",
    "El archivo se guardará en formato WebP.": "<?php esc_html_e( 'The file will be saved in WebP format.', 'servitechnology-webp-converter' ); ?>",
    "Calidad WebP (Compresión):</label>": "<?php esc_html_e( 'WebP Quality (Compression):', 'servitechnology-webp-converter' ); ?></label>",
    "Generar y Guardar WebP 🚀": "<?php esc_html_e( 'Generate and Save WebP 🚀', 'servitechnology-webp-converter' ); ?>",
    "Cancelar / Cambiar Imagen ✕": "<?php esc_html_e( 'Cancel / Change Image ✕', 'servitechnology-webp-converter' ); ?>",
    "¡Imagen sin fondo guardada con éxito!": "<?php esc_html_e( 'Image without background saved successfully!', 'servitechnology-webp-converter' ); ?>",
    "Selecciona una imagen de la biblioteca para eliminar el fondo mágicamente usando IA directamente en tu navegador. ¡Ideal para fotos de productos!": "<?php esc_html_e( 'Select an image from the library to magically remove the background using AI right in your browser. Ideal for product photos!', 'servitechnology-webp-converter' ); ?>",
    "Opciones de IA</h4>": "<?php esc_html_e( 'AI Options', 'servitechnology-webp-converter' ); ?></h4>",
    "Procesando con IA (puede tardar un momento)...</label>": "<?php esc_html_e( 'Processing with AI (may take a moment)...', 'servitechnology-webp-converter' ); ?></label>",
    "Nombre del Archivo Salida:</label>": "<?php esc_html_e( 'Output File Name:', 'servitechnology-webp-converter' ); ?></label>",
    "El archivo se guardará en WebP para conservar transparencia y tamaño.": "<?php esc_html_e( 'The file will be saved as WebP to preserve transparency and size.', 'servitechnology-webp-converter' ); ?>",
    "✨ Quitar Fondo Mágicamente": "<?php esc_html_e( '✨ Magically Remove Background', 'servitechnology-webp-converter' ); ?>",
    "Guardar en Biblioteca 🚀": "<?php esc_html_e( 'Save to Library 🚀', 'servitechnology-webp-converter' ); ?>",
    "Cancelar / Otra Imagen ✕": "<?php esc_html_e( 'Cancel / Another Image ✕', 'servitechnology-webp-converter' ); ?>",
}

for k, v in replacements.items():
    content = content.replace(k, v)

with open(file_path, 'w', encoding='utf-8') as f:
    f.write(content)

print('WebP translation script executed successfully.')
