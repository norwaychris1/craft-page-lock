<?php

namespace urgesta\pagelock\models;

use craft\base\Model;

class Settings extends Model
{
    /** Site template shown to locked-out visitors. Empty uses the built-in form. */
    public string $lockTemplate = '';

    /** Hours an unlock lasts. */
    public int $cookieHours = 12;

    /** Wrong tries allowed per window, per visitor and rule. */
    public int $maxTries = 5;

    /** Minutes a window lasts, and so how long a visitor waits after too many wrong tries. */
    public int $blockMinutes = 10;

    protected function defineRules(): array
    {
        return [
            [['lockTemplate'], 'string', 'max' => 255],
            [['cookieHours'], 'integer', 'min' => 1, 'max' => 720],
            [['maxTries'], 'integer', 'min' => 1, 'max' => 100],
            [['blockMinutes'], 'integer', 'min' => 1, 'max' => 1440],
        ];
    }
}
