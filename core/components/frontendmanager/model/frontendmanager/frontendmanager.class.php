<?php
class frontendManager {
	/** @var modX $modx */
	public $modx;
	/** @var array $config */
	public $config = array();
	/** @var array $initialized */
	public $initialized = array();
	/** @var pdoFetch|null $pdoTools */
	public $pdoTools;

	/**
	 * @param modX $modx
	 * @param array $config
	 */
	function __construct(modX &$modx, array $config = array()){
		$this->modx =& $modx;

		$corePath = $this->modx->getOption('frontendmanager_core_path', $config, $this->modx->getOption('core_path') . 'components/frontendmanager/');
		$assetsUrl = $this->modx->getOption('frontendmanager_assets_url', $config, $this->modx->getOption('assets_url') . 'components/frontendmanager/');

		$this->config = array_merge(array(
			'assetsUrl' => $assetsUrl,
			'cssUrl' => $assetsUrl . 'css/',
			'jsUrl' => $assetsUrl . 'js/',
			'position' => $this->modx->getOption('frontendmanager_frontend_position', null, 'top'),
			'offset' => (bool)$this->modx->getOption('frontendmanager_frontend_offset', null, false),
			'hover' => (bool)$this->modx->getOption('frontendmanager_frontend_hover', null, false),
			'corePath' => $corePath,
			'modelPath' => $corePath . 'model/',
			'chunksPath' => $corePath . 'elements/chunks/',
			'templatesPath' => $corePath . 'elements/templates/',
			'chunkSuffix' => '.chunk.tpl',
			'snippetsPath' => $corePath . 'elements/snippets/',
			'processorsPath' => $corePath . 'processors/'
		), $config);

		$this->modx->addPackage('frontendmanager', $this->config['modelPath']);
		$this->modx->lexicon->load('frontendmanager:default');

		$this->pdoTools = $this->modx->getService('pdoFetch');
		if (!$this->pdoTools) {
			$this->modx->log(modX::LOG_LEVEL_ERROR, '[frontendManager] pdoTools is not installed, the frontend panel is disabled. Install pdoTools from the package manager.');
			return;
		}
		$this->pdoTools->setConfig($this->config);
	}


	public function initialize($ctx = 'web', $scriptProperties = array()){
		if (!$this->pdoTools) {
			return false;
		}

		$this->config = array_merge($this->config, $scriptProperties);
		if (!empty($this->initialized[$ctx])) {
			return true;
		}
		$this->initialized[$ctx] = true;

		$config_js = array(
			'ctx' => $ctx,
			'jsUrl' => $this->config['jsUrl'],
			'cssUrl' => $this->config['cssUrl'],
			'position' => $this->config['position'],
			'offset' => $this->config['offset'],
			'hover' => $this->config['hover'],
			'connectorUrl' => MODX_ASSETS_URL . 'components/frontendmanager/connector.php',
			'modal' => [
				'textModalLoad' => $this->modx->lexicon('frontendmanager_text_modal_load'),
				'textModalTitle' => $this->modx->lexicon('frontendmanager_manager_title'),
			],
		);

		$output = &$this->modx->resource->_output;
		$assets = [];

		if (strpos($output, '</head>') === false || strpos($output, '</body>') === false) {
			return;
		}

		$cssFile = 'css/web/' . $this->modx->getOption('frontendmanager_frontend_css', NULL, 'frontend.css');
		$jsFile = 'js/web/' . $this->modx->getOption('frontendmanager_frontend_js', NULL, 'frontend.js');
		$assets[] = '<link rel="stylesheet" href="' . $this->getAssetUrl($cssFile) . '" type="text/css">';
		$assets[] = '<script defer>frontendManagerConfig=' . $this->modx->toJSON($config_js) . ';</script>';
		$assets[] = '<script src="' . $this->getAssetUrl($jsFile) . '" defer></script>';

		// The panel chunk is written in Fenom syntax: do not depend on pdotools_fenom_default.
		$this->pdoTools->config['useFenom'] = true;

		$managerUrl = $this->modx->getOption('manager_url', null, MODX_MANAGER_URL);
		$resourceId = $this->modx->resource ? $this->modx->resource->get('id') : 0;
		$items = [
			[
				'url' => $managerUrl . '?a=resource/update&id=' . $resourceId,
				'icon' => 'edit',
				'label' => 'frontendmanager_btn_edit',
				'action' => 'iframe',
			],
			[
				'url' => $managerUrl . '?a=security/user',
				'icon' => 'user',
				'label' => 'frontendmanager_btn_users',
				'action' => 'iframe',
			],
		];
		$ordersUrl = $this->getOrdersUrl();
		if ($ordersUrl !== '') {
			$items[] = [
				'url' => $ordersUrl,
				'icon' => 'ms2',
				'label' => 'frontendmanager_btn_ms2',
				'action' => 'iframe',
			];
		}
		$items[] = [
			'url' => $managerUrl . '?id=0&a=context/update&key=' . $this->modx->context->key,
			'icon' => 'context',
			'label' => 'frontendmanager_btn_context',
			'action' => 'iframe',
		];
		$items[] = [
			'url' => $managerUrl . '?a=system/settings',
			'icon' => 'settings',
			'label' => 'frontendmanager_btn_settings',
			'action' => 'iframe',
		];
		$items[] = [
			'url' => $managerUrl . '?a=system/event',
			'icon' => 'log',
			'label' => 'frontendmanager_btn_log',
			'action' => 'iframe',
		];
		if ($this->modx->hasPermission('empty_cache')) {
			$items[] = [
				'url' => '#',
				'icon' => 'cache',
				'label' => 'frontendmanager_btn_cache',
				'action' => 'cache',
			];
		}

		$chunk_fm = $this->pdoTools->getChunk(
			$this->modx->getOption('frontendmanager_frontend_tpl', NULL, 'tpl.frontendmanager.panel'),
			['items' => $items]
		);

		$assets = join(PHP_EOL, $assets);

		$output = preg_replace("/(<\/head>)/i", $assets . "\n\\1", $output, 1);
		$output = preg_replace("/(<\/body>)/i", $chunk_fm . "\n\\1", $output, 1);
	}

	/**
	 * Adds the file modification time to the asset URL to bust the browser cache.
	 * @param string $url
	 * @param string $path
	 * @return string
	 */
	public static function versionAssetUrl($url, $path) {
		if (!is_file($path)) {
			return $url;
		}

		return $url . (strpos($url, '?') === false ? '?' : '&') . 'v=' . filemtime($path);
	}

	/**
	 * Versioned URL of a frontend asset, relative to the component assets directory.
	 * @param string $file
	 * @return string
	 */
	protected function getAssetUrl($file) {
		$url = $this->config['assetsUrl'] . $file;
		$path = MODX_ASSETS_PATH . 'components/frontendmanager/' . $file;

		// The assets URL can be overridden: map it back to the file system when it points into MODX assets.
		$assetsUrl = $this->modx->getOption('assets_url', null, MODX_ASSETS_URL);
		if ($assetsUrl && strpos($url, $assetsUrl) === 0) {
			$path = MODX_ASSETS_PATH . substr($url, strlen($assetsUrl));
		}

		return self::versionAssetUrl($url, $path);
	}

	/**
	 * The orders page URL: the system setting or the manager page of the installed shop.
	 * @return string
	 */
	protected function getOrdersUrl() {
		$url = trim((string)$this->modx->getOption('frontendmanager_orders_url', null, ''));
		if ($url !== '') {
			return $url;
		}

		$version = $this->modx->getVersionData();
		$fullVersion = isset($version['full_version']) ? $version['full_version'] : '0';
		// MiniShop2 does not work on MODX 3, MiniShop3 is the shop there.
		$namespaces = version_compare($fullVersion, '3.0', '>=')
			? ['minishop3']
			: ['minishop2'];
		$managerUrl = $this->modx->getOption('manager_url', null, MODX_MANAGER_URL);

		foreach ($namespaces as $namespace) {
			if ($this->modx->getObject('modNamespace', ['name' => $namespace])
				&& is_dir(MODX_CORE_PATH . 'components/' . $namespace)) {
				return $managerUrl . '?a=mgr/orders&namespace=' . $namespace;
			}
		}

		return '';
	}
}
