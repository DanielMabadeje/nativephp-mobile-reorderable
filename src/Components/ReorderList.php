<?php

namespace DanielMabadeje\NativephpMobileReorderable\Components;

use Native\Mobile\Edge\Components\Native\NativeBladeComponent;

class ReorderList extends NativeBladeComponent
{
    protected function elementType(): string
    {
        return 'reorder_list';
    }
}
