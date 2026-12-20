<?php
if (!$modx->user->hasSessionContext('mgr')) return;
require_once MODX_CORE_PATH . 'components/frontendmanager/model/frontendmanager/frontendmanager.class.php';
$allowedGroups = frontendManager::parseList($modx->getOption('frontendmanager_active_groups', null, ''));
if ($allowedGroups && !$modx->user->isMember($allowedGroups)) return;
if ($modx->resource) {
	if (in_array($modx->resource->get('id'), frontendManager::parseList($modx->getOption('frontendmanager_ignore_resources', null, '')))) return;
	if (in_array($modx->resource->get('template'), frontendManager::parseList($modx->getOption('frontendmanager_ignore_templates', null, '')))) return;
}
switch ($modx->event->name) {
    case 'OnWebPagePrerender':
	if (!$modx->resource->get('template')) break;
        $frontendManager = $modx->getService('frontendmanager','frontendManager', MODX_CORE_PATH . 'components/frontendmanager/model/frontendmanager/', array());
        if(!$frontendManager) return;
	$contentTypes = explode(',', $modx->getOption('frontendmanager_contenttypes'));
        if (in_array($modx->resource->content_type, $contentTypes)) {
		$modx->resource->_output .=  $frontendManager->initialize($modx->context->key);
        }
        break;
    case 'OnBeforeManagerPageInit':
        if (!empty($_GET['frame'])) {
		require_once MODX_CORE_PATH . 'components/frontendmanager/model/frontendmanager/frontendmanager.class.php';
		$managerCss = 'mgr/' . $modx->getOption('frontendmanager_manager_css', NULL, 'manager.css');
		$managerJs = 'mgr/' . $modx->getOption('frontendmanager_manager_js', NULL, 'manager.js');
		$modx->regClientCSS(frontendManager::versionAssetUrl(
			MODX_ASSETS_URL . 'components/frontendmanager/css/' . $managerCss,
			MODX_ASSETS_PATH . 'components/frontendmanager/css/' . $managerCss
		));
		$modx->regClientStartupScript(frontendManager::versionAssetUrl(
			MODX_ASSETS_URL . 'components/frontendmanager/js/' . $managerJs,
			MODX_ASSETS_PATH . 'components/frontendmanager/js/' . $managerJs
		));
        }
        break;
    default:
        break;
}
return;
