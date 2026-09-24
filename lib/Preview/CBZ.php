<?php
namespace OCA\CbzThumbnailer\Preview;

use OCP\Files\File;
use OCP\Files\FileInfo;
use OCP\IImage;
use OCP\Preview\IProviderV2;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use ZipArchive;

class CBZ implements IProviderV2 {
    
    private IClientService $clientService;
    private IConfig $config;

    public function __construct(IClientService $clientService, IConfig $config) {
        $this->clientService = $clientService;
        $this->config = $config;
    }

    public function getMimeType(): string {
        return '/application\/(x-cbz|vnd\.comicbook\+zip|zip)/';
    }

    public function isAvailable(FileInfo $file): bool {
        return strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION)) === 'cbz';
    }

    public function getThumbnail(File $file, int $maxX, int $maxY): ?IImage {
        if (!$this->isAvailable($file)) {
            return null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'cbz_');
        rename($tmpFile, $tmpFile . '.zip');
        $tmpFile .= '.zip';
        
        $source = $file->fopen('r');
        if ($source === false) return null;
        
        $dest = fopen($tmpFile, 'w');
        stream_copy_to_stream($source, $dest);
        fclose($source);
        fclose($dest);

        $imageContent = null;
        $zip = new ZipArchive();
        
        if ($zip->open($tmpFile) === true) {
            $imageNames = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (preg_match('/\.(jpe?g|png|webp)$/i', $stat['name'])) {
                    $imageNames[] = $stat['name'];
                }
            }
            
            if (!empty($imageNames)) {
                sort($imageNames);
                $imageContent = $zip->getFromName($imageNames[0]);
            }
            $zip->close();
        }
        
        if (file_exists($tmpFile)) {
            unlink($tmpFile);
        }

        if (!$imageContent) {
            return null;
        }

        $imaginaryUrl = $this->config->getSystemValueString('preview_imaginary_url', '');
        $isProcessedByImaginary = false;

        if ($imaginaryUrl !== '') {
            try {
                $client = $this->clientService->newClient();
                $url = rtrim($imaginaryUrl, '/') . "/fit?width={$maxX}&height={$maxY}&type=jpeg&stripmeta=true";
                
                $response = $client->post($url, [
                    'body' => $imageContent,
                    'headers' => [
                        'Content-Type' => 'application/octet-stream'
                    ],
                    'timeout' => 15
                ]);
                
                if ($response->getStatusCode() === 200) {
                    $imageContent = $response->getBody();
                    $isProcessedByImaginary = true;
                }
            } catch (\Exception $e) {
                error_log('Imaginary timeout/error en CBZ Thumbnailer: ' . $e->getMessage());
            }
        }

        // SOLUCIÓN DEFINITIVA: Instanciar la clase de imagen nativamente
        $image = new \OC\Image();
        $image->loadFromData($imageContent);
        
        if ($image->valid()) {
            if (!$isProcessedByImaginary && ($maxX > 0 || $maxY > 0)) {
                $image->scaleDownToFit($maxX, $maxY);
            }
            return $image;
        }

        return null;
    }
}
