<?php
/**
 * Runs INSIDE the php container: builds the transport package from /src and
 * installs it into the dev MODX at $MODX_ROOT.
 */
$modxBase = getenv('MODX_ROOT') ?: '/work/modx/';

putenv('MODX_CORE_PATH=' . rtrim($modxBase, '/') . '/core/');
chdir('/src');
require '/src/_build/build.php';
