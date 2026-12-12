# API reference

## Blade components

### `native:reorder-list`

```blade
<native:reorder-list
    list="questions"
    handle-only="true"
    disabled="false"
    @reorder="reorderQuestions"
>
    ...
</native:reorder-list>
```

Internal NativePHP element type: `reorder_list`. Blade tag names are hyphenated; renderer keys are underscored.

#### Attributes

| Attribute | Type | Default | Notes |
|---|---|---:|---|
| `@reorder` | NativePHP expression | `null` | Registered custom element event. Handler receives one JSON string payload. `@reorder="reorderQuestions"`. |
| `on-reorder` | NativePHP expression | `null` | Non-Blade-event alias accepted by `applyAttributes`; prefer `@reorder` in Blade. |
| `handle-only` | bool | `true` | `handleOnly` accepted. `false`, `0`, `off`, `no`, `null`, empty false-like strings are false; `1`, `true`, bare attr, other strings true. iOS v1 remains native-handle only. |
| `disabled` | bool | `false` | Disable reorder. `disabled="false"`, `disabled="0"`, `disabled="off"`, `disabled="no"` are false. |
| `list` | string | generated numeric id | Event `list`. `name`/`ref` accepted only when `list` absent. `ref` does not create a drag-between-lists feature. |
| `class` | string | `''` | NativePHP class handling. Plugin adds `fillMaxWidth`; it does not implement web CSS. |

**Events:** `reorder` (not `reordered`, `reorder-list`, or `keys`). Registered by `ReorderList::elementEvents()`. See nativephp.json `components[].element_events`.

**Vertical only.** No horizontal, grid, drag-between-lists, or nested reorder protocol in v1.

### `native:reorder-item`

```blade
<native:reorder-item item-key="q_1" key="q_1">
    <native:reorder-handle />
    <native:text>Content</native:text>
</native:reorder-item>
```

Internal type: `reorder_item`.

| Attribute | Type | Required | Notes |
|---|---|---:|---|
| `item-key` | string | yes | Stable unique key. |
| `itemKey` | string | alias | Accepted. `item_key`, `key`, `id` aliases accepted. |
| `key` | string/int | recommended | NativePHP reconciliation key. `ReorderItem::key()` also mirrors scalar key into `item_key` when called. |
| arbitrary children | NativePHP elements | no | Rendered inside keyed row. |

`item-key="{{ $item['_id'] }}"`, **not** `item-key="{{ $loop->index }}"`. If `item-key` is absent, native renderers fall back to native node id, but that fallback is not a stable app reorder key. Duplicate keys are unsupported.

### `native:reorder-handle`

```blade
<native:reorder-handle label="Drag to reorder" />
```
or with custom Android content:
```blade
<native:reorder-handle label="Drag to reorder">
    <native:text>☰</native:text>
</native:reorder-handle>
```

Internal type: `reorder_handle`.

| Attribute | Type | Default | Notes |
|---|---|---|---|
| `label` | string | `Reorder` | Accessibility label where renderer exposes it (Android uses it; iOS uses SwiftUI native handle). |
| nested content | NativePHP | built-in `☰` on Android | Custom content rendered on Android; iOS uses native affordance and renders `EmptyView`. |

On Android with `handle-only="true"`, this is the long-press/drag trigger. On iOS, SwiftUI `List` supplies reorder affordance; this component is a shared no-op marker. On Android with `handle-only="false"`, full-row drag is enabled and handle rendering remains optional.

## PHP `ReorderEvent`

Namespace: `DanielMabadeje\NativephpMobileReorderable\ReorderEvent`.

```php
use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;

$event = ReorderEvent::fromPayload($payload);
$orderedIds = ReorderEvent::orderedKeys($payload);
```

### `fromPayload(string|array $payload): ReorderEvent`

Accepts:
- native JSON object payload
- already decoded array payload
- JSON list payload containing keys, for app convenience
- PHP list<string> keys

**Throws `JsonException`** for malformed JSON, non-object/list decoded JSON, or invalid root payload. It does not prove `keys` is a complete permutation; apps should validate against current rows. Blank keys are discarded in `orderedKeys`, and non-scalar key entries are skipped. For strictness, validate original payload before calling helper if discarded invalid keys should reject event.

Event object public readonly fields:
```php
/** @var list<string> */ $event->keys;   // canonical
$event->itemKey;                        // string, moved key
$event->from;                           // int, previous index
$event->to;                             // int, final index
$event->list;                           // string, list namespace
```

Accepted key aliases `orderedIds`, `orderedKeys`, and `keys`; `item_key` alias for `itemKey`. Native emits `keys`, `itemKey`, `list`, `from`, `to`. `orderedIds`/`orderedKeys` aliases are convenience for app-side payloads, not extra native fields.

### `orderedKeys(string|array $payload): array`

Returns `list<string>`, ordered stable IDs. `keys` is canonical; `from`, `to`, `itemKey`, `list`, `orderedFrom`, etc. are not needed to reconstruct order. `from`/`to` alone are insufficient.

### Handler signature

```php
public function reorderQuestions(string $payload): void
```
not `array $payload`, `array $orderedIds`, `int $from, int $to`, or `string $itemKey`. Decode inside handler. If an existing app has `reorderQuestions(array $orderedIds): void`, add an adapter:

```php
public function reorderQuestionsFromNative(string $payload): void
{
    $this->reorderQuestions(ReorderEvent::orderedKeys($payload));
}
```
```blade
<native:reorder-list @reorder="reorderQuestionsFromNative">...</native:reorder-list>
```

## Component PHP API

```php
use DanielMabadeje\NativephpMobileReorderable\Elements\ReorderList;
use DanielMabadeje\NativephpMobileReorderable\Elements\ReorderItem;
use DanielMabadeje\NativephpMobileReorderable\Elements\ReorderHandle;

$list = ReorderList::make(...$items)
    ->list('questions')
    ->handleOnly(true)
    ->disabled(false)
    ->onReorder('reorderQuestions');

$item = ReorderItem::make(...$children)
    ->itemKey('q_1')
    ->key('q_1'); // NativePHP reconciliation + item key for scalar

$handle = ReorderHandle::make()
    ->label('Drag to reorder');
```

Blade components shipped:
```php
DanielMabadeje\NativephpMobileReorderable\Components\ReorderList
DanielMabadeje\NativephpMobileReorderable\Components\ReorderItem
DanielMabadeje\NativephpMobileReorderable\Components\ReorderHandle
```

Registered renderers:
```text
Android ReorderListRenderer
Android ReorderItemRenderer
Android ReorderHandleRenderer
namespace com.nativephp.plugins.reorderable.ui

iOS NativeUIReorderListRenderer
iOS NativeUIReorderItemRenderer
iOS NativeUIReorderHandleRenderer
```

## Service provider + manifest

```php
DanielMabadeje\NativephpMobileReorderable\ReorderableServiceProvider
```
```json
{
  "name": "danielmabadeje/nativephp-mobile-reorderable",
  "type": "nativephp-plugin",
  "extra": {
    "laravel": { "providers": ["DanielMabadeje\\NativephpMobileReorderable\\ReorderableServiceProvider"] },
    "nativephp": { "manifest": "nativephp.json", "plugin": true }
  }
}
```
Consumers normally use `native:plugin:register`, not hand-edit provider registration.

`nativephp.json` component source uses `reorder_list`, `reorder_item`, `reorder_handle`; Blade uses `native:reorder-list`, `native:reorder-item`, `native:reorder-handle`.
