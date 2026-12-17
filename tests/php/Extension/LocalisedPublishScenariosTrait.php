<?php

namespace TractorCow\Fluent\Tests\Extension;

use Page;
use SilverStripe\Core\Config\Config;
use SilverStripe\Versioned\RecursivePublishable;
use SilverStripe\Versioned\Versioned;
use TractorCow\Fluent\Extension\FluentVersionedExtension;
use TractorCow\Fluent\Model\Domain;
use TractorCow\Fluent\Model\Locale;
use TractorCow\Fluent\State\FluentState;

/**
 * Publish scenarios where version numbers do not show a change to a localised page.
 * The test class sets which publish path is used.
 */
trait LocalisedPublishScenariosTrait
{
    private function setUpLocalisedPublish(bool $createInferredChangeSets): void
    {
        Config::modify()->set(RecursivePublishable::class, 'create_inferred_changesets', $createInferredChangeSets);
        Locale::create(['Locale' => 'en_NZ', 'Title' => 'NZ', 'URLSegment' => 'nz', 'IsGlobalDefault' => true])->write();
        Locale::create(['Locale' => 'de_DE', 'Title' => 'DE', 'URLSegment' => 'de'])->write();
        Locale::clearCached();
        Domain::clearCached();
        FluentVersionedExtension::reset();
    }

    public function testUpdateChangeTypePublishesUnlocalisedField(): void
    {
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

        // Change a field that is not localised, then publish from a locale with no localised changes
        $this->inLocale('en_NZ', function () use ($id) {
            $page = Versioned::get_by_stage(Page::class, Versioned::DRAFT)->byID($id);
            $page->ShowInMenus = false;
            $page->write();
        });
        $this->inLocale('de_DE', function () use ($id) {
            Versioned::get_by_stage(Page::class, Versioned::DRAFT)->byID($id)->publishRecursive();
        });

        $this->inLocale('de_DE', function () use ($id) {
            $this->assertEquals(0, Versioned::get_by_stage(Page::class, Versioned::LIVE)->byID($id)->ShowInMenus);
        });
    }

    public function testUpdateChangeTypePublishesIntoUnlocalisedLocale(): void
    {
        $id = $this->inLocale('en_NZ', function () {
            $page = Page::create(['Title' => 'NZ only']);
            $page->write();
            $page->publishRecursive();
            return $page->ID;
        });

        $this->inLocale('de_DE', function () use ($id) {
            $page = Versioned::get_by_stage(Page::class, Versioned::DRAFT)->byID($id);
            $this->assertFalse($page->isPublishedInLocale());
            $page->publishRecursive();
            $this->assertTrue($page->isPublishedInLocale());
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
