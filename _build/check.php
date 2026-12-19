<?php
/**
 * Checks that the package version and the changelog agree.
 * Run in CI and before a release: php _build/check.php
 */
$config = require __DIR__ . '/config.inc.php';
$version = $config['version'] . '-' . $config['release'];

$changelog = file_get_contents(__DIR__ . '/../core/components/frontendmanager/docs/changelog.txt');
preg_match_all('/^## \[([^\]]+)\](?: - (\d{4}-\d{2}-\d{2}))?/m', $changelog, $matches, PREG_SET_ORDER);

$latest = null;
$unreleased = '';
foreach ($matches as $entry) {
    if ($entry[1] === 'Unreleased') {
        // Everything between this heading and the next one.
        $start = strpos($changelog, $entry[0]) + strlen($entry[0]);
        $next = isset($matches[array_search($entry, $matches, true) + 1])
            ? strpos($changelog, $matches[array_search($entry, $matches, true) + 1][0], $start)
            : false;
        $unreleased = trim(substr($changelog, $start, $next === false ? null : $next - $start));
        continue;
    }
    $latest = $entry[1];
    break;
}

if ($latest !== $version) {
    fwrite(STDERR, "Changelog version [{$latest}] does not match the package version {$version} in _build/config.inc.php\n");
    exit(1);
}

if ($unreleased !== '') {
    echo "Note: [Unreleased] has pending changes, bump the version before releasing.\n";
}

echo "Version and changelog agree: {$version}\n";
