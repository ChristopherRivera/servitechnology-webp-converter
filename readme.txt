=== Servitechnology WebP Converter ===
Contributors: crisorwen66ad9bab08
Tags: webp, image optimization, background removal, media, performance
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically convert uploaded JPEG/PNG images to WebP and access an advanced image editor with AI background removal.

== Description ==

"WebP Converter by Servitechnology" is a complete image optimization suite designed to speed up your website and provide advanced media editing tools directly from your WordPress dashboard.

### Key Features
*   **Automatic WebP Conversion**: Converts all uploaded JPEG and PNG images to modern WebP format on the fly, saving bandwidth and improving page load times.
*   **Bulk Converter**: View all your pending unoptimized images in the Media Library and convert them to WebP with a single click.
*   **Advanced Image Cropper**: Easily resize and crop images to specific aspect ratios or custom pixel dimensions. Perfect for creating banners or product thumbnails.
*   **AI Background Removal**: Magically remove the background of any image right in your browser. Powered by AI and works locally without sending your photos to external servers. Ideal for eCommerce product photos!
*   **Independent Language System**: Configure the plugin to show its interface in English or Spanish, independent of your global site settings.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/servitechnology-webp-converter` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Visit the "Servitech WebP" menu in your dashboard to configure the default WebP quality and access the galleries.

== Frequently Asked Questions ==

= Does it require any server extensions? =
Yes, your server needs to have the GD library or Imagick extension enabled with WebP support. Most modern hostings provide this by default. The plugin includes a Diagnostics panel to check your server status.

= How does the AI Background Remover work? =
It downloads a lightweight WebAssembly AI model the first time you use it and processes the image locally in your browser. This means your images are never uploaded to a third-party API, ensuring privacy and saving costs.

== Screenshots ==

1. Server Diagnostics and General Settings.
2. Conversion Gallery and Bulk Processor.
3. Advanced Image Cropper for banners.
4. AI Background Removal tool in action.

== Changelog ==

= 1.1.0 =
* Security hardening: strict MIME and binary image validation (`getimagesizefromstring`), strict base64 decoding, `wp_unslash()` and 15 MB size limit on banner/AI save endpoint.
* Fixed: Gallery conversion now properly respects the "Delete Original File" setting instead of always deleting originals.
* Fixed: Strict setting sanitizers (`quality` clamped to 1-100, proper `'yes'`/`'no'` checkbox persistence, language whitelist).
* Performance: Cached language option inside `gettext` filter.
* Cleaned up development helper scripts from plugin root.

= 1.0.1 =
* Added Spanish/English independent language selector and UI improvements.

= 1.0.0 =
* Initial release.
