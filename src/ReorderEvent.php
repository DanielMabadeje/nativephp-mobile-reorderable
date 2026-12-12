<?php

namespace DanielMabadeje\NativephpMobileReorderable;

use JsonException;

final class ReorderEvent
{
    /**
     * @param  list<string>  $keys
     */
    public function __construct(
        public readonly array $keys,
        public readonly string $itemKey = '',
        public readonly int $from = 0,
        public readonly int $to = 0,
        public readonly string $list = '',
    ) {}

    /**
     * Decode a native reorder event.
     *
     * @param  string|array<string, mixed>|list<string>  $payload
     *
     * @throws JsonException
     */
    public static function fromPayload(string|array $payload): self
    {
        if (is_string($payload)) {
            /** @var mixed $decoded */
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } else {
            $decoded = $payload;
        }

        if (! is_array($decoded)) {
            throw new JsonException('Reorder payload must decode to an object or key list.');
        }

        if (array_is_list($decoded)) {
            return new self(keys: self::normalizeKeys($decoded));
        }

        $keys = $decoded['keys'] ?? $decoded['orderedIds'] ?? $decoded['orderedKeys'] ?? [];
        $itemKey = $decoded['itemKey'] ?? $decoded['item_key'] ?? $decoded['key'] ?? '';

        return new self(
            keys: self::normalizeKeys(is_array($keys) ? $keys : []),
            itemKey: is_scalar($itemKey) ? (string) $itemKey : '',
            from: (int) ($decoded['from'] ?? 0),
            to: (int) ($decoded['to'] ?? 0),
            list: is_scalar($decoded['list'] ?? '') ? (string) ($decoded['list'] ?? '') : '',
        );
    }

    /**
     * Ordered stable IDs after the drop. `keys`, not `from`/`to`, is canonical.
     *
     * @param  string|array<string, mixed>|list<string>  $payload
     * @return list<string>
     *
     * @throws JsonException
     */
    public static function orderedKeys(string|array $payload): array
    {
        return self::fromPayload($payload)->keys;
    }

    /**
     * @param  array<int|string, mixed>  $keys
     * @return list<string>
     */
    private static function normalizeKeys(array $keys): array
    {
        $normalized = [];

        foreach ($keys as $key) {
            if (! is_scalar($key)) {
                continue;
            }

            $key = (string) $key;
            if ($key !== '') {
                $normalized[] = $key;
            }
        }

        return $normalized;
    }
}
