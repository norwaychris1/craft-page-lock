<?php

namespace urgesta\pagelock\fields;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use craft\elements\Entry;
use craft\helpers\ElementHelper;
use urgesta\pagelock\Plugin;
use urgesta\pagelock\services\EntryPassword;

/**
 * A field that sets the password for one entry. The password is hashed into a rule
 * and is never kept in the entry's content, so nothing is saved in the field itself.
 */
class PagePassword extends Field
{
    public static function displayName(): string
    {
        return Craft::t('urgesta-page-lock', 'Page password');
    }

    public static function icon(): string
    {
        return 'lock';
    }

    public static function dbType(): ?string
    {
        return null;
    }

    public static function phpType(): string
    {
        return 'mixed';
    }

    public static function isRequirable(): bool
    {
        return false;
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        return is_array($value) ? $value : null;
    }

    public function serializeValue(mixed $value, ?ElementInterface $element): mixed
    {
        // Nothing is stored in the entry. The password lives in the rules table, as a hash.
        return null;
    }

    public function isValueEmpty(mixed $value, ElementInterface $element): bool
    {
        return true;
    }

    public function getElementValidationRules(): array
    {
        // The field always counts as empty (nothing is stored), so the rule must not skip empty values.
        return [['validatePassword', 'skipOnEmpty' => false]];
    }

    public function validatePassword(ElementInterface $element): void
    {
        $message = EntryPassword::validate($element->getFieldValue($this->handle));
        if ($message !== null) {
            $element->addError("field:{$this->handle}", $message);
        }
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $isSet = $element !== null && $element->id && Plugin::getInstance()->rules->hasTarget('entry', (string)$element->getCanonicalId());

        return Craft::$app->getView()->renderTemplate('urgesta-page-lock/cp/_field.twig', [
            'name' => $this->handle,
            'id' => $this->getInputId(),
            'isSet' => $isSet,
        ]);
    }

    public function afterElementSave(ElementInterface $element, bool $isNew): void
    {
        parent::afterElementSave($element, $isNew);

        // Drafts and revisions never change who can open the live page.
        if (!$element instanceof Entry || ElementHelper::isDraftOrRevision($element)) {
            return;
        }
        $value = $element->getFieldValue($this->handle);
        if ($value === null) {
            return;
        }

        EntryPassword::apply(Plugin::getInstance()->rules, (int)$element->id, $value);
    }
}
