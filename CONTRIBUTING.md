# Contributing

## Issues

- Bug reports: include the MODX version, PHP version, browser (for panel problems), steps to reproduce, expected and actual behaviour.
- Feature ideas: describe the use case and what the panel should do.

## Pull requests

- One topic per pull request; reference the issue (`Closes #NN`).
- Add a line to `core/components/frontendmanager/docs/changelog.txt` under `[Unreleased]` in the matching section (`Added`, `Changed`, `Fixed`, `Removed`).
- Keep both MODX 2.x and MODX 3.x working. If a change touches manager pages, check it on both.
- Follow the style of the file you edit.

## Checks

Run before pushing:

```bash
php _build/check.php
composer install && vendor/bin/phpunit
npm install && npm run lint:js && npm run check:syntax && npm run test:js
```

For the browser check, start the dev environment (`scripts/dev-up.sh`) and run `FM_E2E_BASE_URL=http://127.0.0.1:8080 npm run test:e2e`.
