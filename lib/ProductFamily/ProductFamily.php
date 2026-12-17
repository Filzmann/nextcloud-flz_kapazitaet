<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\ProductFamily;

/**
 * App-lokale Deklaration der Produktfamilie (ProductFamily-V1-Vertrag, siehe
 * Parent docs/architecture.md). Einzige Quelle in dieser App für Familie,
 * Menü-Label, Reihenfolge innerhalb der Familie, Route und Menü-Flag; OrgSuite
 * liest sie über die ProductFamilyCapability aus und pflegt keine eigene Liste.
 */
final class ProductFamily {
    public const FAMILY = 'flz';
    public const NAVIGATION_LABEL = 'Kapazität';
    public const ORDER = 95;
    public const ROUTE = 'flz_kapazitaet.page.index';
    public const MENU = true;
}
