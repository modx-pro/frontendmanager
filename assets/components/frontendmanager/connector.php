<?php
/**
 * Clears the site cache for the FrontendManager panel.
 *
 * Runs in the mgr context with the session of the logged-in manager user, so
 * the panel does not have to expose the manager auth token in the page HTML.
 */
$root = dirname(dirname(dirname(__DIR__)));
require_once $root . '/config.core.php';

if (!defined('MODX_CORE_PATH')) {
    exit;
}

$isModx3 = file_exists(MODX_CORE_PATH . 'src/Revolution/modX.php');

if ($isModx3) {
    require_once MODX_CORE_PATH . 'vendor/autoload.php';
    /** @var \MODX\Revolution\modX $modx */
    $modx = \MODX\Revolution\modX::getInstance();
}
else {
    require_once MODX_CORE_PATH . 'model/modx/modx.class.php';
    /** @var modX $modx */
    $modx = new modX();
}
$modx->initialize('mgr');
$modx->getService('error', 'error.modError');

header('Content-Type: application/json; charset=UTF-8');

$fail = function ($code, $message) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $fail(405, 'Method not allowed');
}

// A custom header cannot be set by a cross-origin form or a simple request.
$requestedWith = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) : '';
if ($requestedWith !== 'xmlhttprequest') {
    $fail(403, 'Access denied');
}

if (!$modx->user->hasSessionContext('mgr') || !$modx->hasPermission('empty_cache')) {
    $fail(403, 'Access denied');
}

$response = $modx->runProcessor('system/clearcache');
$success = $response && !$response->isError();

echo json_encode([
    'success' => (bool)$success,
    'message' => $success ? '' : 'Could not clear the cache',
]);
