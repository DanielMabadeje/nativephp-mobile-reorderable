<?php

namespace DanielMabadeje\NativephpMobileReorderable\Tests;

use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;
use JsonException;
use PHPUnit\Framework\TestCase;

final class ReorderEventTest extends TestCase
{
    public function test_it_decodes_native_reorder_payload_and_keys_are_canonical(): void
    {
        $payload = json_encode([
            'list' => 'questions',
            'from' => 1,
            'to' => 3,
            'itemKey' => 'q_2',
            'keys' => ['q_1', 'q_3', 'q_4', 'q_2'],
        ], JSON_THROW_ON_ERROR);

        $event = ReorderEvent::fromPayload($payload);

        self::assertSame(['q_1', 'q_3', 'q_4', 'q_2'], $event->keys);
        self::assertSame(['q_1', 'q_3', 'q_4', 'q_2'], ReorderEvent::orderedKeys($payload));
        self::assertSame('q_2', $event->itemKey);
        self::assertSame(1, $event->from);
        self::assertSame(3, $event->to);
        self::assertSame('questions', $event->list);
    }

    public function test_it_accepts_decoded_arrays_and_key_lists(): void
    {
        self::assertSame(['a', 'b', 'c'], ReorderEvent::orderedKeys(['keys' => ['a', 'b', 'c']]));
        self::assertSame(['a', 'b', 'c'], ReorderEvent::orderedKeys(['a', 'b', 'c']));
        self::assertSame(['a', 'b', 'c'], ReorderEvent::orderedKeys('["a","b","c"]'));
    }

    public function test_it_accepts_item_key_aliases(): void
    {
        $event = ReorderEvent::fromPayload([
            'item_key' => 'q_1',
            'keys' => ['q_1'],
        ]);

        self::assertSame('q_1', $event->itemKey);
    }

    public function test_it_omits_blank_and_non_scalar_keys(): void
    {
        self::assertSame(
            ['a', '1', 'b'],
            ReorderEvent::orderedKeys(['keys' => ['a', '', 1, ['nested'], 'b', null, false]]),
        );
    }

    public function test_malformed_json_throws(): void
    {
        $this->expectException(JsonException::class);
        ReorderEvent::fromPayload('{not-json');
    }

    public function test_invalid_root_payload_throws(): void
    {
        $this->expectException(JsonException::class);
        ReorderEvent::fromPayload('"just-a-string"');
    }
}
