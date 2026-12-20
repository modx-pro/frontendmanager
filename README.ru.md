# FrontendManager

[![MODX Revolution](https://img.shields.io/badge/MODX-2.7%2B-2F4150?logo=modx&logoColor=white)](https://modx.com/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![pdoTools](https://img.shields.io/badge/pdoTools-required-3B5C69)](https://github.com/modx-pro/pdoTools)
[![License](https://img.shields.io/badge/license-GPL--2.0-blue)](core/components/frontendmanager/docs/license.txt)

Английская версия: [README.md](README.md).

**FrontendManager (FM)** - панель управления **MODX Revolution** прямо на фронтенде сайта: быстрый доступ к редактированию страниц, пользователям, настройкам контекста и другим разделам админки в модальном окне с iframe, без перехода в manager.

Компонент грузит фрейм админки и добавляет в него немного CSS, чтобы скрыть ненужные блоки.

## Возможности

- Редактирование текущей страницы
- Пользователи
- Заказы (MiniShop2 / MiniShop3)
- Настройки контекста
- Настройки системы
- Журнал ошибок
- Очистка кэша

## Скриншоты

![модальное окно панели управления FrontendManager](https://github.com/alexsoin/modx-frontendmanager/assets/3787132/6f7c3b30-cda5-4d5f-a2a9-f8a719ddbd0b)

![панель управления FrontendManager](https://github.com/alexsoin/modx-frontendmanager/assets/3787132/67f78c0a-9dd1-41b0-9464-f736b268a276)

## Установка

Дополнение ставится как обычный транспортный пакет MODX через **Extras → Installer**. При установке проверяется зависимость **pdoTools**: если пакета нет, он скачивается и устанавливается автоматически.

## Настройки

Все параметры доступны в системных настройках MODX (области **Frontend** и **Manager**):

| Настройка | Описание | По умолчанию |
| --- | --- | --- |
| `frontendmanager_frontend_position` | Позиция панели: `top` или `bottom` (остальные значения заменяются на `top`). | `top` |
| `frontendmanager_frontend_index` | Z-index панели. | `1040` |
| `frontendmanager_frontend_offset` | Сдвигать страницу на высоту панели, чтобы она не перекрывала контент. Для позиции `bottom` отступ добавляется снизу. | Выключено |
| `frontendmanager_frontend_hover` | Раскрывать скрытую панель при наведении на кнопку режима или фокусе в меню. | Выключено |
| `frontendmanager_contenttypes` | Типы содержимого для вывода панели, через запятую. | `1` |
| `frontendmanager_ignore_templates` | Игнорировать ресурсы с указанными шаблонами (ID через запятую). | |
| `frontendmanager_ignore_resources` | Игнорировать указанные ресурсы (ID через запятую). | |
| `frontendmanager_active_groups` | Выводить панель только указанным группам пользователей (через запятую, пусто означает всех пользователей админки). | `Administrator` |
| `frontendmanager_orders_url` | Ссылка на заказы. Если пусто, определяется по установленному MiniShop2/MiniShop3; без магазина пункт скрыт. | |
| `frontendmanager_frontend_tpl` | Чанк панели для фронтенда. | `tpl.frontendmanager` |
| `frontendmanager_frontend_css` | Файл стилей для фронтенда. | `frontend.css` |
| `frontendmanager_frontend_js` | Файл скрипта для фронтенда. | `frontend.js` |
| `frontendmanager_manager_css` | Файл стилей для админки. | `manager.css` |
| `frontendmanager_manager_js` | Файл скрипта для админки. | `manager.js` |

Элементы дополнения:

- Чанк `tpl.frontendmanager` выводит панель и её ссылки.
- Плагин `frontendmanager` вставляет панель на страницу (для пользователей, залогиненных в админку).

## Переход в админку

Чтобы открыть админку, нажмите на иконку `MODX` в панели средней кнопкой мыши или с `ctrl+click` (`cmd+click` на macOS):

![иконка MODX в панели управления FrontendManager](https://github.com/alexsoin/modx-frontendmanager/assets/3787132/615b87dd-226c-4247-a5f6-0d2af37fcbb4)

## Дополнительно

В iframe можно открывать не только ссылки панели FrontendManager, но и любые страницы админки. Например, можно вывести для администратора ссылку на редактирование рядом с каждой статьёй в каталоге статей и редактировать их прямо из списка:

```html
<a href="/manager/?a=resource/update&id=111" onclick="event.preventDefault();frontendManager.open(this.href)">редактировать</a>
```

## Разработка

- Dev-окружение: `scripts/dev-up.sh` поднимает MODX 2.8.8 на PHP 7.4 на http://localhost:8080 (admin / AdminAdmin1). Дерево MODX и база живут в Docker-томах, а не в checkout.
  - Переменные: `MODX_VERSION` (по умолчанию `2.8.8-pl`), `PHP_VERSION` (`7.4`), `HTTP_PORT` (`8080`), `MARIADB_VERSION`, `COMPOSE_PROJECT_NAME`.
  - MODX 3: `MODX_VERSION=3.2.4-pl PHP_VERSION=8.2 HTTP_PORT=8081 scripts/dev-up.sh`.
  - Смена версии или чистая установка: `docker compose down -v`, затем `scripts/dev-up.sh`.
  - Остановка: `docker compose down` (`-v` удаляет и базу).
- PHP-тесты: `composer install && vendor/bin/phpunit`
- JS unit-тесты: `npm install && npm run test:js`
- JS-линтинг и проверка синтаксиса: `npm run lint:js && npm run check:syntax`
- E2E (Playwright): запущенный MODX-стенд с admin / AdminAdmin1, затем `FM_E2E_BASE_URL=http://127.0.0.1:8080 npm run test:e2e`

## Требования

- **MODX Revolution**: >= 2.7 (2.x и 3.x)
- **PHP**: >= 7.4
- **pdoTools**: обязательная зависимость (ставится автоматически)

### Браузеры

Панель рассчитана на современные браузеры: нужны ES2019+, `fetch`, `:scope` в JS-селекторах; в CSS используются кастомные свойства и flexbox `gap`. `ResizeObserver` используется, если он есть, с fallback на `resize`. Internet Explorer не поддерживается.

## Лицензия

GPL-2.0. Полный текст: [license.txt](core/components/frontendmanager/docs/license.txt).
