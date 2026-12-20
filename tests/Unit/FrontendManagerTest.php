<?php
namespace ModxPro\FrontendManager\Tests\Unit;

use frontendManager;
use PHPUnit\Framework\TestCase;

class FrontendManagerTest extends TestCase
{
    /** @var string */
    private $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'fm');
        file_put_contents($this->file, 'test');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    public function testVersionAssetUrlAddsTheModificationTime()
    {
        $this->assertSame(
            '/assets/fm.css?v=' . filemtime($this->file),
            frontendManager::versionAssetUrl('/assets/fm.css', $this->file)
        );
    }

    public function testVersionAssetUrlKeepsAnExistingQuery()
    {
        $this->assertSame(
            '/assets/fm.css?foo=1&v=' . filemtime($this->file),
            frontendManager::versionAssetUrl('/assets/fm.css?foo=1', $this->file)
        );
    }

    public function testVersionAssetUrlLeavesAMissingFileAlone()
    {
        $this->assertSame(
            '/assets/fm.css',
            frontendManager::versionAssetUrl('/assets/fm.css', '/missing/fm.css')
        );
    }

    public function testDefaultChunkIsPackaged()
    {
        $root = dirname(__DIR__, 2);
        $chunks = include $root . '/_build/elements/chunks.php';
        $settings = include $root . '/_build/elements/settings.php';

        $this->assertArrayHasKey(frontendManager::DEFAULT_CHUNK, $chunks);
        $this->assertSame(frontendManager::DEFAULT_CHUNK, $settings['frontendmanager_frontend_tpl']['value']);
        $this->assertFileExists(
            $root . '/core/components/frontendmanager/elements/chunks/chunk.' . $chunks[frontendManager::DEFAULT_CHUNK]['file'] . '.tpl'
        );
    }

    public function testParseList()
    {
        $this->assertSame(['Administrator', 'Manager'], frontendManager::parseList(' Administrator, Manager '));
        $this->assertSame([], frontendManager::parseList(''));
        $this->assertSame([], frontendManager::parseList('   '));
        $this->assertSame(['a', 'b'], frontendManager::parseList('a,, b'));
        $this->assertSame(['1', '2'], frontendManager::parseList('1,2'));
        $this->assertSame(['0'], frontendManager::parseList('0'));
    }

    public function testNormalizePosition()
    {
        $this->assertSame('bottom', frontendManager::normalizePosition('bottom'));
        $this->assertSame('top', frontendManager::normalizePosition('left'));
        $this->assertSame('top', frontendManager::normalizePosition(''));
        $this->assertSame('top', frontendManager::normalizePosition('Top'));
    }

    public function testNormalizeIndex()
    {
        $this->assertSame(2000, frontendManager::normalizeIndex('2000'));
        $this->assertSame(1040, frontendManager::normalizeIndex(0));
        $this->assertSame(1040, frontendManager::normalizeIndex('bad'));
        $this->assertSame(1040, frontendManager::normalizeIndex(-5));
    }
}
