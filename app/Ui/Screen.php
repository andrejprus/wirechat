<?php

namespace Wirechat\Wirechat\Ui;

/** The package's screens. A case is added together with the component that draws it. */
enum Screen: string implements SwitchableScreen
{
    public function stage(): ScreenStage
    {
        return ScreenStage::Off;
    }

    public function revision(): int
    {
        return 1;
    }
}
