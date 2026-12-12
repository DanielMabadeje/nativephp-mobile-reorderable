<?php

namespace DanielMabadeje\NativephpMobileReorderable\Components;

use Native\Mobile\Edge\Components\Native\NativeBladeComponent;

class ReorderItem extends NativeBladeComponent
{
    protected function elementType(): string
    {
        return 'reorder_item';
    }
}
