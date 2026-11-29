<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    class Controller {}
}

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
    $reflection = new ReflectionMethod($controllers[$controllerName]['class'], $method);
    $attributes = array_map(static fn(ReflectionAttribute $attribute): string => $attribute->getName(), $reflection->getAttributes());
    if (!in_array(OCP\AppFramework\Http\Attribute\NoAdminRequired::class, $attributes, true)) $fail("$name ($verb) braucht aufgelöstes NoAdminRequired.");
    $hasCsrfExemption = in_array(OCP\AppFramework\Http\Attribute\NoCSRFRequired::class, $attributes, true);
    if ($verb !== 'GET' && $hasCsrfExemption) $fail("Schreibende Route $name ($verb) darf nicht NoCSRFRequired haben.");
    if ($verb === 'GET' && !$hasCsrfExemption) $fail("GET-Route $name braucht aufgelöstes NoCSRFRequired.");
}

// Info.xml-Vertrag
$info = (string)file_get_contents($root . '/appinfo/info.xml');
foreach (['<id>flz_kapazitaet</id>', '<namespace>FlzKapazitaet</namespace>', '<licence>agpl</licence>', '<dependencies>', '<nextcloud min-version="33" max-version="35"/>'] as $needle) {
    if (!str_contains($info, $needle)) $fail("info.xml fehlt: $needle");
}

echo "RouteSecurityContractTest: OK\n";
}
