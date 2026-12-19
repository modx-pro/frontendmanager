<?php
/** @var xPDOTransport $transport */
/** @var array $options */
if (!($transport instanceof xPDOTransport) || !$transport->xpdo) {
	return true;
}

/** @var modX $modx */
$modx = $transport->xpdo;

// The file resolver does not delete files that are no longer in the package.
$file = MODX_ASSETS_PATH . 'components/frontendmanager/css/fonts/flaticon.html';
if (is_file($file) && !@unlink($file)) {
	$modx->log(modX::LOG_LEVEL_WARN, '[frontendManager] Could not remove the obsolete font demo at ' . $file);
}

$path = MODX_ASSETS_PATH . 'components/frontendmanager/vendor/contenttools';
if (is_dir($path)) {
	$manager = $modx->getCacheManager();
	if (!$manager || !$manager->deleteTree($path, ['deleteTop' => true, 'skipDirs' => false, 'extensions' => []])) {
		$modx->log(modX::LOG_LEVEL_WARN, '[frontendManager] Could not remove the obsolete ContentTools vendor at ' . $path);
	}
}

return true;
