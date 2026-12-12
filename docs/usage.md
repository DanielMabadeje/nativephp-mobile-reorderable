# Usage

## Core pattern

1. Assign every row a **stable unique string key**.
2. Render `native:reorder-list`.
3. Wrap each row in `native:reorder-item item-key="..."`.
4. Add `native:reorder-handle` when `handle-only="true"` (default).
5. Bind `@reorder="handlerMethod"`.
6. In PHP, decode `ReorderEvent::orderedKeys($payload)`.
7. Rebuild your list **by key**, not by mutable numeric positions.
8. Keep arrow/keyboard reordering as an accessibility fallback.

## Blade

```blade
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
            <native:reorder-handle label="Drag {{ $question['_id'] }} to reorder" />

            <native:column class="flex-1 px-3 py-3 gap-1">
                <native:text font="body-extrabold">{{ $question['text'] }}</native:text>
                <native:text class="text-xs">{{ count($question['options'] ?? []) }} options</native:text>
            </native:column>

            <native:text class="px-3 py-3">›</native:text>
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

The example `label` content can be simpler. Any ordinary NativePHP children inside `native:reorder-item` render inside a row. Keep interactive controls inside rows only when you have tested touch hit-testing; a reorder handle should not contain a separate pressable inside it.

## NativePHP handler

```php
use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;

public function reorderQuestions(string $payload): void
{
    $orderedIds = ReorderEvent::orderedKeys($payload);
    $this->questions = reorder_keyed($this->questions, $orderedIds, '_id');
}
```

`reorder_keyed` below is an application helper, not a plugin function. A safe implementation is:

```php
/**
 * @param array<int, array<string,mixed>> $items
 * @param list<string> $orderedIds
 * @return array<int, array<string,mixed>>
 */
function reorder_keyed(array $items, array $orderedIds, string $idField = '_id'): array
{
    $byId = [];
    foreach ($items as $item) {
        $id = $item[$idField] ?? null;
        if (! is_scalar($id) || (string) $id === '') {
            throw new InvalidArgumentException("Every item needs a stable {$idField}.");
        }
        $id = (string) $id;
        if (isset($byId[$id])) {
            throw new InvalidArgumentException("Duplicate item key [{$id}].");
        }
        $byId[$id] = $item;
    }

    if (count($orderedIds) !== count($byId)) {
        throw new InvalidArgumentException('Reorder event is incomplete.');
    }

    $result = [];
    $seen = [];
    foreach ($orderedIds as $id) {
        if (! isset($byId[$id]) || isset($seen[$id])) {
            throw new InvalidArgumentException("Invalid ordered key [{$id}].");
        }
        $result[] = $byId[$id];
        $seen[$id] = true;
    }

    return $result;
}
```

Whether invalid/stale events should `return`, log, `throw`, or re-fetch depends on app. For server-backed data, check event `list`, current session/component ID, current key permutation, authorization, and whether a drag started against stale data. Silently applying stale order can overwrite another change.

## Stable keys

**Good**
```blade
item-key="{{ $question->id }}"
item-key="{{ $question['_id'] }}"
item-key="{{ $option['_id'] }}"
```

**Bad**
```blade
item-key="{{ $loop->index }}"
item-key="{{ array_search($question, $questions) }}"
item-key="{{ $question['text'] }}" {{-- can change while editing --}}
```

The plugin key, NativePHP `key`, database ID, and event key should represent the same identity where possible. If an item is newly created, generate `_id` once in app state; do not regenerate it every render. `_id` in examples is only a convention, not a required field name.

## Handle-only vs full-row

```blade
<native:reorder-list handle-only="true"> ... </native:reorder-list>
```
Only a long-press on `native:reorder-handle` starts dragging on Android. iOS uses SwiftUI's native reorder handle.

```blade
<native:reorder-list handle-only="false"> ... </native:reorder-list>
```
Android allows long-press anywhere on a row. iOS currently uses native SwiftUI reorder handles; it does not emulate unrestricted full-row dragging. `handle-only` is accepted for shared markup but iOS v1 is handle-only.

Place `native:reorder-handle` at the start or end according to app layout. On iOS SwiftUI controls reorder-handle placement; on Android it renders where placed. Keep row content padding aligned; plugin does not force a particular card design.

## Custom handle content

```blade
<native:reorder-handle label="Move question">
    <native:text class="text-xs">☰</native:text>
</native:reorder-handle>
```

On Android custom content renders inside the handle. On iOS custom content is not rendered as a duplicate; SwiftUI supplies its native reorder affordance. Set `label` for accessibility where supported.

## Disabled

```blade
<native:reorder-list :disabled="$locked" @reorder="reorderQuestions">
```
or static `disabled="true"`. `disabled="false"`, `disabled="0"`, `disabled="off"`, and `disabled="no"` are parsed as false; `disabled="true"`, `disabled="1"`, and a bare `disabled` are true. When disabled, no reorder event should be emitted. Keep server-side authorization/checks; a client disabled state is not security.

## List name

```blade
<native:reorder-list list="questions" ...>
```
`list="..."` appears as `list` in event payload. `name` or `ref` are accepted aliases if `list` is not set. Use separate list IDs for separate lists sharing a handler. `list` is event metadata; it is not a drag-between-lists feature.

## Nested content

```blade
<native:reorder-item item-key="{{ $item['_id'] }}">
    <native:row class="w-full items-center gap-3 p-3">
        <native:reorder-handle />
        <native:image src="{{ $item['image'] }}" class="w-10 h-10" />
        <native:column class="flex-1">
            <native:text>{{ $item['title'] }}</native:text>
            <native:text class="text-xs">{{ $item['subtitle'] }}</native:text>
        </native:column>
    </native:row>
</native:reorder-item>
```

Do not assume arbitrary web HTML inside NativePHP children. Use NativePHP components supported by your app. NativePHP layout classes only affect renderer-supported layout; `reorder-list` itself does not implement CSS `gap`. Space rows inside row/card content if needed.

## Scrolling

`reorder-list` is itself a scrolling list. Give it bounded height (for example `class="flex-1"` inside a fill screen) or render it as the main scrolling list. Do not nest it inside an unbounded same-axis `scroll-view`. On Android, dragging near top/bottom edges auto-scrolls. On iOS, SwiftUI handles scrolling.

## Autosave

Save/persist once on `reorder`, after validating complete ordered keys. Do not fire an API request on every intermediate drag position; native movement during drag is local until drop. Re-fetch/revert if order changed elsewhere, and guard against concurrent stale events.

## Keyboard + accessibility fallback

Add existing up/down icon buttons or a reorder mode. Buttons call the **same** keyed reorder helper with ordered IDs. Drag-and-drop does not replace keyboard access, screen-reader reordering, or arrow-button alternatives. See [accessibility.md](accessibility.md).
