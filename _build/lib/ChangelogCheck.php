<?php

/**
 * Version and changelog checks for _build/check.php, extracted so they can be tested.
 */
class ChangelogCheck
{
    /**
     * Splits a changelog into version sections, ignoring headings inside code blocks.
     * @param string $changelog
     * @return array
     */
    public static function sections($changelog)
    {
        $sections = [];
        $current = null;
        $inCode = false;
        foreach (preg_split('/\R/', $changelog) as $line) {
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

        return $sections;
    }

    /**
     * The first released version after [Unreleased].
     * @param array $sections
     * @return string|null
     */
    public static function latestRelease(array $sections)
    {
        foreach (array_keys($sections) as $name) {
            if ($name !== 'Unreleased') {
                return $name;
            }
        }

        return null;
    }

    /**
     * @param string $changelog
     * @param string $version
     * @return array {latest: string, pending: bool}
     * @throws RuntimeException
     */
    public static function check($changelog, $version)
    {
        $sections = self::sections($changelog);
        if (!isset($sections['Unreleased'])) {
            throw new RuntimeException('The changelog has no [Unreleased] section.');
        }

        $latest = self::latestRelease($sections);
        if ($latest !== $version) {
            throw new RuntimeException("Changelog version [{$latest}] does not match the package version {$version}");
        }

        return [
            'latest' => $latest,
            'pending' => trim(implode("\n", $sections['Unreleased'])) !== '',
        ];
    }
}
