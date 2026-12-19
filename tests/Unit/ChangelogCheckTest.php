<?php
namespace ModxPro\FrontendManager\Tests\Unit;

use ChangelogCheck;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ChangelogCheckTest extends TestCase
{
    private function changelog($unreleased = "- pending\n", $released = "## [2.0.0-pl] - 2023-09-13\n- done\n")
    {
        return "## [Unreleased]\n" . $unreleased . "\n" . $released;
    }

    public function testCodeBlocksAreIgnored()
    {
        $sections = ChangelogCheck::sections($this->changelog("```\n## [0.9.0-pl]\n```\n"));

        $this->assertSame(['Unreleased', '2.0.0-pl'], array_keys($sections));
    }

    public function testCheckPassesForTheCurrentVersion()
    {
        $result = ChangelogCheck::check($this->changelog(), '2.0.0-pl');

        $this->assertSame('2.0.0-pl', $result['latest']);
        $this->assertTrue($result['pending']);
    }

    public function testCheckReportsNoPendingChanges()
    {
        $result = ChangelogCheck::check($this->changelog(''), '2.0.0-pl');

        $this->assertFalse($result['pending']);
    }

    public function testCheckFailsOnAVersionMismatch()
    {
        $this->expectException(RuntimeException::class);
        ChangelogCheck::check($this->changelog(), '2.1.0-pl');
    }

    public function testCheckRequiresTheUnreleasedSection()
    {
        $this->expectException(RuntimeException::class);
        ChangelogCheck::check("## [2.0.0-pl] - 2023-09-13\n", '2.0.0-pl');
    }
}
