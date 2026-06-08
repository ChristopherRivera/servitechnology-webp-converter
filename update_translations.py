import os

file_path = r"c:\xampp\htdocs\wordpress\wp-content\plugins\servitechnology-core\translations.php"

with open(file_path, 'r', encoding='utf-8') as f:
    content = f.read()

webp_dict = """
    // ----------------------------------------
    // WEBP CONVERTER
    // ----------------------------------------
    'servitechnology-webp-converter' => array(
        'Server Diagnostics' => 'Diagnóstico del Servidor',
        'GD Library:' => 'Librería GD:',
        'Imagick Library:' => 'Librería Imagick:',
        'Native WebP Support:' => 'Soporte WebP Nativo:',
        'General Settings' => 'Ajustes Generales',
        'Conversion Gallery' => 'Galería de Conversión',
        'Editor / Crop Images' => 'Editor / Recortar Imágenes',
        'Remove Background (AI) ✨' => 'Quitar Fondo (IA) ✨',
        'Default WebP Quality' => 'Calidad WebP por Defecto',
        'Conversion on Upload' => 'Conversión en la Subida',
        'Delete Original File' => 'Eliminar Archivo Original',
        'Automatically convert uploaded JPEG/PNG images to the media library.' => 'Convertir automáticamente al subir imágenes JPEG/PNG a la biblioteca de medios.',
        'Delete the original JPG/PNG image after converting to WebP to save disk space.' => 'Eliminar la imagen JPG/PNG original tras convertir a WebP para ahorrar espacio en disco.',
        'Sets the default compression (Recommended: 80%). A lower percentage reduces file size more but lowers quality.' => 'Establece la compresión por defecto (Recomendado: 80%). Menos porcentaje reduce más el tamaño de archivo pero baja la calidad.',
        'All images' => 'Todas las imágenes',
        'Only JPEG/PNG (Pending)' => 'Solo JPEG/PNG (Pendientes)',
        'Only WebP (Optimized)' => 'Solo WebP (Optimizadas)',
        'Search images...' => 'Buscar imágenes...',
        'Clear filters' => 'Limpiar filtros',
        'Thumbnail' => 'Miniatura',
        'File' => 'Archivo',
        'Format' => 'Formato',
        'Status' => 'Estado',
        'Output Quality' => 'Calidad de Salida',
        'Actions' => 'Acciones',
        'Convert to WebP 🚀' => 'Convertir a WebP 🚀',
        '✓ Redesigned' => '✓ Rediseñada',
        'Optimized 🟢' => 'Optimizado 🟢',
        'Pending 🟡' => 'Pendiente 🟡',
        'No compatible images found in the library.' => 'No se encontraron imágenes compatibles en la biblioteca.',
        'items' => 'elementos',
        'of' => 'de',
        'Image saved successfully!' => '¡Imagen guardada con éxito!',
        'File Name:' => 'Nombre de Archivo:',
        'WebP Path:' => 'Ruta WebP:',
        'View image in Media Library ↗' => 'Ver imagen en Biblioteca de Medios ↗',
        'Select an image' => 'Seleccionar una imagen',
        'Upload or select a photo from the media library to crop, resize, and scale it according to your needs.' => 'Sube o selecciona una foto de la biblioteca de medios para recortarla, cambiar su tamaño y redimensionarla según tus necesidades.',
        'Select Image' => 'Seleccionar Imagen',
        'Crop Settings' => 'Ajustes de Recorte',
        'Aspect and Dimensions:' => 'Aspecto y Dimensiones:',
        '3:1 Ratio' => 'Proporción 3:1',
        '16:9 Ratio' => 'Proporción 16:9',
        '4:3 Ratio' => 'Proporción 4:3',
        '1:1 Ratio' => 'Proporción 1:1',
        'Custom px' => 'Personalizado px',
        'Free Ratio' => 'Proporción Libre',
        'Custom Output Size:' => 'Tamaño de Salida Personalizado:',
        'Width (px)' => 'Ancho (px)',
        'Height (px)' => 'Alto (px)',
        'Enter the dimensions to force the final scale.' => 'Ingresa las dimensiones para forzar la escala final.',
        'The file will be saved in WebP format.' => 'El archivo se guardará en formato WebP.',
        'WebP Quality (Compression):' => 'Calidad WebP (Compresión):',
        'Generate and Save WebP 🚀' => 'Generar y Guardar WebP 🚀',
        'Cancel / Change Image ✕' => 'Cancelar / Cambiar Imagen ✕',
        'Image without background saved successfully!' => '¡Imagen sin fondo guardada con éxito!',
        'Select an image from the library to magically remove the background using AI right in your browser. Ideal for product photos!' => 'Selecciona una imagen de la biblioteca para eliminar el fondo mágicamente usando IA directamente en tu navegador. ¡Ideal para fotos de productos!',
        'AI Options' => 'Opciones de IA',
        'Processing with AI (may take a moment)...' => 'Procesando con IA (puede tardar un momento)...',
        'Output File Name:' => 'Nombre del Archivo Salida:',
        'The file will be saved as WebP to preserve transparency and size.' => 'El archivo se guardará en WebP para conservar transparencia y tamaño.',
        '✨ Magically Remove Background' => '✨ Quitar Fondo Mágicamente',
        'Save to Library 🚀' => 'Guardar en Biblioteca 🚀',
        'Cancel / Another Image ✕' => 'Cancelar / Otra Imagen ✕',
    ),
"""

if "'servitechnology-webp-converter'" not in content:
    content = content.replace(");", webp_dict + ");")

    with open(file_path, 'w', encoding='utf-8') as f:
        f.write(content)
    print("Updated translations.php")
else:
    print("Already in translations.php")

