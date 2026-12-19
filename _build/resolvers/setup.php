<?php
/** @var xPDOTransport $transport */
if (!($transport instanceof xPDOTransport) || !$transport->xpdo) {
	return false;
}

/** @var modX $modx */
$modx = $transport->xpdo;
$packages = [
	'pdoTools' => 'modx.com',
];

$allMessages = [
	'ru' => [
		'already_installed' => 'Дополнение <b>{package}</b> уже установлено',
		'provider_not_found' => 'Не найден провайдер пакетов для установки <b>{package}</b>',
		'not_found' => 'Дополнение <b>{package}</b> не найдено в репозитории {provider}',
		'minimum_supports' => 'Дополнение <b>{package}</b> несовместимо с этой версией MODX (требуется {version} и новее)',
		'download_failed' => 'Не удалось скачать дополнение <b>{package}</b>',
		'not_found_during_installation' => 'Дополнение <b>{package}</b> не найдено при установке',
		'installed' => 'Дополнение <b>{package}</b> установлено',
		'install_failed' => 'Не удалось установить дополнение <b>{package}</b>',
	],
	'en' => [
		'already_installed' => 'The add-on <b>{package}</b> is already installed',
		'provider_not_found' => 'No package provider found to install <b>{package}</b>',
		'not_found' => 'The add-on <b>{package}</b> was not found in the {provider} repository',
		'minimum_supports' => 'The add-on <b>{package}</b> is not compatible with this MODX version (requires {version} or newer)',
		'download_failed' => 'Failed to download the add-on <b>{package}</b>',
		'not_found_during_installation' => 'The add-on <b>{package}</b> was not found during installation',
		'installed' => 'The add-on <b>{package}</b> has been installed',
		'install_failed' => 'Failed to install the add-on <b>{package}</b>',
	],
];

$language = $modx->getOption('manager_language', null, 'en');
$messages = isset($allMessages[$language]) ? $allMessages[$language] : $allMessages['en'];

/**
 * Returns a localized message with placeholders replaced.
 * @param string $key
 * @param array $data
 * @return string
 */
$message = function ($key, array $data = []) use ($messages) {
	$text = isset($messages[$key]) ? $messages[$key] : $key;
	foreach ($data as $name => $value) {
		$text = str_replace('{' . $name . '}', $value, $text);
	}
	return $text;
};

/**
 * Installs a MODX package from a provider.
 * @param string $packageName
 * @param string|null $providerName
 * @return array
 */
$installPackage = function ($packageName, $providerName = null) use ($modx, $message) {
	// Already installed?
	if ($modx->getObject('transport.modTransportPackage', ['package_name' => $packageName, 'installed:IS NOT' => null])) {
		return ['success' => 1, 'message' => $message('already_installed', ['package' => $packageName])];
	}

	$provider = null;
	if ($providerName) {
		$provider = $modx->getObject('transport.modTransportProvider', ['service_url:LIKE' => '%' . $providerName . '%']);
	}
	if (!$provider) {
		$provider = $modx->getObject('transport.modTransportProvider', 1);
	}
	if (!$provider) {
		return ['success' => 0, 'message' => $message('provider_not_found', ['package' => $packageName])];
	}

	try {
		$result = $provider->find(['query' => $packageName]);
	}
	catch (Exception $e) {
		$result = null;
	}
	// find() normally returns [total, rows], but some versions return just rows or a string on error.
	$rows = (is_array($result) && isset($result[1]) && is_array($result[1])) ? $result[1] : [];
	$candidates = array_values(array_filter($rows, function ($item) use ($packageName) {
		return isset($item['name']) && strtolower($item['name']) === strtolower($packageName);
	}));
	if (!$candidates) {
		return ['success' => 0, 'message' => $message('not_found', [
			'package' => $packageName,
			'provider' => $providerName ?: $provider->get('name'),
		])];
	}

	if ($modx->version === null) {
		$modx->getVersionData();
	}
	$modxVersion = isset($modx->version['full_version']) ? $modx->version['full_version'] : '0';

	// Pick the newest package that supports this MODX version.
	$installable = null;
	foreach ($candidates as $candidate) {
		$minimum = !empty($candidate['minimum_supports']) ? $candidate['minimum_supports'] : '0';
		if (version_compare($modxVersion, $minimum, '<')) {
			continue;
		}
		$breaksAt = !empty($candidate['breaks_at']) ? $candidate['breaks_at'] : '';
		if ($breaksAt !== '' && version_compare($modxVersion, $breaksAt, '>=')) {
			continue;
		}
		$version = isset($candidate['version-compiled']) ? $candidate['version-compiled'] : $candidate['version'];
		$installableVersion = $installable === null
			? null
			: (isset($installable['version-compiled']) ? $installable['version-compiled'] : $installable['version']);
		if ($installable === null || version_compare($version, $installableVersion, '>')) {
			$installable = $candidate;
		}
	}
	if ($installable === null) {
		return ['success' => 0, 'message' => $message('minimum_supports', [
			'package' => $packageName,
			'version' => $candidates[0]['minimum_supports'],
		])];
	}

	$args = !empty($installable['location']) ? ['location' => $installable['location']] : [];
	if (!$provider->transfer($installable['signature'], null, $args)) {
		return ['success' => 0, 'message' => $message('download_failed', ['package' => $packageName])];
	}

	$package = $modx->getObject('transport.modTransportPackage', ['signature' => $installable['signature']]);
	if (!$package) {
		return ['success' => 0, 'message' => $message('not_found_during_installation', ['package' => $packageName])];
	}

	if ($package->save() && $package->install()) {
		return ['success' => 1, 'message' => $message('installed', ['package' => $packageName])];
	}

	return ['success' => 0, 'message' => $message('install_failed', ['package' => $packageName])];
};

$success = true;
/** @var array $options */
switch ($options[xPDOTransport::PACKAGE_ACTION]) {
	case xPDOTransport::ACTION_INSTALL:
	case xPDOTransport::ACTION_UPGRADE:
		foreach ($packages as $name => $providerName) {
			$modx->log(modX::LOG_LEVEL_INFO, "Trying to install <b>{$name}</b>. Please wait...");
			$response = $installPackage($name, $providerName);
			$modx->log($response['success'] ? modX::LOG_LEVEL_INFO : modX::LOG_LEVEL_ERROR, $response['message']);
			if (empty($response['success'])) {
				$success = false;
			}
		}
		break;

	case xPDOTransport::ACTION_UNINSTALL:
		break;
}

return $success;
