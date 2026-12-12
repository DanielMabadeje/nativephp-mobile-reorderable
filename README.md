# nativephp-mobile-reorderable

NativePHP Mobile plugin (planned) for true hold-and-drag reordering in NativePHP EDGE UIs.

This folder was created outside `nsa-workspace` so it can be used as a standalone submission folder / GitHub repo.

## Status

Planning/stub stage (not implemented yet).

- Planning spec: [`PLAN.md`](./PLAN.md)
- Context: prepared integration points already exist in the NSA mobile app (stable item IDs + reorder handlers + icon-based fallback UI).

## Intended package

- Package name: `danielmabadeje/nativephp-mobile-reorderable`
- Plugin goal: provide a native-feeling reorderable list for NativePHP Mobile (EDGE)
- Platforms: iOS (SwiftUI) + Android (Jetpack Compose)

## Proposed component API (draft)

```blade
<native:reorder-list ref="questions" handle-only="true" @reorder="reorderQuestions">
  @foreach ($questions as $q)
    <native:reorder-item key="{{ $q['_id'] }}">
      <!-- row/card content -->
      <native:reorder-handle />
    </native:reorder-item>
  @endforeach
</native:reorder-list>
```

### Reorder event payload (draft)

```json
{
  "list": "questions",
  "from": 2,
  "to": 0,
  "itemKey": "q_abc123",
  "keys": ["q_abc123", "q_def456"]
}
```

`keys` (ordered IDs) should be treated as the source of truth.

## Why this exists

The current NSA mobile editor uses icon-based up/down reorder controls because NativePHP EDGE primitives in use do not expose true drag-reorder gestures. This plugin is the planned path to premium hold-and-drag UX while keeping arrow controls as fallback/accessibility.
