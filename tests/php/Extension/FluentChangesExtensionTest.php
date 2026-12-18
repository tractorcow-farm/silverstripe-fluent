<?php

namespace TractorCow\Fluent\Tests\Extension;

use Page;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\ChangeSetItem;
use SilverStripe\Versioned\Versioned;
use TractorCow\Fluent\Extension\FluentSiteTreeExtension;
use TractorCow\Fluent\Extension\FluentVersionedExtension;
use TractorCow\Fluent\Model\Locale;
use TractorCow\Fluent\State\FluentState;

class FluentChangesExtensionTest extends SapphireTest
{
    protected static $fixture_file = 'FluentChangesExtensionTest.yml';

    protected static $required_extensions = [
        SiteTree::class => [
            FluentSiteTreeExtension::class,
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Locale::clearCached();
        FluentVersionedExtension::reset();
        FluentState::singleton()->setLocale('en_NZ')->setIsDomainMode(false);
        Versioned::set_stage(Versioned::DRAFT);
    }

    public function testARecordPublishedAndUnchangedInTheLocaleHasNoChange(): void
    {
        $page = $this->publishedPage();

        $this->assertSame(ChangeSetItem::CHANGE_NONE, $this->changeTypeOf($page));
    }

    public function testARecordWithANewerDraftInTheLocaleIsModified(): void
    {
        $page = $this->publishedPage();
        $page->Title = 'Changed in New Zealand';
        $page->write();

        $this->assertSame(ChangeSetItem::CHANGE_MODIFIED, $this->changeTypeOf($page));
    }

    public function testADraftInTheLocaleIsModifiedAfterAnotherLocaleIsPublished(): void
    {
        $page = $this->publishedPage();
        $this->inLocale('en_US', function () use ($page): void {
            $page->write();
            $page->publishRecursive();
        });

        // Changed on draft in New Zealand, then published in the US: the record's versions match on both
        // stages, but its New Zealand content still has an unpublished draft
        $page->Title = 'Draft in New Zealand';
        $page->write();
        $this->inLocale('en_US', function () use ($page): void {
            $page->write();
            $page->publishRecursive();
        });
        FluentVersionedExtension::reset();

        $this->assertSame(ChangeSetItem::CHANGE_MODIFIED, $this->changeTypeOf($page));
    }

    public function testARecordNotLocalisedInTheLocaleIsStillMarkedModified(): void
    {
        $page = $this->publishedPage();

        $type = $this->inLocale('en_US', fn (): string => $this->changeTypeOf($page));

        $this->assertSame(ChangeSetItem::CHANGE_MODIFIED, $type);
    }

    private function publishedPage(): Page
    {
        $page = Page::create(['Title' => 'Published', 'URLSegment' => 'published']);
        $page->write();
        $page->publishRecursive();
        FluentVersionedExtension::reset();

        return $page;
    }

    private function changeTypeOf(DataObject $record): string
    {
        return ChangeSetItem::create([
            'ObjectID' => $record->ID,
            'ObjectClass' => $record->baseClass(),
        ])->getChangeType();
    }

    private function inLocale(string $locale, callable $callback): mixed
    {
        return FluentState::singleton()->withState(function (FluentState $state) use ($locale, $callback): mixed {
            $state->setLocale($locale);
            return $callback();
        });
    }
}
