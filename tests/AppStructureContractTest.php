<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/bootstrap.php';

    $root = dirname(__DIR__);

    // Menü-Verankerung: statischer Eintrag in info.xml (neue Apps ohne LocalBase)
    $info = simplexml_load_file($root . '/appinfo/info.xml');
    if ($info === false) throw new RuntimeException('info.xml ist nicht wohlgeformt.');
    $nav = $info->navigations->navigation ?? null;
    if ($nav === null
        || (string)$nav->id !== 'flz_kapazitaet'
        || (string)$nav->name !== 'Kapazität'
        || (string)$nav->route !== 'flz_kapazitaet.page#index'
        || (string)$nav->icon !== 'app.svg') {
        throw new RuntimeException('Statischer Menü-Eintrag „Kapazität“ fehlt oder weicht ab.');
    }
    if (!is_file($root . '/img/' . (string)$nav->icon)) {
        throw new RuntimeException('Navigation-Icon fehlt: img/' . (string)$nav->icon);
    }
    $routes = require $root . '/appinfo/routes.php';
    $routeNames = array_map(static fn(array $r): string => $r['name'], $routes['routes']);
    if (!in_array('page#index', $routeNames, true)) {
        throw new RuntimeException('Navigation-Route page#index ist nicht in routes.php registriert.');
    }

    // Guard: neue Apps dürfen LocalBase nicht nutzen (Umstellung auf flz_shared/flz_organization)
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/lib', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') continue;
        if (str_contains((string)file_get_contents($file->getPathname()), 'OCA\\LocalBase')) {
            throw new RuntimeException('LocalBase-Referenz in lib/ verboten: ' . $file->getPathname());
        }
    }
    foreach (['appinfo/info.xml', 'appinfo/routes.php'] as $meta) {
        if (str_contains((string)file_get_contents($root . '/' . $meta), 'localbase')) {
            throw new RuntimeException('LocalBase-Referenz in ' . $meta . ' verboten.');
        }
    }

    echo "AppStructureContractTest: OK\n";
}
