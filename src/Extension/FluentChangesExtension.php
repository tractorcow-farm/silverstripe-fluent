<?php

namespace TractorCow\Fluent\Extension;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\ChangeSetItem;
use TractorCow\Fluent\State\FluentState;

/**
 * Adds locale-specific extensions to ChangeSet
 *
 * @extends Extension<ChangeSetItem>
 */
class FluentChangesExtension extends Extension
{
    /**
     * @see ChangeSetItem::getChangeType()
     *
     * @param string $type
     * @param int    $draftVersion
     * @param int    $liveVersion
     */
    protected function updateChangeType(&$type, $draftVersion, $liveVersion)
    {
        if ($type !== ChangeSetItem::CHANGE_NONE) {
            return;
        }

        // Mark any fluent object as modified if otherwise treated as null, as its content in the current
        // locale may differ between stages even when its base versions match. A versioned record that is
        // published in the current locale with no newer draft there has nothing to publish.
        $owner = $this->owner;
        $object = $owner->Object();
        foreach ($object->getExtensionInstances() as $extension) {
            if ($extension instanceof FluentExtension) {
                if ($extension instanceof FluentVersionedExtension && $this->isUnchangedInLocale($object)) {
                    return;
                }
                $type = ChangeSetItem::CHANGE_MODIFIED;
                return;
            }
        }
    }

    /**
     * Whether the record is localised and published in the current locale, with nothing newer on draft
     */
    private function isUnchangedInLocale(DataObject $object): bool
    {
        $locale = FluentState::singleton()->getLocale();

        return $locale
            && $object->isDraftedInLocale($locale)
            && $object->isPublishedInLocale($locale)
            && !$object->stagesDifferInLocale($locale);
    }
}
