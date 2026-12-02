<?php

declare(strict_types=1);

namespace Grobitec\ContaoBackendTreeBundle\EventListener;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Bindet das CSS für die hierarchische Breadcrumb-Baumstruktur sowie das JavaScript
 * zum stufenlosen Verbreitern der linken Navigationsspalte (#left) im Contao-Backend ein.
 */
#[AsEventListener(event: KernelEvents::REQUEST)]
class BackendAssetsListener
{
    public function __construct(
        private readonly ScopeMatcher $scopeMatcher,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$this->scopeMatcher->isBackendMainRequest($event)) {
            return;
        }

        if ($event->getRequest()->query->has('popup')) {
            return;
        }

        $GLOBALS['TL_CSS']['gt_backend_tree'] = 'bundles/grobitecbackendtree/css/backend-tree.css';
        $GLOBALS['TL_JAVASCRIPT']['gt_backend_tree'] = 'bundles/grobitecbackendtree/js/backend-tree.js';
    }
}
