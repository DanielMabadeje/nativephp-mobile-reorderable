# NativePHP Reorderable Plugin — implementation plan + status

## Status

**Implemented v1** (native iOS + Android renderers, PHP elements/components, payload helper, docs, regression tests).

- Package: `danielmabadeje/nativephp-mobile-reorderable`
- Repository: `https://github.com/DanielMabadeje/nativephp-mobile-reorderable`
- Goal: true hold-and-drag reorder, not icon-only reorder.
- Platforms: iOS SwiftUI + Android Jetpack Compose.
- Location: standalone repo outside NSA.

## API

### Blade

```blade
<native:reorder-list
    ref="questions"
    list="questions"
    handle-only="true"
    @reorder="reorderQuestions"
>
    @foreach ($questions as $q)
        <native:reorder-item item-key="{{ $q['_id'] }}" key="{{ $q['_id'] }}">
            <native:reorder-handle />
            <!-- arbitrary NativePHP row content -->
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

Internal NativePHP types are `reorder_list`, `reorder_item`, `reorder_handle`. Blade tags are hyphenated.

### Component events

Registered `reorder` custom element event. Handler receives JSON string:

```json
{
  "list": "questions",
  "from": 2,
  "to": 0,
  "itemKey": "q_abc123",
  "keys": ["q_abc123", "q_def456", "q_ghi789"]
}
```

- **`keys` full ordered IDs are source of truth.**
- `from`, `to`, `itemKey`, `list` are convenience metadata.
- Event emitted once on completed drop.
- Cancel / unchanged / disabled emits nothing.
- Stable unique `item-key`, not numeric index.

### PHP

```php
public function reorderQuestions(string $payload): void
{
    $orderedIds = \DanielMabadeje\NativephpMobileReorderable\ReorderEvent::orderedKeys($payload);
    // validate + rebuild current list by stable keyed ID
}
```

## Native behavior

### iOS
- SwiftUI `List`
- `.onMove`
- `.move(fromOffsets:toOffset:)`
- active edit mode native reorder handle
- keyed `ForEach`
- animation/scrolling from SwiftUI
- native haptic feedback
- `handle-only` accepted; iOS v1 uses native handle only
- `native:reorder-handle` no-op marker to avoid duplicate iOS handle

### Android
- Compose `LazyColumn`
- stable keys
- `detectDragGesturesAfterLongPress`
- `handleOnly`
- full-row mode when `handleOnly=false`
- live reorder
- cancel restore
- native haptic feedback
- edge auto-scroll
- custom rendered `native:reorder-handle`
- arbitrary rendered row content

## Integration with apps (e.g. NSA `GameEditor`)

Apps that already prepared:
- stable `_id` fields
- `reorderQuestions(array $orderedIds)`
- `reorderOptions(int $qIndex, array $orderedIds)`
- keyed up/down icon fallback

add adapters:
```php
public function reorderQuestionsFromNative(string $payload): void
{
    $this->reorderQuestions(ReorderEvent::orderedKeys($payload));
}
```
```blade
<native:reorder-list @reorder="reorderQuestionsFromNative" ...>
```
Keep arrow/icon controls. Reorder questions by IDs. Reorder options by option IDs; recalculate `correct_index` from correct answer's stable ID.

## Validation

- PHP syntax
- Composer validation
- PHPUnit **15 tests / 33 assertions**
- NativePHP plugin validation
- `@reorder`, `reorder_list`, `reorder_item`, `reorder_handle`, `on_reorder`
- generated Android `assembleRelease`
- generated iOS unsigned Release `xcodebuild`
- Swift `swift -frontend -parse`

**Not physical-device verified.** Signed iOS packaging and app store distribution require consumer provisioning. Real-device QA checklist: [docs/testing.md](docs/testing.md).

## Remaining v2 ideas

- Horizontal / grid reorder
- Drag between lists
- Per-item disabled
- Custom insertion animations
- iOS custom handle placement + full-row emulation
- Additional renderer styling
- First-party accessibility announcements
- Physical iOS/Android verification + screenshots
- Signed release artifacts
- Packagist submission
- Optionally contribute upstream
