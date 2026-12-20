# FrontendManager

[![Release](https://img.shields.io/github/v/release/modx-pro/frontendmanager)](https://github.com/modx-pro/frontendmanager/releases)
[![CI](https://img.shields.io/github/actions/workflow/status/modx-pro/frontendmanager/ci.yml?branch=master&label=CI)](https://github.com/modx-pro/frontendmanager/actions/workflows/ci.yml)
[![MODX Revolution](https://img.shields.io/badge/MODX-2.7%2B-2F4150?logo=modx&logoColor=white)](https://modx.com/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![pdoTools](https://img.shields.io/badge/pdoTools-required-3B5C69)](https://github.com/modx-pro/pdoTools)
[![License](https://img.shields.io/badge/license-GPL--2.0-blue)](core/components/frontendmanager/docs/license.txt)

[Русская версия](README.ru.md) | **English**

**FrontendManager (FM)** brings the MODX Revolution manager to the frontend of your site. The panel lets a logged-in manager edit the current page, manage users, context settings, system settings or the error log in a modal iframe, and clear the cache, without leaving the page they are looking at.

The panel is rendered only for the user groups from `frontendmanager_active_groups`, and its menu items follow the MODX permissions of the user, so a content editor sees only the sections they can open. The manager frame is loaded with a bit of CSS that hides the unnecessary blocks.

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Installation](#installation)
- [Settings](#settings)
- [Opening the manager](#opening-the-manager)
- [Extending](#extending)
- [Opening your own links in the panel](#opening-your-own-links-in-the-panel)
- [Development](#development)
- [Requirements](#requirements)
- [Contributing](#contributing)
- [License](#license)

## Features

- Edit the current page.
- Manage users.
- Open MiniShop2 or MiniShop3 orders, when a shop is installed.
- Edit the current context settings.
- Open the system settings.
- Read the error log.
- Clear the site cache.

## Screenshots

![FrontendManager modal window with the MODX manager](https://github.com/alexsoin/modx-frontendmanager/assets/3787132/6f7c3b30-cda5-4d5f-a2a9-f8a719ddbd0b)

![FrontendManager panel with the manager sections](https://github.com/alexsoin/modx-frontendmanager/assets/3787132/67f78c0a-9dd1-41b0-9464-f736b268a276)

## Installation

The extra is installed as a regular MODX transport package via **Extras → Installer**. During installation the **pdoTools** dependency is checked: if the package is missing, it is downloaded and installed automatically.

## Settings

All options are available in the MODX system settings (the **Frontend** and **Manager** areas):

| Setting | Description | Default |
| --- | --- | --- |
| `frontendmanager_frontend_position` | Panel position: `top` or `bottom` (other values fall back to `top`). | `top` |
| `frontendmanager_frontend_index` | Panel z-index. | `1040` |
| `frontendmanager_frontend_offset` | Shift the page by the panel height so the panel does not overlap the content. With the `bottom` position the padding is added at the bottom. | Off |
| `frontendmanager_frontend_hover` | Reveal the hidden panel when hovering the mode button or focusing inside the menu. | Off |
| `frontendmanager_contenttypes` | Content types the panel is rendered for, comma-separated. | `1` |
| `frontendmanager_ignore_templates` | Ignore resources with these templates (IDs, comma-separated). | |
| `frontendmanager_ignore_resources` | Ignore these resources (IDs, comma-separated). | |
| `frontendmanager_active_groups` | Render the panel only for these user groups (comma-separated, empty means all manager users). | `Administrator` |
| `frontendmanager_orders_url` | Orders page URL. When empty, it is detected from the installed MiniShop2/MiniShop3; without a shop the item is hidden. | |
| `frontendmanager_frontend_tpl` | Frontend panel chunk. | `tpl.frontendmanager` |
| `frontendmanager_frontend_css` | Frontend styles file. | `frontend.css` |
| `frontendmanager_frontend_js` | Frontend script file. | `frontend.js` |
| `frontendmanager_manager_css` | Manager styles file. | `manager.css` |
| `frontendmanager_manager_js` | Manager script file. | `manager.js` |

Package elements:

- Chunk `tpl.frontendmanager` renders the panel and its links.
- Plugin `frontendmanager` injects the panel into the page and loads the manager assets (for users logged into the manager).
- Connector `assets/components/frontendmanager/connector.php` clears the cache for the panel.

## Opening the manager

To open the manager, click the `MODX` icon in the panel with the middle mouse button, or with `ctrl+click` (`cmd+click` on macOS):

![MODX icon in the FrontendManager panel](https://github.com/alexsoin/modx-frontendmanager/assets/3787132/615b87dd-226c-4247-a5f6-0d2af37fcbb4)

## Extending

A plugin on the `OnFrontendManagerPanelItems` event can add its own items to the panel menu. Return an array of items:

```php
// Plugin code, event OnFrontendManagerPanelItems
return [
    [
        'url' => '/manager/?a=system/info',
        'icon' => 'settings', // the fm-icon-{icon} class of the panel
        'label' => 'myplugin_btn_info', // a lexicon key of your plugin
        'action' => 'iframe', // iframe opens the URL in the modal, cache clears the cache
    ],
];
```

An item needs at least `url` and `label`; `icon` defaults to `edit`, `action` to `iframe`.

## Opening your own links in the panel

The iframe can open not only the links of the FrontendManager panel but any manager page. For example, you can render an edit link for the administrator next to every article in an article catalog and edit them right from the list:

```html
<a href="/manager/?a=resource/update&id=111" onclick="event.preventDefault();frontendManager.open(this.href)">edit</a>
```

## Development

- Dev environment: `scripts/dev-up.sh` starts MODX 2.8.8 on PHP 7.4 at http://localhost:8080 (admin / AdminAdmin1). The MODX tree and database live in Docker volumes, not in the checkout.
  - Variables: `MODX_VERSION` (default `2.8.8-pl`), `PHP_VERSION` (default `7.4`), `HTTP_PORT` (default `8080`), `MARIADB_VERSION`, `COMPOSE_PROJECT_NAME`.
  - MODX 3: `MODX_VERSION=3.2.4-pl PHP_VERSION=8.2 HTTP_PORT=8081 scripts/dev-up.sh`.
  - Switch versions or start clean: `docker compose down -v`, then `scripts/dev-up.sh`.
  - Stop: `docker compose down` (`-v` also drops the database).
- PHP tests: `composer install && vendor/bin/phpunit`
- JS unit tests: `npm install && npm run test:js`
- JS lint and syntax check: `npm run lint:js && npm run check:syntax`
- E2E tests (Playwright): start a MODX stand with admin / AdminAdmin1 and run `FM_E2E_BASE_URL=http://127.0.0.1:8080 npm run test:e2e`

## Requirements

- **MODX Revolution**: >= 2.7 (2.x and 3.x)
- **PHP**: >= 7.4
- **pdoTools**: required dependency (installed automatically)

### Browsers

The panel targets modern browsers: it needs ES2019+, `fetch`, and `:scope` in JS selectors; the CSS uses custom properties and flexbox `gap`. `ResizeObserver` is used when available, with a `resize` fallback. Internet Explorer is not supported.

## Contributing

- [CONTRIBUTING.md](CONTRIBUTING.md) - the checks to run before a pull request.
- [SECURITY.md](SECURITY.md) - report a vulnerability privately.

## License

GPL-2.0. Full text: [license.txt](core/components/frontendmanager/docs/license.txt).
