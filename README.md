# CBZ Thumbnailer (Imaginary Edition)

A lightweight Nextcloud preview provider app that generates thumbnails for `.cbz` comic book archives, with optional support for offloading image resizing to an [Imaginary](https://github.com/h2non/imaginary) microservice.

## Features

- **CBZ Preview Support**: Registers a Nextcloud `IProviderV2` preview provider for `.cbz` files (`application/x-cbz`, `application/vnd.comicbook+zip`, and `application/zip`).
- **Automatic Cover Extraction**: Scans the archive for `.jpg`, `.jpeg`, `.png`, and `.webp` images, sorts them alphabetically, and uses the first image as the thumbnail.
- **Imaginary Integration**: Offloads image scaling (`/fit`, JPEG output, metadata stripped) to the configured Imaginary instance when `preview_imaginary_url` is set.
- **Native Fallback**: Automatically falls back to Nextcloud's built-in `\OC\Image::scaleDownToFit()` if Imaginary is not configured, unreachable, or times out.

## Requirements

- **Nextcloud**: `28` – `35`
- **PHP**: `ext-zip` (`ZipArchive`)
- **Optional**: An [Imaginary](https://github.com/h2non/imaginary) server for offloaded thumbnail processing

## Installation

1. Clone or copy this repository into your Nextcloud `custom_apps` (or `apps`) directory as `cbz_thumbnailer`:

   ```bash
   git clone https://github.com/krofinski/cbz_thumbnailer.git /path/to/nextcloud/custom_apps/cbz_thumbnailer
   ```

2. Ensure the web server user owns the directory (e.g., `www-data`):

   ```bash
   chown -R www-data:www-data /path/to/nextcloud/custom_apps/cbz_thumbnailer
   ```

3. Enable the app via `occ` (or from the Nextcloud **Apps** UI):

   ```bash
   php /path/to/nextcloud/occ app:enable cbz_thumbnailer
   ```

## Configuration

### Imaginary Offloading (Optional)

If your Nextcloud instance already uses Imaginary for previews via `preview_imaginary_url` in `config/config.php`, `cbz_thumbnailer` will use it automatically:

```php
'preview_imaginary_url' => 'http://imaginary:9000',
```

If `preview_imaginary_url` is not set or the request fails (15-second timeout), thumbnails are scaled locally using `\OC\Image`.

### Custom `enabledPreviewProviders` (If Applicable)

If you explicitly define `enabledPreviewProviders` in `config/config.php`, add the CBZ provider class to the list:

```php
'enabledPreviewProviders' => [
    // ...existing providers...
    'OCA\\CbzThumbnailer\\Preview\\CBZ',
],
```

## How It Works

1. `Application::register()` registers `OCA\CbzThumbnailer\Preview\CBZ` for MIME types matching `/application\/(x-cbz|vnd\.comicbook\+zip|zip)/`.
2. `CBZ::isAvailable()` verifies that the file has a `.cbz` extension (case-insensitive).
3. `CBZ::getThumbnail()` streams the archive to a temporary `.zip` file, reads image entries with `ZipArchive`, sorts filenames alphabetically, extracts the first image, and deletes the temporary file.
4. The extracted image is resized via Imaginary (if configured) or `\OC\Image`, and returned as an `OCP\IImage` instance.

## License

Licensed under the **AGPL** license (see `appinfo/info.xml`).
