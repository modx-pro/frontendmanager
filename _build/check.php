<?php
/**
 * Checks that the package version, the changelog and the release tag agree.
 * Run in CI and before a release: php _build/check.php
 */
require __DIR__ . '/lib/ChangelogCheck.php';

$config = require __DIR__ . '/config.inc.php';
$version = $config['version'] . (!empty($config['release']) ? '-' . $config['release'] : '');

$file = __DIR__ . '/../core/components/frontendmanager/docs/changelog.txt';
if (!is_file($file)) {
    fwrite(STDERR, "Changelog not found: {$file}\n");
    exit(1);
}

try {
    $result = ChangelogCheck::check(file_get_contents($file), $version);
}
catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

if ($result['pending']) {
    echo "Note: [Unreleased] has pending changes, bump the version before releasing.\n";
}

// On a tag build the tag must name the release the changelog documents.
$ref = getenv('GITHUB_REF') ?: '';
if (strpos($ref, 'refs/tags/') === 0) {
    $tag = ltrim(substr($ref, strlen('refs/tags/')), 'v');
    if ($tag !== $result['latest']) {
        fwrite(STDERR, "Tag {$tag} does not match the changelog version [{$result['latest']}]\n");
        exit(1);
    }
}

echo "Version and changelog agree: {$version}\n";
