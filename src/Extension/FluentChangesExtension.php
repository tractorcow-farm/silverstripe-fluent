<?php

namespace TractorCow\Fluent\Extension;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\RecursivePublisher;

/**
 * Adds locale-specific extensions to ChangeSetItem in silverstripe/campaign-admin
 *
 * @extends Extension<\SilverStripe\CampaignAdmin\ChangeSetItem>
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
        if ($type !== RecursivePublisher::CHANGE_NONE || !$record) {
            return;
        }

        foreach ($record->getExtensionInstances() as $extension) {
            if ($extension instanceof FluentExtension) {
                $type = RecursivePublisher::CHANGE_MODIFIED;
                return;
            }
        }
    }

    /**
     * @see \SilverStripe\CampaignAdmin\ChangeSetItem::getChangeType()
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
