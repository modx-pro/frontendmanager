<?php
/**
 * Checks that the package version, the changelog and the release tag agree.
 * Run in CI and before a release: php _build/check.php
 */
$config = require __DIR__ . '/config.inc.php';
$version = $config['version'] . (!empty($config['release']) ? '-' . $config['release'] : '');

$file = __DIR__ . '/../core/components/frontendmanager/docs/changelog.txt';
if (!is_file($file)) {
    fwrite(STDERR, "Changelog not found: {$file}\n");
    exit(1);
}

// Split the changelog into version sections, ignoring headings inside code blocks.
$sections = [];
$current = null;
$inCode = false;
foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^```/', $line)) {
        $inCode = !$inCode;
    }
    if (!$inCode && preg_match('/^## \[([^\]]+)\]/', $line, $matches)) {
        $current = $matches[1];
        $sections[$current] = [];
        continue;
    }
    if ($current !== null) {
        $sections[$current][] = $line;
    }
}

if (!isset($sections['Unreleased'])) {
    fwrite(STDERR, "The changelog has no [Unreleased] section.\n");
    exit(1);
}

$latest = null;
foreach (array_keys($sections) as $name) {
    if ($name !== 'Unreleased') {
        $latest = $name;
        break;
    }
}

if ($latest !== $version) {
    fwrite(STDERR, "Changelog version [{$latest}] does not match the package version {$version} in _build/config.inc.php\n");
    exit(1);
}

if (trim(implode("\n", $sections['Unreleased'])) !== '') {
    echo "Note: [Unreleased] has pending changes, bump the version before releasing.\n";
}

// On a tag build the tag must name the release the changelog documents.
$ref = getenv('GITHUB_REF') ?: '';
if (strpos($ref, 'refs/tags/') === 0) {
    $tag = ltrim(substr($ref, strlen('refs/tags/')), 'v');
    if ($tag !== $latest) {
        fwrite(STDERR, "Tag {$tag} does not match the changelog version [{$latest}]\n");
        exit(1);
    }
}

echo "Version and changelog agree: {$version}\n";
