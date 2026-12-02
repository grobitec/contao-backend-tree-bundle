<?php

declare(strict_types=1);

namespace Grobitec\ContaoBackendTreeBundle\EventListener;

use Contao\BackendUser;
use Contao\CoreBundle\DataContainer\DcaUrlAnalyzer;
use Contao\CoreBundle\Event\ContaoCoreEvents;
use Contao\CoreBundle\Event\MenuEvent;
use Knp\Menu\ItemInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Erweitert das aktive Modul in der Contao Backend-Navigation (#tl_navigation)
 * um eine hierarchische Baumstruktur, die alle Ebenen des aktuellen
 * Breadcrumb-Menüs (inkl. der übergeordneten Baum-Vorfahren aus treeTrail)
 * abbildet.
 */
#[AsEventListener(event: ContaoCoreEvents::BACKEND_MENU_BUILD, priority: -10)]
class BackendMenuTreeListener
{
    public function __construct(
        private readonly Security $security,
        private readonly DcaUrlAnalyzer $dcaUrlAnalyzer,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function __invoke(MenuEvent $event): void
    {
        $user = $this->security->getUser();

        if (!$user instanceof BackendUser) {
            return;
        }

        if ('mainMenu' !== $event->getTree()->getName()) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $do = $request?->query->get('do');

        if (!\is_string($do) || '' === $do) {
            return;
        }

        $moduleNode = $this->findActiveModuleNode($event->getTree(), $do);

        if (null === $moduleNode) {
            return;
        }

        try {
            $trail = $this->dcaUrlAnalyzer->getTrail(withTreeTrail: true);
        } catch (\Throwable) {
            return;
        }

        // Index 0 ist immer das aktive Backend-Modul selbst (z. B. "Artikel", "Seiten"),
        // das bereits als $moduleNode in #tl_navigation existiert.
        $subTrail = \array_slice($trail, 1);

        if ([] === $subTrail) {
            return;
        }

        $nodes = $this->flattenTrailNodes($subTrail);

        if ([] === $nodes) {
            return;
        }

        $this->attachTreeToModuleNode($event, $moduleNode, $nodes);
    }

    /**
     * Sucht den aktiven Modulknoten im Hauptmenü (Favoriten-Gruppe wird ignoriert).
     */
    private function findActiveModuleNode(ItemInterface $root, string $do): ItemInterface|null
    {
        foreach ($root->getChildren() as $categoryName => $categoryNode) {
            if ('favorites' === $categoryName) {
                continue;
            }

            $moduleNode = $categoryNode->getChild($do);

            if (null !== $moduleNode) {
                return $moduleNode;
            }
        }

        // Fallback: falls der Modulname vom Query-Parameter abweicht, aktives Item suchen
        foreach ($root->getChildren() as $categoryName => $categoryNode) {
            if ('favorites' === $categoryName) {
                continue;
            }

            foreach ($categoryNode->getChildren() as $moduleNode) {
                if ($moduleNode->isCurrent()) {
                    return $moduleNode;
                }
            }
        }

        return null;
    }

    /**
     * Löst die Breadcrumb-Einträge inklusive ihrer Baum-Vorfahren (treeTrail, im
     * Breadcrumb-Menü hinter „…“ versteckt) in eine flache, hierarchisch geordnete
     * Knotenliste auf.
     *
     * @param list<array{url: string, label: string, treeTrail: list<array{url: string|null, label: string}>|null, treeSiblings: mixed}> $subTrail
     *
     * @return list<array{label: string, url: string|null, isAncestor: bool}>
     */
    private function flattenTrailNodes(array $subTrail): array
    {
        $nodes = [];

        foreach ($subTrail as $entry) {
            if (\is_array($entry['treeTrail'] ?? null)) {
                foreach ($entry['treeTrail'] as $ancestor) {
                    $label = trim((string) ($ancestor['label'] ?? ''));

                    if ('' === $label) {
                        continue;
                    }

                    $nodes[] = [
                        'label' => $label,
                        'url' => isset($ancestor['url']) && \is_string($ancestor['url']) && '' !== $ancestor['url']
                            ? $ancestor['url']
                            : null,
                        'isAncestor' => true,
                    ];
                }
            }

            $label = trim((string) ($entry['label'] ?? ''));

            if ('' === $label) {
                continue;
            }

            $nodes[] = [
                'label' => $label,
                'url' => isset($entry['url']) && \is_string($entry['url']) && '' !== $entry['url']
                    ? $entry['url']
                    : null,
                'isAncestor' => false,
            ];
        }

        return $nodes;
    }

    /**
     * Hängt die Knoten rekursiv/verschachtelt als Untermenü unter das aktive Modul.
     *
     * @param list<array{label: string, url: string|null, isAncestor: bool}> $nodes
     */
    private function attachTreeToModuleNode(MenuEvent $event, ItemInterface $moduleNode, array $nodes): void
    {
        $factory = $event->getFactory();

        // Das tiefste Element wird als "current" markiert; KnpMenu setzt dadurch
        // automatisch "current_ancestor" auf das Modul und alle Zwischenebenen.
        $moduleNode->setCurrent(false);

        $existingModuleClass = trim((string) $moduleNode->getAttribute('class', ''));
        $moduleNode->setAttribute(
            'class',
            trim($existingModuleClass . ' gt-has-breadcrumb-tree')
        );

        $parent = $moduleNode;
        $lastIndex = \count($nodes) - 1;

        foreach ($nodes as $depth => $node) {
            $isLast = $depth === $lastIndex;

            $parent->setChildrenAttribute('class', 'gt-breadcrumb-tree');

            $itemClasses = [
                'gt-tree-item',
                $node['isAncestor'] ? 'gt-tree-ancestor' : 'gt-tree-node',
            ];

            if ($isLast) {
                $itemClasses[] = 'gt-tree-current';
            }

            $item = $factory
                ->createItem('gt_breadcrumb_tree_' . $depth)
                ->setLabel($node['label'])
                ->setAttribute('class', implode(' ', $itemClasses))
                ->setAttribute('style', '--gt-tree-depth: ' . $depth)
                ->setExtra('translation_domain', false)
            ;

            if (null !== $node['url']) {
                $item
                    ->setUri($node['url'])
                    ->setLinkAttribute('class', 'gt-tree-link')
                    ->setLinkAttribute('title', $node['label'])
                ;

                if (str_contains($node['url'], 'rt=')) {
                    $item->setLinkAttribute('data-turbo-prefetch', 'false');
                }
            } else {
                $item
                    ->setLabelAttribute('class', 'gt-tree-label')
                    ->setLabelAttribute('title', $node['label'])
                ;
            }

            if ($isLast) {
                $item->setCurrent(true);
            }

            $parent->addChild($item);
            $parent = $item;
        }
    }
}
