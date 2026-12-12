<?php

namespace DanielMabadeje\NativephpMobileReorderable\Tests;

use DanielMabadeje\NativephpMobileReorderable\Elements\ReorderList;
use Native\Mobile\Edge\CallbackRegistry;
use PHPUnit\Framework\TestCase;

final class ReorderListTest extends TestCase
{
    public function test_defaults_handle_only_and_enabled(): void
    {
        $list = ReorderList::make();
        $props = $list->toArray(new CallbackRegistry)['props'];

        self::assertTrue((bool) $props['handle_only']);
        self::assertFalse((bool) $props['disabled']);
        self::assertSame('', $props['list']);
        self::assertSame('reorder_list', $list->toArray(new CallbackRegistry)['type']);
    }

    public function test_attributes_fluent_api_and_custom_reorder_event(): void
    {
        $list = ReorderList::make()
            ->handleOnly(false)
            ->disabled(true)
            ->list('questions')
            ->onReorder('reorderQuestions');

        $serialized = $list->toArray(new CallbackRegistry);
        $props = $serialized['props'];

        self::assertFalse((bool) $props['handle_only']);
        self::assertTrue((bool) $props['disabled']);
        self::assertSame('questions', $props['list']);
        self::assertArrayHasKey('on_reorder', $props);
    }

    public function test_apply_attributes_accepts_blade_names_and_false_like_strings(): void
    {
        $list = ReorderList::make();
        $list->applyAttributes([
            'handle-only' => 'false',
            'disabled' => 'false',
            'name' => 'questions',
            '_reorder' => 'reorderQuestions',
        ]);

        $props = $list->toArray(new CallbackRegistry)['props'];

        self::assertFalse((bool) $props['handle_only']);
        self::assertFalse((bool) $props['disabled']);
        self::assertSame('questions', $props['list']);
        self::assertArrayHasKey('on_reorder', $props);
    }

    public function test_true_like_values_and_disabled_true(): void
    {
        $list = ReorderList::make();
        $list->applyAttributes(['handle-only' => 'true', 'disabled' => 'true']);
        $props = $list->toArray(new CallbackRegistry)['props'];

        self::assertTrue((bool) $props['handle_only']);
        self::assertTrue((bool) $props['disabled']);
    }

    public function test_declares_reorder_element_event(): void
    {
        self::assertContains('reorder', ReorderList::elementEvents());
    }
}
