<?php

namespace TractorCow\Fluent\Tests\Extension;

use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use TractorCow\Fluent\Extension\FluentSiteTreeExtension;

/**
 * Tests {@see \TractorCow\Fluent\Extension\FluentChangesExtension} through publishRecursive()
 */
class FluentChangesExtensionTest extends SapphireTest
{
    use LocalisedPublishScenariosTrait;

    protected $usesDatabase = true;

    protected static $required_extensions = [
        SiteTree::class => [
            FluentSiteTreeExtension::class,
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLocalisedPublish(true);
    }
}
