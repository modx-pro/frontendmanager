<?php
/** @var xPDOTransport $transport */
/** @var array $options */
if (!($transport instanceof xPDOTransport) || !$transport->xpdo) {
	return true;
}

/** @var modX $modx */
$modx = $transport->xpdo;

if ($options[xPDOTransport::PACKAGE_ACTION] === xPDOTransport::ACTION_UPGRADE
	&& !empty($options['chunks']) && !empty($options['update_chunks'])) {
	foreach ($options['update_chunks'] as $name) {
		if (!empty($options['chunks'][$name]) && $chunk = $modx->getObject('modChunk', ['name' => $name])) {
			$chunk->set('snippet', $options['chunks'][$name]);
			$chunk->save();
			$modx->log(modX::LOG_LEVEL_INFO, 'Updated chunk "<b>' . $name . '</b>"');
		}
	}
}

return true;
