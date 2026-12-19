<?php
/** @var xPDOTransport $transport */
/** @var array $options */
if (!($transport instanceof xPDOTransport) || !$transport->xpdo) {
	return false;
}

/** @var modX $modx */
$modx = $transport->xpdo;
$packages = [
	'pdoTools' => [
		'provider' => 'modx.com',
		'version' => '2.1.0-pl',
	],
];

$allMessages = [
	'ru' => [
		'already_installed' => 'Дополнение <b>{package}</b> уже установлено',
		'provider_not_found' => 'Не найден провайдер пакетов для установки <b>{package}</b>',
		'not_found' => 'Дополнение <b>{package}</b> не найдено в репозитории {provider}',
		'not_compatible' => 'Дополнение <b>{package}</b> несовместимо с этой версией MODX{requirement}',
		'requirement' => ' (требуется {version} и новее)',
		'download_failed' => 'Не удалось скачать дополнение <b>{package}</b>',
		'not_found_during_installation' => 'Дополнение <b>{package}</b> не найдено при установке',
		'installed' => 'Дополнение <b>{package}</b> установлено',
		'install_failed' => 'Не удалось установить дополнение <b>{package}</b>. Установите его вручную в менеджере пакетов, иначе панель FM не будет работать',
		'unsatisfied' => 'Дополнение <b>{package}</b> ({signature}) требует {requires}. Сейчас PHP {php}, MODX {modx}. Установите совместимую версию вручную в менеджере пакетов',
	],
	'en' => [
		'already_installed' => 'The add-on <b>{package}</b> is already installed',
		'provider_not_found' => 'No package provider found to install <b>{package}</b>',
		'not_found' => 'The add-on <b>{package}</b> was not found in the {provider} repository',
		'not_compatible' => 'The add-on <b>{package}</b> is not compatible with this MODX version{requirement}',
		'requirement' => ' (requires {version} or newer)',
		'download_failed' => 'Failed to download the add-on <b>{package}</b>',
		'not_found_during_installation' => 'The add-on <b>{package}</b> was not found during installation',
		'installed' => 'The add-on <b>{package}</b> has been installed',
		'install_failed' => 'Failed to install the add-on <b>{package}</b>. Install it manually in the package manager, otherwise the FM panel will not work',
		'unsatisfied' => 'The add-on <b>{package}</b> ({signature}) requires {requires}. Current PHP {php}, MODX {modx}. Install a compatible version manually in the package manager',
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
 * The version of a package row returned by modTransportProvider::find().
 * @param array $package
 * @return string
 */
$getVersion = function (array $package) {
	return isset($package['version-compiled']) ? $package['version-compiled'] : $package['version'];
};

$versionData = $modx->getVersionData();
$modxVersion = isset($versionData['full_version']) ? $versionData['full_version'] : '0';

/**
 * Installs a MODX package from a provider.
 * @param string $packageName
 * @param array $packageData
 * @return array
 */
$installPackage = function ($packageName, array $packageData) use ($modx, $message, $getVersion, $modxVersion) {
	$minimumVersion = !empty($packageData['version']) ? $packageData['version'] : '0';
	$providerName = !empty($packageData['provider']) ? $packageData['provider'] : null;

	// Already installed and new enough?
	$installed = $modx->getObject('transport.modTransportPackage', [
		'package_name' => $packageName,
		'installed:IS NOT' => null,
	]);
	if ($installed) {
		$installed->parseSignature();
		if ($installed->compareVersion($minimumVersion, '<=')) {
			return ['success' => 1, 'message' => $message('already_installed', ['package' => $packageName])];
		}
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

	// latest() returns every release of the package, newest first in common installs.
	$rows = [];
	try {
		$rows = $provider->latest($packageName);
	}
	catch (Exception $e) {
		$rows = [];
	}
	if (!is_array($rows) || !$rows) {
		try {
			$result = $provider->find(['query' => $packageName]);
		}
		catch (Exception $e) {
			$result = null;
		}
		// find() normally returns [total, rows], but some versions return rows only.
		if (is_array($result)) {
			if (isset($result[1]) && is_array($result[1])) {
				$rows = $result[1];
			}
			elseif (isset($result[0]) && is_array($result[0]) && isset($result[0]['name'])) {
				$rows = $result;
			}
		}
	}

	$candidates = array_values(array_filter($rows, function ($item) use ($packageName) {
		return isset($item['name']) && strtolower($item['name']) === strtolower($packageName);
	}));
	if (!$candidates) {
		return ['success' => 0, 'message' => $message('not_found', [
			'package' => $packageName,
			'provider' => $providerName ?: $provider->get('name'),
		])];
	}

	// Try the newest release first and fall back to older ones.
	usort($candidates, function ($a, $b) use ($getVersion) {
		return version_compare($getVersion($b), $getVersion($a));
	});

	$requiredVersion = '0';
	$response = null;
	$requirementResponse = null;
	foreach ($candidates as $candidate) {
		$minimum = !empty($candidate['minimum_supports']) ? $candidate['minimum_supports'] : '0';
		if (version_compare($minimum, $requiredVersion, '>')) {
			$requiredVersion = $minimum;
		}
		if (version_compare($modxVersion, $minimum, '<')) {
			continue;
		}
		$breaksAt = !empty($candidate['breaks_at']) ? $candidate['breaks_at'] : '';
		if ($breaksAt !== '' && version_compare($modxVersion, $breaksAt, '>=')) {
			continue;
		}

		$args = !empty($candidate['location']) ? ['location' => $candidate['location']] : [];
		if (!$provider->transfer($candidate['signature'], null, $args)) {
			$response = ['success' => 0, 'message' => $message('download_failed', ['package' => $packageName])];
			continue;
		}

		$package = $modx->getObject('transport.modTransportPackage', ['signature' => $candidate['signature']]);
		if (!$package) {
			$response = ['success' => 0, 'message' => $message('not_found_during_installation', ['package' => $packageName])];
			continue;
		}

		// The transport attributes name the PHP and MODX versions the release needs.
		$attributes = $package->get('attributes');
		$requires = is_array($attributes) && isset($attributes['requires']) && is_array($attributes['requires'])
			? $attributes['requires']
			: [];
		$unsatisfied = [];
		if (isset($requires['php']) && !xPDOTransport::satisfies(PHP_VERSION, $requires['php'])) {
			$unsatisfied['php'] = $requires['php'];
		}
		if (isset($requires['modx']) && !xPDOTransport::satisfies($modxVersion, $requires['modx'])) {
			$unsatisfied['modx'] = $requires['modx'];
		}
		if ($unsatisfied) {
			// This release does not fit: drop it and try an older one.
			$package->remove();
			@unlink($modx->getOption('core_path') . 'packages/' . $candidate['signature'] . '.transport.zip');
			$requiresText = [];
			foreach ($unsatisfied as $dependency => $constraint) {
				$requiresText[] = $dependency . ' ' . $constraint;
			}
			$requirementResponse = ['success' => 0, 'message' => $message('unsatisfied', [
				'package' => $packageName,
				'signature' => $candidate['signature'],
				'requires' => implode(', ', $requiresText),
				'php' => PHP_VERSION,
				'modx' => $modxVersion,
			])];
			continue;
		}

		if ($package->save() && $package->install()) {
			return ['success' => 1, 'message' => $message('installed', ['package' => $packageName])];
		}

		// Not a requirement problem: keep the package so it can be retried by hand.
		$response = ['success' => 0, 'message' => $message('install_failed', ['package' => $packageName])];
		break;
	}

	if ($requirementResponse) {
		return $requirementResponse;
	}
	if ($response) {
		return $response;
	}

	$requirement = version_compare($requiredVersion, '0', '>')
		? $message('requirement', ['version' => $requiredVersion])
		: '';
	return ['success' => 0, 'message' => $message('not_compatible', ['package' => $packageName, 'requirement' => $requirement])];
};

$success = true;
switch ($options[xPDOTransport::PACKAGE_ACTION]) {
	case xPDOTransport::ACTION_INSTALL:
	case xPDOTransport::ACTION_UPGRADE:
		foreach ($packages as $name => $packageData) {
			$modx->log(modX::LOG_LEVEL_INFO, "Trying to install <b>{$name}</b>. Please wait...");
			$response = $installPackage($name, $packageData);
			$modx->log($response['success'] ? modX::LOG_LEVEL_INFO : modX::LOG_LEVEL_ERROR, $response['message']);
			if (empty($response['success'])) {
				$success = false;
			}
		}
		break;
}

return $success;
