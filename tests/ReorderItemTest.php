<?php

namespace DanielMabadeje\NativephpMobileReorderable\Tests;

use DanielMabadeje\NativephpMobileReorderable\Elements\ReorderItem;
use Native\Mobile\Edge\CallbackRegistry;
use PHPUnit\Framework\TestCase;

final class ReorderItemTest extends TestCase
{
    public function test_item_key_is_applied_from_supported_attribute_names(): void
    {
        $item = ReorderItem::make();
        $item->applyAttributes(['item-key' => 'q_1']);
        self::assertSame('q_1', $item->toArray(new CallbackRegistry)['props']['item_key']);
    }

    public function test_item_key_aliases(): void
    {
        $item = ReorderItem::make();
        $item->applyAttributes(['itemKey' => 'q_1']);
        self::assertSame('q_1', $item->toArray(new CallbackRegistry)['props']['item_key']);
    }

    public function test_fluent_item_key(): void
    {
        $item = ReorderItem::make()->itemKey('q_2');
        self::assertSame('q_2', $item->toArray(new CallbackRegistry)['props']['item_key']);
        self::assertSame('reorder_item', $item->toArray(new CallbackRegistry)['type']);
    }

    public function test_scalar_native_php_key_also_sets_reorder_key(): void
    {
        $item = ReorderItem::make()->key('q_3');
        $serialized = $item->toArray(new CallbackRegistry);

        self::assertSame('q_3', $serialized['props']['item_key']);
    }
}
