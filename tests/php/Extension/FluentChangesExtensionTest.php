<?php

namespace TractorCow\Fluent\Tests\Extension;

use Page;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;
use TractorCow\Fluent\Extension\FluentSiteTreeExtension;
use TractorCow\Fluent\Extension\FluentVersionedExtension;
use TractorCow\Fluent\Model\Domain;
use TractorCow\Fluent\Model\Locale;
use TractorCow\Fluent\State\FluentState;

/**
 * Tests {@see \TractorCow\Fluent\Extension\FluentChangesExtension} through a campaign publish
 */
class FluentChangesExtensionTest extends SapphireTest
{
    /**
     * The class is in silverstripe/campaign-admin, which fluent does not require
     */
    private const CHANGE_SET_CLASS = 'SilverStripe\\CampaignAdmin\\ChangeSet';

    protected $usesDatabase = true;

    protected static $required_extensions = [
        SiteTree::class => [
            FluentSiteTreeExtension::class,
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(FluentChangesExtensionTest::CHANGE_SET_CLASS)) {
            $this->markTestSkipped('Campaigns need silverstripe/campaign-admin');
        }
        Locale::create(['Locale' => 'en_NZ', 'Title' => 'NZ', 'URLSegment' => 'nz', 'IsGlobalDefault' => true])->write();
        Locale::create(['Locale' => 'de_DE', 'Title' => 'DE', 'URLSegment' => 'de'])->write();
        Locale::clearCached();
        Domain::clearCached();
        FluentVersionedExtension::reset();
    }

    public function testUpdateChangeTypePublishesUnlocalisedField(): void
    {
        $this->logInWithPermission('ADMIN');
        $this->assertArrayNotHasKey('ShowInMenus', Page::singleton()->getLocalisedFields());
        $id = $this->inLocale('en_NZ', function () {
            $page = Page::create(['Title' => 'NZ']);
            $page->write();
            $page->publishRecursive();
            return $page->ID;
        });
        $this->inLocale('de_DE', function () use ($id) {
            $page = Versioned::get_by_stage(Page::class, Versioned::DRAFT)->byID($id);
            $page->Title = 'DE';
            $page->write();
            $page->publishRecursive();
        });

        // Change a field that is not localised, then publish a campaign from a locale with no localised changes
        $this->inLocale('en_NZ', function () use ($id) {
            $page = Versioned::get_by_stage(Page::class, Versioned::DRAFT)->byID($id);
            $page->ShowInMenus = false;
            $page->write();
        });
        $this->inLocale('de_DE', function () use ($id) {
            $changeSetClass = FluentChangesExtensionTest::CHANGE_SET_CLASS;
            $changeSet = $changeSetClass::create();
            $changeSet->write();
            $changeSet->addObject(Versioned::get_by_stage(Page::class, Versioned::DRAFT)->byID($id));
            $changeSet->publish();
        });

        $this->inLocale('de_DE', function () use ($id) {
            $this->assertEquals(0, Versioned::get_by_stage(Page::class, Versioned::LIVE)->byID($id)->ShowInMenus);
        });
    }

    private function inLocale(string $locale, callable $callback): mixed
    {
        return FluentState::singleton()->withState(function (FluentState $state) use ($locale, $callback) {
            $state->setLocale($locale)->setIsDomainMode(false);
            FluentVersionedExtension::reset();
            return $callback();
        });
    }
}
