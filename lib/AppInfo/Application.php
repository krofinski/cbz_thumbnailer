<?php
namespace OCA\CbzThumbnailer\AppInfo;

use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCA\CbzThumbnailer\Preview\CBZ;

class Application extends App implements IBootstrap {
    public function __construct(array $urlParams = []) {
        parent::__construct('cbz_thumbnailer', $urlParams);
    }
    
    public function register(IRegistrationContext $context): void {
        // CORREGIDO: Primero la clase, después la expresión regular
        $context->registerPreviewProvider(
            CBZ::class,
            '/application\/(x-cbz|vnd\.comicbook\+zip|zip)/'
        );
    }
    
    public function boot(IBootContext $context): void {}
}
