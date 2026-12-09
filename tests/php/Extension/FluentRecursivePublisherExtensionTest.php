<?php

namespace TractorCow\Fluent\Tests\Extension;

use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\RecursivePublisher;
use TractorCow\Fluent\Extension\FluentSiteTreeExtension;

/**
 * Tests {@see \TractorCow\Fluent\Extension\FluentRecursivePublisherExtension} through publishRecursive()
 */
class FluentRecursivePublisherExtensionTest extends SapphireTest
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
        if (!class_exists(RecursivePublisher::class)) {
            $this->markTestSkipped('RecursivePublisher needs a newer version of silverstripe/versioned');
        }
        $this->setUpLocalisedPublish(false);
    }
}
