<?php

declare(strict_types=1);

namespace Grobitec\ContaoBackendTreeBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Grobitec\ContaoBackendTreeBundle\GrobitecBackendTreeBundle;

/**
 * ContaoManager-Plugin – wird vom Contao Manager automatisch erkannt.
 *
 * Lädt das Bundle nach dem ContaoCoreBundle.
 */
class Plugin implements BundlePluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(GrobitecBackendTreeBundle::class)
                ->setLoadAfter([ContaoCoreBundle::class]),
        ];
    }
}
