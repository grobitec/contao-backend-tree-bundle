/**
 * Grobitec Contao Backend Tree Bundle
 *
 * Ermöglicht das stufenlose Verbreitern/Verkleinern der linken
 * Backend-Navigationsspalte (#left) per Maus, Touch oder Tastatur.
 * Die eingestellte Breite wird im localStorage gespeichert und bleibt
 * über Seitenwechsel sowie Turbo-Drive-Navigationen hinweg erhalten.
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'gt_backend_tree_left_width';
    const DEFAULT_WIDTH = 220;
    const MIN_WIDTH = 180;
    const MAX_WIDTH_ABSOLUTE = 720;
    const MAX_WIDTH_RATIO = 0.55;
    const DESKTOP_BREAKPOINT = 992;

    const getMaxWidth = () => {
        const container = document.getElementById('container');
        const referenceWidth = container ? container.getBoundingClientRect().width : window.innerWidth;
        const ratioMax = Math.floor(referenceWidth * MAX_WIDTH_RATIO);

        return Math.max(MIN_WIDTH, Math.min(MAX_WIDTH_ABSOLUTE, ratioMax));
    };

    const clampWidth = (width) => {
        const numeric = Number(width);

        if (!Number.isFinite(numeric)) {
            return DEFAULT_WIDTH;
        }

        return Math.min(Math.max(Math.round(numeric), MIN_WIDTH), getMaxWidth());
    };

    const readStoredWidth = () => {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);

            if (null === raw) {
                return null;
            }

            const parsed = Number.parseInt(raw, 10);

            return Number.isFinite(parsed) ? parsed : null;
        } catch {
            return null;
        }
    };

    const saveStoredWidth = (width) => {
        try {
            if (null === width) {
                window.localStorage.removeItem(STORAGE_KEY);
            } else {
                window.localStorage.setItem(STORAGE_KEY, String(width));
            }
        } catch {
            // Ignorieren, falls localStorage (z. B. privater Modus) blockiert ist
        }
    };

    const applyWidth = (width, handle) => {
        if (null === width) {
            document.documentElement.style.removeProperty('--gt-left-width');

            if (handle) {
                handle.setAttribute('aria-valuenow', String(DEFAULT_WIDTH));
            }

            return;
        }

        const clamped = clampWidth(width);
        document.documentElement.style.setProperty('--gt-left-width', clamped + 'px');

        if (handle) {
            handle.setAttribute('aria-valuenow', String(clamped));
            handle.setAttribute('aria-valuemax', String(getMaxWidth()));
        }
    };

    // Gespeicherte Breite sofort vor dem ersten Paint anwenden (kein Flackern)
    const initialStored = readStoredWidth();
    if (null !== initialStored) {
        applyWidth(initialStored, null);
    }

    if (window.__gtBackendTreeInitialized) {
        return;
    }
    window.__gtBackendTreeInitialized = true;

    const getLabels = () => {
        const lang = (document.documentElement.lang || '').toLowerCase();

        if (lang.startsWith('de')) {
            return {
                ariaLabel: 'Breite der Navigationsspalte anpassen',
                title: 'Ziehen zum Ändern der Breite · Doppelklick zum Zurücksetzen',
            };
        }

        return {
            ariaLabel: 'Resize navigation sidebar',
            title: 'Drag to resize sidebar · Double-click to reset',
        };
    };

    const mountResizer = () => {
        if (!document.body || document.body.classList.contains('popup')) {
            return;
        }

        const left = document.getElementById('left');

        if (!left || left.querySelector(':scope > .gt-sidebar-resizer')) {
            return;
        }

        const labels = getLabels();
        const handle = document.createElement('div');
        handle.className = 'gt-sidebar-resizer';
        handle.setAttribute('role', 'separator');
        handle.setAttribute('aria-orientation', 'vertical');
        handle.setAttribute('aria-label', labels.ariaLabel);
        handle.setAttribute('aria-valuemin', String(MIN_WIDTH));
        handle.setAttribute('aria-valuemax', String(getMaxWidth()));
        handle.setAttribute('aria-valuenow', String(readStoredWidth() ?? DEFAULT_WIDTH));
        handle.setAttribute('tabindex', '0');
        handle.setAttribute('title', labels.title);

        let isDragging = false;
        let startX = 0;
        let startWidth = DEFAULT_WIDTH;
        let currentWidth = DEFAULT_WIDTH;

        const finishDrag = (pointerId) => {
            if (!isDragging) {
                return;
            }

            isDragging = false;
            document.documentElement.classList.remove('gt-sidebar-resizing');
            handle.classList.remove('is-resizing');

            if (undefined !== pointerId && handle.hasPointerCapture(pointerId)) {
                handle.releasePointerCapture(pointerId);
            }

            saveStoredWidth(currentWidth);
        };

        handle.addEventListener('pointerdown', (event) => {
            if (window.innerWidth < DESKTOP_BREAKPOINT) {
                return;
            }

            if ('mouse' === event.pointerType && 0 !== event.button) {
                return;
            }

            event.preventDefault();

            isDragging = true;
            startX = event.clientX;
            startWidth = left.getBoundingClientRect().width;
            currentWidth = clampWidth(startWidth);

            document.documentElement.classList.add('gt-sidebar-resizing');
            handle.classList.add('is-resizing');
            handle.setPointerCapture(event.pointerId);
        });

        handle.addEventListener('pointermove', (event) => {
            if (!isDragging) {
                return;
            }

            const delta = event.clientX - startX;
            currentWidth = clampWidth(startWidth + delta);
            applyWidth(currentWidth, handle);
        });

        handle.addEventListener('pointerup', (event) => {
            finishDrag(event.pointerId);
        });

        handle.addEventListener('pointercancel', (event) => {
            finishDrag(event.pointerId);
        });

        handle.addEventListener('dblclick', (event) => {
            event.preventDefault();
            applyWidth(null, handle);
            saveStoredWidth(null);
        });

        handle.addEventListener('keydown', (event) => {
            if (window.innerWidth < DESKTOP_BREAKPOINT) {
                return;
            }

            const step = event.shiftKey ? 40 : 15;
            const activeWidth = left.getBoundingClientRect().width;

            if ('ArrowRight' === event.key) {
                event.preventDefault();
                const next = clampWidth(activeWidth + step);
                applyWidth(next, handle);
                saveStoredWidth(next);
            } else if ('ArrowLeft' === event.key) {
                event.preventDefault();
                const next = clampWidth(activeWidth - step);
                applyWidth(next, handle);
                saveStoredWidth(next);
            } else if ('Home' === event.key || 'Enter' === event.key) {
                event.preventDefault();
                applyWidth(null, handle);
                saveStoredWidth(null);
            }
        });

        left.appendChild(handle);

        // Falls gespeicherte Breite vorhanden ist, auf aktuelle Container-Grenzen klemmen
        const stored = readStoredWidth();
        if (null !== stored) {
            applyWidth(stored, handle);
        }
    };

    const handleWindowResize = () => {
        const stored = readStoredWidth();

        if (null !== stored) {
            const handle = document.querySelector('#left > .gt-sidebar-resizer');
            applyWidth(stored, handle);
        }
    };

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', mountResizer);
    } else {
        mountResizer();
    }

    document.addEventListener('turbo:load', mountResizer);
    document.addEventListener('turbo:render', mountResizer);
    document.addEventListener('turbo:before-cache', () => {
        document.documentElement.classList.remove('gt-sidebar-resizing');
    });
    window.addEventListener('resize', handleWindowResize);
})();
