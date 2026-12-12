# nativephp-mobile-reorderable

**True native hold-and-drag reorderable lists for NativePHP Mobile EDGE.**

`danielmabadeje/nativephp-mobile-reorderable` adds a keyed vertical reorderable list to NativePHP Mobile on **iOS (SwiftUI)** and **Android (Jetpack Compose)**. Rows can contain ordinary NativePHP content. Reordering emits one event on drop containing the complete ordered list of stable keys; your PHP app remains the source of truth.

- Native long-press + drag, not a web drag-and-drop shim
- Optional handle-only dragging
- Stable string `item-key`s, not changing array indexes
- Single `reorder` event per completed move
- Cancel/restore when a drag is cancelled
- Live reordering, lift/transition handling from the platform list
- Android edge auto-scroll while dragging
- Haptic feedback
- Keyboard/accessibility **arrow-button fallback stays your app's responsibility**; see [docs/accessibility.md](docs/accessibility.md)
- Package component API + payload decoder in PHP

Repository: [DanielMabadeje/nativephp-mobile-reorderable](https://github.com/DanielMabadeje/nativephp-mobile-reorderable)

## Requirements

- PHP `^8.3`
- NativePHP Mobile `^4.5`
- NativePHP iOS (SwiftUI) **or** Android (Compose)
- Stable, unique IDs for every row

This is a **NativePHP EDGE native component**. It is not a JavaScript/Livewire web-view component. Blade shown below renders native UI.

## Install

For a package published to Packagist:

```bash
composer require danielmabadeje/nativephp-mobile-reorderable
```

For this GitHub repository before Packagist registration, add a VCS repository to your app's `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/DanielMabadeje/nativephp-mobile-reorderable.git"
    }
  ]
}
```

```bash
composer require danielmabadeje/nativephp-mobile-reorderable
```

Register the NativePHP plugin in your app:

```bash
php artisan native:plugin:register danielmabadeje/nativephp-mobile-reorderable
```

Rebuild the native app. Use `php artisan native:run ios` or `php artisan native:run android`. For local package development, use a Composer `path` repository and `@dev`, then rebuild; see [docs/installation.md](docs/installation.md).

## Basic NativePHP usage

```blade
{{-- resources/views/native/questions.blade.php --}}
<native:reorder-list
    list="questions"
    handle-only="true"
    @reorder="reorderQuestions"
>
    @foreach ($questions as $question)
        <native:reorder-item
            item-key="{{ $question['_id'] }}"
            key="{{ $question['_id'] }}"
        >
            <native:reorder-handle label="Drag to reorder" />

            <native:column class="flex-1 px-3 py-3">
                <native:text>{{ $question['text'] }}</native:text>
            </native:column>
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

`item-key` **must not be a numeric array index that changes after reordering**. Use your model/UUID/internal `_id`. Keep `key` (NativePHP reconciliation) and `item-key` (reorder event identity) set to the same stable ID when possible. `_id` is used here only as an example; any stable string field works.

### NativePHP component handler

```php
<?php

namespace App\NativeComponents;

use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;
use Native\Mobile\Edge\NativeComponent;

class Questions extends NativeComponent
{
    /** @var array<int, array{_id: string, text: string}> */
    public array $questions = [
        ['_id' => 'q_1', 'text' => 'First question'],
        ['_id' => 'q_2', 'text' => 'Second question'],
        ['_id' => 'q_3', 'text' => 'Third question'],
    ];

    public function reorderQuestions(string $payload): void
    {
        $orderedIds = ReorderEvent::orderedKeys($payload); // list<string>

        /** @var array<string, array{_id: string, text: string}> $byId */
        $byId = [];
        foreach ($this->questions as $question) {
            $byId[$question['_id']] = $question;
        }

        // Fail safely unless `keys` is a complete permutation of current IDs.
        if (count($orderedIds) !== count($byId)) {
            return;
        }

        $reordered = [];
        $seen = [];
        foreach ($orderedIds as $id) {
            if (! isset($byId[$id]) || isset($seen[$id])) {
                return; // ignore stale/invalid native events
            }

            $reordered[] = $byId[$id];
            $seen[$id] = true;
        }

        $this->questions = $reordered;
    }

    public function render(): \Illuminate\View\View
    {
        return view('native.questions');
    }
}
```

`ReorderEvent::fromPayload($payload)` returns an event object with `keys`, `itemKey`, `from`, `to`, and `list`. **Use `keys`, not `from`/`to`, as canonical.** `orderedKeys()` is a shortcut for `keys`. JSON-decoding + validation helpers never trust numeric indexes as row identity.

## Event payload

The native renderer sends **one JSON text event on drop**. `TEXT_CHANGE` is only NativePHP's transport; the content is a JSON object, not a normal text input value.

```json
{
  "list": "questions",
  "from": 1,
  "to": 3,
  "itemKey": "q_2",
  "keys": ["q_1", "q_3", "q_4", "q_2"]
}
```

| Field | Type | Meaning |
|---|---|---|
| `keys` | `string[]` | **Canonical full ordered ID list after the drop.** Rebuild your list from this. |
| `itemKey` | `string` | Stable key of the row that moved. |
| `from` | `int` | Previous index of `itemKey`. Convenience metadata. |
| `to` | `int` | Final index of `itemKey`. Convenience metadata. |
| `list` | `string` | Value of `list`, or generated list id. Useful when sharing a handler. |

No event is emitted for a cancelled drag or a drop that leaves order unchanged. A native reorder event is emitted **once per completed reorder**, not continuously while dragging. Live row movement during the drag is native; PHP receives only the final ordered keys.

## Component API

### `<native:reorder-list>`

| Attribute | Type | Default | Description |
|---|---|---|---|
| `@reorder` / `on-reorder` | NativePHP handler expression | — | Called on drop with JSON payload above. `@reorder="reorderQuestions"`. |
| `handle-only` / `handleOnly` | bool | `true` | `true`: start drag from `native:reorder-handle`. `false`: allow full-row long-press drag. iOS uses SwiftUI's native reorder handle. |
| `disabled` | bool | `false` | Disable reordering. |
| `list` | string | generated id | Event namespace. `name` and `ref` are accepted aliases when `list` is absent. |
| `class` | string | — | NativePHP styling where supported. This plugin does not add web CSS. |

Vertical lists only in v1. Put the reorder list inside your existing scrolling strategy carefully: `reorder-list` itself is a scrolling list on both platforms. Do **not** nest it inside another same-axis scroll-view unless you give it bounded height. Reorder lists require stable keys and should not mutate keys while a drag is active.

### `<native:reorder-item>`

| Attribute | Type | Required | Description |
|---|---|---|---|
| `item-key` / `itemKey` | string | **Yes** | Stable unique key. Aliases `item_key`, `key`, `id` are accepted. |
| `key` | string/int | Recommended | NativePHP reconciliation key; set it to the same stable ID. |
| arbitrary nested NativePHP children | — | — | Rendered inside the reorderable row. |

`item-key="{{ $q['_id'] }}"`, not `item-key="{{ $loop->index }}"`. Keys must remain unchanged when order changes. Duplicate keys are unsupported and can break native keyed reordering.

### `<native:reorder-handle>`

| Attribute | Type | Default | Description |
|---|---|---|---|
| `label` | string | `Reorder` | Accessibility label for the handle. Android uses it; iOS uses SwiftUI's native reorder affordance. |
| custom nested content | — | built-in handle | Android can render custom content inside the handle. iOS renders no duplicate custom handle. |

On Android, `native:reorder-handle` is required for hold-and-drag when `handle-only="true"`. It supplies a 44dp drag target. On iOS, SwiftUI `List` supplies a native reorder handle; this component can remain in shared Blade as a no-op marker. Put it anywhere inside `native:reorder-item`; iOS chooses native placement.

## Hold-and-drag behavior

### Android
- Long-press a handle (or row when `handle-only="false"`), then drag.
- Rows move live to show insertion.
- Stable keys preserve row/composable identity.
- Dragging near the top/bottom edge auto-scrolls.
- Release emits final `keys`; drag cancel restores original order.
- Haptic feedback on grab/drop.

### iOS
- SwiftUI `List` reordering in active edit mode.
- Native reorder handle; hold and drag to move.
- SwiftUI handles animation, insertion, and auto-scroll.
- `onMove` emits final `keys`; cancelled/unchanged drags emit nothing.
- Haptic feedback on completed reorder.

## Reordering correctly

```php
// WRONG: positions break after order changes; duplicates break keyed rendering.
foreach ($items as $index => $item) { /* item-key="$index" */ }

// RIGHT: stable identity.
foreach ($items as $item) { /* item-key="$item['_id']" */ }
```

Rebuild from `keys`, **not** blindly `move($from, $to)`, unless you also account for SwiftUI's insertion semantics. `keys` is supplied precisely to avoid platform index differences. Validate that incoming keys are unique and match current IDs before mutating server-backed state. For autosave/server persistence, persist only after receiving the final `reorder` event.

## Examples + deeper docs

- [Installation + local development](docs/installation.md)
- [Usage guide](docs/usage.md)
- [Complete examples](docs/examples.md) — questions, options, nested content, disabled, shared handler, validation
- [API reference](docs/api-reference.md)
- [Event payload reference](docs/event-payload.md)
- [Accessibility + keyboard fallback](docs/accessibility.md)
- [Platform notes + limitations](docs/platform-notes.md)
- [Testing + troubleshooting](docs/testing.md)
- Original implementation plan: [PLAN.md](PLAN.md)

## Integration with apps that already have arrow reordering

Keep existing up/down icon buttons as a fallback. Both paths should call the **same keyed reorder helper**. Given ordered `$orderedIds`, rebuild by ID. Do not maintain one array order for arrows and another for drag. Keep icons visible or expose a reorder mode; hold-and-drag does not remove keyboard/accessibility requirements. See [docs/accessibility.md](docs/accessibility.md).

### NSA / GameEditor-style integration

If your app has `reorderQuestions(array $orderedIds)` already, add a string-payload adapter rather than weakening its type:

```php
public function reorderQuestionsFromNative(string $payload): void
{
    $this->reorderQuestions(ReorderEvent::orderedKeys($payload));
}
```

```blade
<native:reorder-list @reorder="reorderQuestionsFromNative" ...>
```

An app whose existing handler accepts an array cannot directly receive `keys` as a PHP array from this NativePHP custom event; decode the JSON payload with `ReorderEvent` first.

## Testing

- PHP payload: `ReorderEvent::fromPayload($json)->keys`, `orderedKeys($json)`, malformed JSON/input checks in apps.
- Renderer event `keys`: complete ordered IDs; `from`/`to` secondary.
- Native QA: iOS + Android, long-press, handle-only, full-row, cancel, disabled, long lists, nested content, dark mode, keyboard open, duplicate-key prevention, autosave after drop, stale events, arrow fallback.
- Build checks: `php artisan native:plugin:validate`, `php artisan native:run ios`, `php artisan native:run android`.
- Apply Pint/Laravel style in consuming apps; run this package's PHP checks before submission.

## License

MIT. See [LICENSE](LICENSE).
