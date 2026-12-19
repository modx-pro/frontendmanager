<?php
/**
 * Smoke check after the package was installed on a MODX stand in CI.
 * Usage: MODX_ROOT=/path/to/modx php _build/ci/smoke.php
 */
$root = getenv('MODX_ROOT');
if ($root === false || $root === '') {
    fwrite(STDERR, "MODX_ROOT is not set\n");
    exit(1);
}
$root = rtrim($root, '/') . '/';
if (!is_file($root . 'config.core.php')) {
    fwrite(STDERR, "MODX_ROOT does not contain config.core.php: {$root}\n");
    exit(1);
}

require $root . 'config.core.php';
require MODX_CORE_PATH . 'model/modx/modx.class.php';

$modx = new modX();
$modx->initialize('mgr');
$modx->getService('error', 'error.modError');

$errors = [];
foreach (['frontendmanager_frontend_offset', 'frontendmanager_frontend_hover', 'frontendmanager_orders_url'] as $key) {
    if (!$modx->getObject('modSystemSetting', ['key' => $key])) {
        $errors[] = 'system setting ' . $key;
    }
}
if (!$modx->getObject('modPlugin', ['name' => 'frontendmanager'])) {
    $errors[] = 'plugin frontendmanager';
}
if (!$modx->getObject('modChunk', ['name' => 'tpl.frontendmanager'])) {
    $errors[] = 'chunk tpl.frontendmanager';
}
if (!$modx->getObject('transport.modTransportPackage', ['package_name' => 'pdoTools', 'installed:IS NOT' => null])) {
    $errors[] = 'pdoTools';
}

if ($errors) {
    fwrite(STDERR, 'Missing after install: ' . implode(', ', $errors) . "\n");
    exit(1);
}

echo "frontendmanager and pdoTools are installed\n";
