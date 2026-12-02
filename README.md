# contao-backend-tree-bundle

**Contao 5.7 Erweiterung - Hierarchische Breadcrumb-Baumstruktur in der linken Backend-Navigation (`#tl_navigation`) mit größenveränderbarer linker Spalte.**

> Entwickelt von **Grobitec IT-Service Jürgen Witlake** | Version 1.0.0

---

## Zweck dieser Erweiterung

Je tiefer Elemente im Contao-Backend ineinander verschachtelt sind (z. B. verschachtelte *Elementgruppen* in Artikeln, Unterseiten in der Seitenstruktur, Nachrichten-, Event-, Formular- oder Theme-Elemente), desto länger und unübersichtlicher wird das horizontale Breadcrumb-Menü (`#breadcrumb`), zumal übergeordnete Ebenen hinter `…` zusammengefasst werden.

Diese Erweiterung ergänzt das Contao-Backend um zwei Funktionen:

1. **Hierarchische Baumstruktur in `#tl_navigation`:** Unterhalb des aktuell aktiven Backend-Moduls (z. B. *Artikel*, *Seiten*, *Nachrichten*, *Events*, *Formulare*, *Themes* sowie Drittanbieter-Module auf Basis von `DC_Table`) klappt automatisch eine verschachtelte Baumstruktur auf, die sämtliche Ebenen des aktuellen Breadcrumb-Pfads - einschließlich der im Breadcrumb hinter `…` verborgenen Vorfahren - übersichtlich darstellt und direkt anklickbar macht.
2. **Größenveränderbare linke Navigationsspalte (`#left`):** Am rechten Rand der linken Navigationsspalte lässt sich die Spalte per Maus stufenlos breiter oder schmaler ziehen. Ein Doppelklick auf den Trennbalken setzt die Breite auf den Contao-Standard (`220px`) zurück. Die eingestellte Breite wird im Browser (`localStorage`) gespeichert und bleibt über Seitenwechsel hinweg ohne Flackern erhalten.

---

## Vorschaubild

![Backend Ansicht mit Backend Tree Bundle](images/img_1.jpg)

---

## Voraussetzungen

- **Contao** ≥ 5.7
- **PHP** ≥ 8.3
- **Composer**

---

## Installation

### Über Packagist

```bash
composer require grobitec/contao-backend-tree-bundle
```

Die Erweiterung ist nach der Installation sofort im Backend aktiv und benötigt keine Datenbank-Migration oder zusätzliche Konfiguration.

---

## Deinstallation

```bash
composer remove grobitec/contao-backend-tree-bundle
php vendor/bin/contao-console cache:clear
```


---

## Funktionsweise

- `Grobitec\ContaoBackendTreeBundle\EventListener\BackendMenuTreeListener` lauscht auf `ContaoCoreEvents::BACKEND_MENU_BUILD` (`contao.backend_menu_build`, Priorität `-10`), liest den aktuellen Breadcrumb-Pfad über Contaos `DcaUrlAnalyzer::getTrail(withTreeTrail: true)` aus und hängt die Hierarchie direkt unterhalb des aktiven Moduls in `mainMenu` (`#tl_navigation`) ein.
- `Grobitec\ContaoBackendTreeBundle\EventListener\BackendAssetsListener` bindet auf Backend-Requests (ausgenommen Popups) das Stylesheet (`bundles/grobitecbackendtree/css/backend-tree.css`) und das Resizer-Skript (`bundles/grobitecbackendtree/js/backend-tree.js`) ein.
- Unterstützt sowohl den hellen als auch den dunklen Contao-Backend-Modus über die nativen CSS-Variablen des Flexible-Themes sowie unbegrenzte Verschachtelungstiefen.

---

## Lizenz

MIT – siehe [LICENSE](LICENSE).
