<?php

declare(strict_types=1);

namespace Grobitec\ContaoBackendTreeBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Hauptklasse des Grobitec Backend-Tree Bundles.
 *
 * Registriert das Bundle im Symfony-Kernel.
 * getPath() gibt das Bundle-Stammverzeichnis zurück, damit Symfony/Contao
 * Ressourcen (public/, config/, contao/) korrekt auflösen kann.
 */
class GrobitecBackendTreeBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
