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
}
