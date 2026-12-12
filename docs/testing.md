# Testing + troubleshooting

## Automated checks

### PHP + manifest

```bash
find src -name '*.php' -print0 | xargs -0 -n1 php -l
composer validate --no-check-publish
php artisan native:plugin:validate /path/to/nativephp-mobile-reorderable
```

Package tests, when installed in a consumer:
```bash
vendor/bin/phpunit vendor/danielmabadeje/nativephp-mobile-reorderable/tests
# or
vendor/bin/pest vendor/danielmabadeje/nativephp-mobile-reorderable/tests
```
This repository includes `tests/ReorderEventTest.php`, `tests/ReorderListTest.php`, and `tests/ReorderItemTest.php`. Tests for `ReorderEvent` need only PHP; NativePHP component tests need `nativephp/mobile`.

### PHP payload checks

```php
$json = <<<'JSON'
{"list":"questions","from":1,"to":3,"itemKey":"q_2","keys":["q_1","q_3","q_4","q_2"]}
JSON;

$event = ReorderEvent::fromPayload($json);
assert($event->keys === ['q_1', 'q_3', 'q_4', 'q_2']);
assert($event->itemKey === 'q_2');
assert(ReorderEvent::orderedKeys($json) === $event->keys);
```

Cover:
- `keys` order preserved
- full permutation validation in app
- `itemKey`, `from`, `to`, `list`
- malformed JSON rejected
- invalid root rejected
- duplicate keys rejected by consuming app
- unknown/stale keys rejected
- blank keys
- non-scalar key entries
- event payload sent once
- cancel/unchanged emits nothing
- `orderedIds` / `orderedKeys` convenience aliases if used internally

### Native renderer checks

**Android**
```bash
php artisan native:package android ...
# renderer tests can run in generated app: cd nativephp/android && ./gradlew testReleaseUnitTest
```
**iOS**
```bash
php artisan native:package ios ... # signed
# or unsigned generated-app check:
xcodebuild -workspace nativephp/ios/NativePHP.xcworkspace \
  -scheme NativePHP -configuration Release \
  -destination 'generic/platform=iOS' \
  CODE_SIGNING_ALLOWED=NO CODE_SIGNING_REQUIRED=NO build
```

We verified Android `assembleRelease`, iOS unsigned Release typecheck/build, PHP syntax, Composer manifest, NativePHP plugin validation, custom `@reorder`, `reorder_list`, `reorder_item`, `reorder_handle`, `on_reorder`, and `ReorderEvent`. This is compile + framework checking, **not physical device verification**.

## Manual device test checklist

### Basic reorder
- [ ] Long-press handle; hold-and-drag.
- [ ] Row follows/inserts at expected location.
- [ ] Live order changes.
- [ ] Release emits **one** event.
- [ ] `keys` full ordered IDs.
- [ ] `itemKey` matches moved stable ID.
- [ ] `from`/`to` match convenience positions.
- [ ] `list` correct.
- [ ] App rebuilds list by keyed IDs.
- [ ] Order persists if app persists `keys`.

### Content
- [ ] Nested text, image, icon, buttons render.
- [ ] Card sizing/width.
- [ ] Dark mode.
- [ ] Keyboard open.
- [ ] Text editing inside row.
- [ ] Buttons inside row still work.
- [ ] Long lists scroll.
- [ ] Empty list.
- [ ] One-item list.
- [ ] Two-item list.
- [ ] Many items.
- [ ] Very tall/short rows.
- [ ] Long titles.

### Handle + gestures
- [ ] `handle-only=true`: row content does not start drag; handle does.
- [ ] `handle-only=false` Android: full-row drag.
- [ ] iOS native reorder handle.
- [ ] Custom Android handle content.
- [ ] Custom iOS handle marker doesn't render duplicate.
- [ ] Slow drag.
- [ ] Fast drag.
- [ ] Drag up/down.
- [ ] Release at original location.
- [ ] Cancel/back gesture restores order + emits nothing.
- [ ] Drop unchanged emits nothing.
- [ ] Edge auto-scroll top.
- [ ] Edge auto-scroll bottom.
- [ ] No accidental reorder when scrolling.
- [ ] Haptics on grab/drop where supported.
- [ ] Haptic preference/reduced motion.

### Disabled + races
- [ ] `disabled=true` no drag + no event.
- [ ] `disabled="false"` / `disabled="0"` / `disabled="off"` not accidentally disabled.
- [ ] Reorder during saving if allowed.
- [ ] `list` namespacing shared handler.
- [ ] Stale event rejected after app order changed.
- [ ] No event for duplicate/unstable keys; app prevents duplicates.
- [ ] No event for blank `item-key`; app supplies keys.
- [ ] Event while keyboard open.
- [ ] App autosave runs once per drop.

### Accessibility
- [ ] Screen reader reorder handle name.
- [ ] Up/down icon fallback.
- [ ] Keyboard fallback.
- [ ] Result announcements.
- [ ] Disabled fallback.
- [ ] Focus retained after reorder.
- [ ] Focus retained after arrow reorder.
- [ ] Reduced motion.
- [ ] Large text.
- [ ] Sufficient target size.

## Troubleshooting

### `@reorder` becomes `_event-reorder`, `_reorder`, or another binding?
For **registered element** `@reorder`, NativePHP rewrites it to `_reorder`. The plugin reads `_reorder`, `_event-reorder`, `on-reorder`, `onReorder`, and calls `onReorder`. `@reorder` is preferred in Blade. Unknown event names are treated as child-component bindings; check `NativeTagPrecompiler::customElementEvents()` contains `reorder`. Re-run `native:plugin:register`, clear view cache, rebuild.

### Element type not found / renders nothing
- Required type is **`reorder_list`, not `reorder-list`**, internally. Blade uses `native:reorder-list`.
- `reorder_item`, not `reorder-item`, internally. Blade uses `native:reorder-item`.
- `reorder_handle`, not `reorder-handle`, internally. Blade uses `native:reorder-handle`.
- `ElementRegistry::has('reorder_list')` should be `true`.
- Plugin registered with `php artisan native:plugin:register danielmabadeje/nativephp-mobile-reorderable`.
- Native generated app rebuilt. Re-run `native:install --force` after manifest changes.
- Plugin renderer FQCN matches `nativephp.json`.
- iOS renderer class is in generated app and implements `View`; Android renderer class package + object name match.
- Clear compiled Blade views if stale. No web-view renderer exists.

### Handler receives `string`, not `array`
Correct. Custom NativePHP text event contains JSON. `$orderedIds = ReorderEvent::orderedKeys($payload);`. Handler must accept `string`, not `array`. Add adapter if an existing handler accepts `array $orderedIds`. `@reorder` does not magically inject `keys` as PHP array.

### Reordering scrambles app data
- Reorder by `item-key`, not `loop->index`.
- Preserve map `_id => item`.
- Rebuild from `keys`.
- `keys` full ordered IDs; don't apply `from`/`to` afterward.
- Check duplicates.
- Check event `list`.
- Check no stale event.
- Keep non-reordered fields unchanged.
- Recompute `correct_index` by correct keyed ID if needed.
- Don't regenerate `_id` during render.
- Don't mutate keys in `render`.

### Event not emitted
- `disabled=false`, not `disabled="false"` confusion; plugin parses false-like strings.
- `@reorder="method"`, handler method exists + correct type.
- `native:reorder-handle` inside `native:reorder-item`.
- `handle-only=true`, press handle not arbitrary row.
- Actually reorder to different insertion.
- Keys rendered.
- Rebuild renderer.
- Check native logs.

### Native build fails
- `native:plugin:validate`.
- NativePHP version `^4.5`, PHP `^8.3`.
- iOS workspace `nativephp/ios/NativePHP.xcworkspace`, scheme `NativePHP`.
- Android generated `nativephp/android`, Gradle compile.
- Conflict renderer class name/type with `nativephp/mobile-ui` or another plugin.
- Conflict `@reorder` global event name with app/other plugin; choose unique event if necessary in consumer fork.
- Rebuild after updating Kotlin/Swift, not just PHP hot reload.
- Signed iOS failures (team/profiles) separate from renderer typecheck. Run unsigned `CODE_SIGNING_ALLOWED=NO` to isolate.
- Android signing keystore only needed for signed package, not renderer `assembleRelease` check.
- `No bridge_functions defined in manifest` warning okay for pure UI plugin.
