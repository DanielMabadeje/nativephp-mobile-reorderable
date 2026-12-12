# NativePHP Reorderable Plugin Plan (hold-to-drag)

## Status
- **In this repo now:** icon-based reorder controls (up/down), reorder mode, and plugin-ready PHP handlers/stable IDs.
- **Not built yet:** true native hold-and-drag reorder component/plugin. There is no plugin folder in this workspace yet.

## Why plugin/external work is needed
Current NativePHP EDGE components used by the mobile editor do not expose drag-reorder gestures. The in-app fallback uses arrow controls. True hold-and-drag requires native iOS/Android components bridged as a NativePHP plugin.

## Suggested location (outside this repo)
Create a separate repo/folder you can inspect easily, for example:

```text
/Applications/XAMPP/xamppfiles/htdocs/nsa-workspace/nativephp-reorderable/
```

Suggested package name: `danielmabadje/nativephp-mobile-reorderable`

## Plugin API (v1)
Blade/component concept:

```blade
<native:reorder-list ref="questions" handle-only="true" @reorder="reorderQuestions">
  @foreach ($questions as $q)
    <native:reorder-item key="{{ $q['_id'] }}">
      <!-- card content -->
      <native:reorder-handle />
    </native:reorder-item>
  @endforeach
</native:reorder-list>
```

Event payload (single commit on drop):

```json
{
  "list": "questions",
  "from": 2,
  "to": 0,
  "itemKey": "q_abc123",
  "keys": ["q_abc123", "q_def456", "..."]
}
```

Use `keys` as source of truth (IDs), not indexes.

## Native behavior
- **iOS:** SwiftUI reorderable list / drag gesture, handle-only, lift animation, haptics on grab/drop.
- **Android:** Compose reorderable LazyColumn, long-press/handle drag, placeholder + auto-scroll near edges, haptics.
- Emit one reorder event on drop.

## In-app prep already done (this repo)
- `mobile/app/NativeComponents/GameEditor.php`
  - Stable `_id` for questions/options (seed/load/add/duplicate/normalize).
  - `reorderQuestions(array $orderedIds)` handler.
  - `reorderOptions(int $qIndex, array $orderedIds)` handler.
  - Correct-answer index preserved by option ID when reordering.
- `mobile/resources/views/native/game-editor.blade.php`
  - Icon controls + reorder mode UI.
  - Option rendering supports option objects (`_id`, `text`).

## Remaining integration after plugin exists
1. Install/register plugin in mobile app (NativePHP plugin provider/config).
2. Replace/augment reorder mode list with `native:reorder-list` + handles.
3. Wire `@reorder` to `reorderQuestions($event.keys)` (or equivalent payload mapping).
4. Add option-level drag list where desired (quiz/poll options) using `reorderOptions`.
5. Keep arrow controls as fallback/accessibility.
6. QA on iOS + Android (dark mode, keyboard open, autosave after drop, long lists).
