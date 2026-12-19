<?php
require dirname(__DIR__) . '/core/components/frontendmanager/model/frontendmanager/frontendmanager.class.php';
require dirname(__DIR__) . '/_build/lib/ChangelogCheck.php';

// Constants the component expects from a MODX bootstrap, pointed at temp dirs for tests.
if (!defined('MODX_CORE_PATH')) {
    define('MODX_CORE_PATH', sys_get_temp_dir() . '/fm-tests-core/');
}
if (!defined('MODX_ASSETS_PATH')) {
    define('MODX_ASSETS_PATH', sys_get_temp_dir() . '/fm-tests-assets/');
}
if (!defined('MODX_ASSETS_URL')) {
    define('MODX_ASSETS_URL', '/assets/');
}
if (!defined('MODX_MANAGER_URL')) {
    define('MODX_MANAGER_URL', '/manager/');
}
