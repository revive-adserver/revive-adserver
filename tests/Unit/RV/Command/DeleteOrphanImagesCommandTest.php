<?php

namespace RV\Tests\Unit\RV\Command;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/RV/Command/DeleteOrphanImagesCommand.php';
#[Group('cor')]
class DeleteOrphanImagesCommandTest extends TestCase
{
    public function testReferencedPrimaryAndAlternateImagesAreRetained(): void
    {
        $references = [];
        TestableDeleteOrphanImagesCommand::appendBannerImageReferencesForTest($references, [
            'filename' => 'primary.png',
            'alt_filename' => 'alternate.png',
        ]);
        TestableDeleteOrphanImagesCommand::appendBannerImageReferencesForTest($references, [
            'filename' => 'another-primary.png',
            'alt_filename' => '',
        ]);

        $orphanCandidates = array_values(array_diff(
            ['primary.png', 'alternate.png', 'another-primary.png', 'orphan.png'],
            $references,
        ));

        $this->assertEquals(['orphan.png'], $orphanCandidates);
    }
}
