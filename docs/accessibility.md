# Accessibility + keyboard reordering

True hold-and-drag is not sufficient on its own. Provide a keyboard, screen-reader, switch-control, or icon-button alternative. The plugin preserves platform list behavior but does not force a reorder-mode UI or arrow controls into every row.

## Principles

- Same stable keyed reorder helper for drag and non-drag paths.
- No action available **only** via long-press.
- Clear accessible names.
- Visible focus.
- Announce resulting order or “moved X to position N of M.”
- Keep controls reachable in compact rows.
- Do not hide actions only because drag exists.
- Respect platform reduced-motion/haptic preferences where available.
- Test screen reader, keyboard, touch, and reduced motion.

## Handle label

```blade
<native:reorder-handle label="Move question 3" />
```

Android `label` supplies content description for the rendered handle. iOS uses SwiftUI's native reorder affordance; custom in-row handle is not rendered to avoid duplicates. Do not rely on icon shape alone.

## Icon up/down fallback

NSA-style editor pattern: keep compact chevron up/down buttons (and drag handle) in reorder mode. Buttons are not replacement drag; they are alternate input.

```blade
<native:reorder-item item-key="{{ $item['_id'] }}">
    <native:reorder-handle label="Drag to reorder" />
    <native:text class="flex-1 p-3">{{ $item['name'] }}</native:text>

    <native:pressable @press="moveUp({{ $loop->index }})" label="Move up">
        <native:icon name="chevron-up" />
    </native:pressable>
    <native:pressable @press="moveDown({{ $loop->index }})" label="Move down">
        <native:icon name="chevron-down" />
    </native:pressable>
</native:reorder-item>
```

Attribute names for accessibility labels should match your NativePHP version. Some NativePHP components use `a11y-label`, `a11y_label`, `label`, `aria-label`, or `content-description`; check app conventions. `ReorderHandle::applyAttributes` accepts NativePHP a11y attrs through `applyA11yAttributes`, and `label` separately for its renderer label.

### Shared mutation

```php
/**
 * @param list<string> $orderedIds
 */
public function applyOrderedIds(array $orderedIds): void
{
    // validate complete permutation, then rebuild by keyed IDs
    $this->saveOrderedIds($orderedIds); // app helper
}

public function moveUp(int $index): void { /* construct ordered IDs; call applyOrderedIds */ }
public function moveDown(int $index): void { /* construct ordered IDs; call applyOrderedIds */ }
public function reorderQuestions(string $payload): void
{
    $this->applyOrderedIds(ReorderEvent::orderedKeys($payload));
}
```

Remember `use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;`.

## Keyboard sequence

For each row expose actions equivalent to:
- Move up / previous
- Move down / next
- Move to top
- Move to bottom
- Move to position N

At minimum up/down. On drop/drop alternative, emit one final ordered `keys` list. Native `reorder` and arrow controls should produce identical resulting order for equivalent moves.

## Screen reader

Possible announcements:
```text
Moved Question 2 to position 3 of 8.
Already at first position.
Already at last position.
Could not move; list changed. Reload and try again.
```

Avoid announcing every intermediate live-reorder frame during native drag; announce final committed order. Keep row content concise. Stable key is not necessarily user-facing title; accessible name should use title + current position if helpful.

## Disabled

When `disabled="true"`, keyboard fallback should also be disabled/no-op. Do not leave arrow buttons active while native drag is disabled unless intentionally offering a separate unlocked fallback. Server authorization still applies.

## Related NativePHP app patterns

If arrows already exist, keep them. Do not replace accessible icon controls with a drag-only UI. Current apps using up/down reorder modes can layer `native:reorder-list` around rows when true drag is available while retaining buttons as fallback.
