<?php
if (!$modx->user->hasSessionContext('mgr')) return;
if (!$modx->user->isMember(explode(',', $modx->getOption('frontendmanager_active_groups', null, '')))) return;
if ($modx->resource) {
	if (in_array($modx->resource->get('id'), explode(',', $modx->getOption('frontendmanager_ignore_resources', null, '')))) return;
	if (in_array($modx->resource->get('template'), explode(',', $modx->getOption('frontendmanager_ignore_templates', null, '')))) return;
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
		$managerCss = 'mgr/' . $modx->getOption('frontendmanager_manager_css', NULL, 'manager.css');
		$managerJs = 'mgr/' . $modx->getOption('frontendmanager_manager_js', NULL, 'manager.js');
		$cssPath = MODX_ASSETS_PATH . 'components/frontendmanager/css/' . $managerCss;
		$jsPath = MODX_ASSETS_PATH . 'components/frontendmanager/js/' . $managerJs;
		$modx->regClientCSS(MODX_ASSETS_URL . 'components/frontendmanager/css/' . $managerCss . (is_file($cssPath) ? '?v=' . filemtime($cssPath) : ''));
		$modx->regClientStartupScript(MODX_ASSETS_URL . 'components/frontendmanager/js/' . $managerJs . (is_file($jsPath) ? '?v=' . filemtime($jsPath) : ''));
        }
        break;
    default:
        break;
}
return;
