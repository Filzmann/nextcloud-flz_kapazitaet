<?php

declare(strict_types=1);

namespace {

$root = dirname(__DIR__, 2);
$fail = static function (string $message): void { throw new RuntimeException($message); };

$routes = require $root . '/appinfo/routes.php';
$routes = $routes['routes'] ?? $routes;
if (!is_array($routes) || $routes === []) $fail('routes.php muss Routen liefern.');

$controllers = [];
foreach (glob($root . '/lib/Controller/*.php') ?: [] as $file) {
    $source = (string)file_get_contents($file);
    if (preg_match('/namespace\s+([^;]+);/', $source, $ns) && preg_match('/final class (\w+)/', $source, $cls)) {
        $controllers[$cls[1]] = ['file' => $file, 'source' => $source, 'class' => $ns[1] . '\\' . $cls[1]];
    }
}

foreach ($routes as $route) {
    $name = (string)($route['name'] ?? '');
    $verb = strtoupper((string)($route['verb'] ?? 'GET'));
    [$controllerName, $method] = array_pad(explode('#', $name, 2), 2, '');
    $controllerName = str_replace(' ', '', ucwords(str_replace('_', ' ', $controllerName))) . 'Controller'; // Nextcloud-Mapping: admin_settings -> AdminSettingsController
    $method = lcfirst(str_replace('_', '', ucwords($method, '_'))); // create_bulk -> createBulk
    if (!isset($controllers[$controllerName])) $fail("Controller fehlt für Route $name.");
    $source = $controllers[$controllerName]['source'];
    // Methoden-Block mit Attributen extrahieren
    if (!preg_match('/((?:\s*#\[[^\]]*\])*)\s*public function ' . preg_quote($method, '/') . '\s*\(/s', $source, $m)) $fail("Methode $name nicht gefunden.");
    $attributes = $m[1];
    if (!str_contains($attributes, 'NoAdminRequired')) $fail("$name ($verb) braucht NoAdminRequired.");
    if ($verb !== 'GET' && str_contains($attributes, 'NoCSRFRequired')) $fail("Schreibende Route $name ($verb) darf nicht NoCSRFRequired haben.");
    if ($verb === 'GET' && !str_contains($attributes, 'NoCSRFRequired')) $fail("GET-Route $name braucht NoCSRFRequired (lesend, kein CSRF-Schutz nötig).");
}

// Info.xml-Vertrag
$info = (string)file_get_contents($root . '/appinfo/info.xml');
foreach (['<id>flz_kapazitaet</id>', '<namespace>FlzKapazitaet</namespace>', '<licence>agpl</licence>', '<dependencies>', '<nextcloud min-version="33" max-version="35"/>'] as $needle) {
    if (!str_contains($info, $needle)) $fail("info.xml fehlt: $needle");
}

echo "RouteSecurityContractTest: OK\n";
}
