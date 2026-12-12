# Reorder event payload

## Transport

NativePHP custom components receive `reorder` as a **string** containing JSON. This plugin uses NativePHP's `sendTextChangeEvent` wire type because NativePHP has no JSON-array event type; JSON inside that text payload carries structured reorder data.

Handler:
```php
public function reorderQuestions(string $payload): void
```
not `array`. Decode:
```php
$event = ReorderEvent::fromPayload($payload);
```

## Complete example

```json
{
  "list": "questions",
  "from": 1,
  "to": 3,
  "itemKey": "q_2",
  "keys": ["q_1", "q_3", "q_4", "q_2"]
}
```

### Ordered list before
```json
["q_1", "q_2", "q_3", "q_4"]
```
### Ordered list after
```json
["q_1", "q_3", "q_4", "q_2"]
```
`keys` after drop is exactly this complete ordered ID array. It is not a diff `[from,to]`, not just moved key, not numeric sort, not a partial update.

## Fields

### `keys` — canonical

- **Type:** array of strings
- **Required:** yes for native events
- **Ordering:** full ordered list after drop
- **Identity:** stable unique item keys
- **Source of truth:** rebuild app list in this key order
- **Not:** numeric indexes, transient drag positions, item content, insertion diff
- **Length:** number of rendered reorder items
- **Validation:** no duplicates; exactly current IDs; reject stale events if app order changed

### `itemKey`

- **Type:** string
- **Meaning:** key of moved `native:reorder-item`
- **Convenience only:** `keys` already reflects final order
- **Useful:** logging, telemetry, validation, merge checks

### `from`

- **Type:** integer
- **Meaning:** original index of `itemKey`
- **Convenience only**
- **Caution:** platform insertion semantics differ; `keys` avoids needing `from`/`to`

### `to`

- **Type:** integer
- **Meaning:** final index of `itemKey` in `keys`
- **Convenience only**
- **Caution:** do not apply `from`/`to` in addition to `keys`

### `list`

- **Type:** string
- **Meaning:** `list="..."`, `name`, `ref`, or generated list id
- **Useful:** shared handler, per-list state, event namespace, stale event checks
- **Not:** cross-list move. Incoming `keys` are only for this list's current items; drag-between-lists is not implemented.

## Event lifecycle

- During native drag, rows reorder locally.
- On **drop after actual reorder**, emit **one** `reorder` event.
- `keys` contains ordered IDs at that moment.
- **On cancel, no event.**
- On drop with unchanged order, no event.
- No event for individual swaps during drag; only final drop.
- No event for disabled list.
- No event for invalid/duplicate key setup; stable keys are caller responsibility.

## Reconstructing

### Correct

```php
$orderedIds = ReorderEvent::orderedKeys($payload);

$byId = [];
foreach ($current as $item) {
    $byId[$item['_id']] = $item;
}

$ordered = array_map(fn (string $id) => $byId[$id], $orderedIds);
```
Only after verifying `$orderedIds` contains every current key exactly once.

### Incorrect

```php
// Do not apply both keys and from/to.
$orderedIds = ReorderEvent::orderedKeys($payload);
[$orderedIds[$event->from], $orderedIds[$event->to]] = ...
```
`keys` is already final. Do not `array_values` content into order without keyed matching. Do not trust `loop->index` embedded in native key. Do not treat `itemKey` alone as enough.

## Strict validator

```php
/**
 * @param list<string> $currentIds
 * @param list<string> $orderedIds
 */
function assert_complete_permutation(array $currentIds, array $orderedIds): void
{
    if (count($currentIds) !== count($orderedIds)) {
        throw new InvalidArgumentException('Reorder event length mismatch.');
    }

    $sortedCurrent = $currentIds;
    $sortedOrdered = $orderedIds;
    sort($sortedCurrent);
    sort($sortedOrdered);

    if ($sortedCurrent !== $sortedOrdered) {
        throw new InvalidArgumentException('Reorder event keys do not match current IDs.');
    }

    if (count(array_unique($orderedIds)) !== count($orderedIds)) {
        throw new InvalidArgumentException('Reorder event has duplicate keys.');
    }
}
```
Check current IDs themselves have no duplicates before calling. `sort` + `array_unique` checks overlap; strict `===` after sorting rejects mismatch if current is valid.

## Decoder details

```php
ReorderEvent::orderedKeys(['keys' => ['a','b','c']]);
ReorderEvent::orderedKeys(['a','b','c']); // app convenience
ReorderEvent::orderedKeys('["a","b","c"]'); // JSON list app convenience
ReorderEvent::orderedKeys($nativeJson);     // native object payload
```

- Valid scalar key values from app-side arrays are cast to string.
- Blank keys are omitted by `orderedKeys`.
- Native renderers emit strings.
- Malformed native JSON throws `JsonException`.
- `fromPayload` does not silently invent keys.
- It does not re-render app state by itself.
