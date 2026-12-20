<?php
class frontendManager {
	const DEFAULT_INDEX = 1040;
	const DEFAULT_CHUNK = 'tpl.frontendmanager';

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
			'position' => self::normalizePosition($this->modx->getOption('frontendmanager_frontend_position', null, 'top')),
			'index' => self::normalizeIndex($this->modx->getOption('frontendmanager_frontend_index', null, self::DEFAULT_INDEX)),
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
				'textModalClose' => $this->modx->lexicon('frontendmanager_text_modal_close'),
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
		$assets[] = '<style>:root { --fm-index: ' . self::normalizeIndex($this->config['index']) . '; }</style>';
		$assets[] = '<script defer>frontendManagerConfig=' . $this->modx->toJSON($config_js) . ';</script>';
		$assets[] = '<script src="' . $this->getAssetUrl($jsFile) . '" defer></script>';

		// The panel chunk is written in Fenom syntax: do not depend on pdotools_fenom_default.
		$this->pdoTools->config['useFenom'] = true;

		$ordersUrl = $this->getOrdersUrl();
		$chunk_fm = $this->pdoTools->getChunk(
			$this->modx->getOption('frontendmanager_frontend_tpl', NULL, self::DEFAULT_CHUNK),
			[
				'items' => $this->getPanelItems($ordersUrl),
				// Kept for custom chunks written for earlier versions.
				'orders_url' => $ordersUrl,
				'can_clear_cache' => $this->modx->hasPermission('empty_cache'),
			]
		);

		$assets = join(PHP_EOL, $assets);

		$output = preg_replace("/(<\/head>)/i", $assets . "\n\\1", $output, 1);
		$output = preg_replace("/(<\/body>)/i", $chunk_fm . "\n\\1", $output, 1);
	}

	/**
	 * Parses a comma-separated system setting: trims the values and drops the empty ones.
	 * @param string $value
	 * @return array
	 */
	public static function parseList($value) {
		$values = array_map('trim', explode(',', (string)$value));

		return array_values(array_filter($values, function ($item) {
			return $item !== '';
		}));
	}

	/**
	 * Only top and bottom are supported.
	 * @param string $position
	 * @return string
	 */
	public static function normalizePosition($position) {
		return in_array($position, ['top', 'bottom'], true) ? $position : 'top';
	}

	/**
	 * The panel z-index.
	 * @param mixed $index
	 * @return int
	 */
	public static function normalizeIndex($index) {
		$index = (int)$index;

		return $index > 0 ? $index : self::DEFAULT_INDEX;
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

	/**
	 * One link of the panel menu.
	 * @param string $url
	 * @param string $icon
	 * @param string $label
	 * @param string $action
	 * @return array
	 */
	protected function panelItem($url, $icon, $label, $action = 'iframe') {
		return [
			'url' => $url,
			'icon' => $icon,
			'label' => $label,
			'action' => $action,
		];
	}

	/**
	 * Links of the panel menu.
	 * Plugins can add their own links to the OnFrontendManagerPanelItems event:
	 * return an array of items with the same keys (url, icon, label, action).
	 * @param string $ordersUrl
	 * @return array
	 */
	protected function getPanelItems($ordersUrl = '') {
		$managerUrl = $this->modx->getOption('manager_url', null, MODX_MANAGER_URL);
		$resourceId = $this->modx->resource ? $this->modx->resource->get('id') : '';
		$items = [];
		if ($this->modx->hasPermission('edit_document')) {
			$items[] = $this->panelItem($managerUrl . '?a=resource/update&id=' . $resourceId, 'edit', 'frontendmanager_btn_edit');
		}
		if ($this->modx->hasPermission('edit_user')) {
			$items[] = $this->panelItem($managerUrl . '?a=security/user', 'user', 'frontendmanager_btn_users');
		}
		if ($ordersUrl !== '') {
			$items[] = $this->panelItem($ordersUrl, 'ms2', 'frontendmanager_btn_ms2');
		}
		if ($this->modx->hasPermission('edit_context')) {
			$items[] = $this->panelItem($managerUrl . '?id=0&a=context/update&key=' . $this->modx->context->key, 'context', 'frontendmanager_btn_context');
		}
		if ($this->modx->hasPermission('settings')) {
			$items[] = $this->panelItem($managerUrl . '?a=system/settings', 'settings', 'frontendmanager_btn_settings');
		}
		if ($this->modx->hasPermission('error_log_view')) {
			$items[] = $this->panelItem($managerUrl . '?a=system/event', 'log', 'frontendmanager_btn_log');
		}
		if ($this->modx->hasPermission('empty_cache')) {
			$items[] = $this->panelItem('#', 'cache', 'frontendmanager_btn_cache', 'cache');
		}

		$results = $this->modx->invokeEvent('OnFrontendManagerPanelItems', ['items' => $items]);
		if (is_array($results)) {
			foreach ($results as $result) {
				if (!is_array($result)) {
					continue;
				}
				foreach ($result as $item) {
					if (is_array($item) && !empty($item['url']) && !empty($item['label'])) {
						$items[] = array_merge(['icon' => 'edit', 'action' => 'iframe'], $item);
					}
				}
			}
		}

		return $items;
	}
}
