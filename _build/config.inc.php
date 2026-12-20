<?php

if (!defined('MODX_CORE_PATH')) {
    if (getenv('MODX_CORE_PATH')) {
        define('MODX_CORE_PATH', rtrim(getenv('MODX_CORE_PATH'), '/') . '/');
    } else {
        $path = dirname(__FILE__);
        while (!file_exists($path . '/core/config/config.inc.php') && (strlen($path) > 1)) {
            $path = dirname($path);
        }
        define('MODX_CORE_PATH', $path . '/core/');
    }
}

return [
    'name' => 'frontendManager',
    'name_lower' => 'frontendmanager',
    'version' => '2.1.1',
    'release' => 'pl',
    // Install package to site right after build; PKG_DIST=1 only builds it
    'install' => !getenv('PKG_DIST'),
    // Which elements should be updated on package upgrade
    'update' => [
        'chunks' => true,
        'plugins' => true,
        'settings' => true,
    ],
    // Which elements should be static by default
    'static' => [
        'chunks' => false,
        'plugins' => false,
    ],
    // Log settings
    'log_level' => !empty($_REQUEST['download']) ? 0 : 3,
    'log_target' => php_sapi_name() == 'cli' ? 'ECHO' : 'HTML',
    // Download transport.zip after build
    'download' => !empty($_REQUEST['download']),
];
