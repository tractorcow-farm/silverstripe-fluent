<?php

namespace TractorCow\Fluent\Extension;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\ChangeSetItem;

/**
 * Adds locale-specific extensions to ChangeSet
 *
 * @extends Extension<ChangeSetItem>
 */
class FluentChangesExtension extends Extension
{
    /**
     * Mark a localised record as modified when its version numbers show no change,
     * because those numbers do not show all changes to localised records.
     *
     * @internal Shared with {@see FluentRecursivePublisherExtension}
     */
    public static function updateChangeTypeForRecord(string &$type, ?DataObject $record): void
    {
        if ($type !== ChangeSetItem::CHANGE_NONE || !$record) {
            return;
        }

        foreach ($record->getExtensionInstances() as $extension) {
            if ($extension instanceof FluentExtension) {
                $type = ChangeSetItem::CHANGE_MODIFIED;
                return;
            }
        }
    }

    /**
     * @see ChangeSetItem::getChangeType()
     *
     * @param string $type
     * @param int    $draftVersion
     * @param int    $liveVersion
     */
    protected function updateChangeType(&$type, $draftVersion, $liveVersion)
    {
        FluentChangesExtension::updateChangeTypeForRecord($type, $this->owner->Object());
    }
}
