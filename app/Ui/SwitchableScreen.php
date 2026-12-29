<?php

namespace Wirechat\Wirechat\Ui;

use BackedEnum;

/**
 * A screen that has a Vue twin. The value of the case is the name that data-wc-vue
 * and the screen gate know it by.
 */
interface SwitchableScreen extends BackedEnum
{
    public function stage(): ScreenStage;

    /** The lowest UI_REVISION (resources/js/ui/revision.ts) whose runtime draws it. */
    public function revision(): int;
}
