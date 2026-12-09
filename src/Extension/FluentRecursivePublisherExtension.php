<?php

namespace TractorCow\Fluent\Extension;

use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\RecursivePublisher;
use SilverStripe\Versioned\Versioned;

/**
 * Marks localised records as modified during a recursive publish when their version numbers show no change.
 * Uses the same logic as {@see FluentChangesExtension}.
 *
 * @extends Extension<RecursivePublisher>
 */
class FluentRecursivePublisherExtension extends Extension
{
    /**
     * @see RecursivePublisher
     */
    protected function updateChangeType(
        string &$type,
        $draftVersion,
        $liveVersion,
        string $class,
        int $id,
        bool $isRoot
    ): void {
        // Only load the record when the type can change
        if ($type !== RecursivePublisher::CHANGE_NONE || !$this->canBeLocalised($class)) {
            return;
        }
        $record = Versioned::get_by_stage($class, Versioned::DRAFT)->byID($id);
        FluentChangesExtension::updateChangeTypeForRecord($type, $record);
    }

    /**
     * Check if the class or any of its subclasses has a fluent extension
     */
    private function canBeLocalised(string $class): bool
    {
        foreach (ClassInfo::subclassesFor($class) as $subclass) {
            if (DataObject::singleton($subclass)->hasExtension(FluentExtension::class)) {
                return true;
            }
        }
        return false;
    }
}
