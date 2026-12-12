# Platform notes + limitations

## Shared contract

Both renderers implement:
- vertical keyed list
- stable `item_key`
- `handle_only`
- `disabled`
- `on_reorder` callback id
- `list` namespace
- `reorder` event type
- JSON payload `{ list, from, to, itemKey, keys }`
- `keys` as full ordered IDs
- one event per completed reorder
- cancel/unchanged handling
- no event when disabled

Blade `native:reorder-list` maps to internal `reorder_list`, `native:reorder-item` to `reorder_item`, `native:reorder-handle` to `reorder_handle`. `@reorder` maps to `_reorder` and registered `on_reorder` prop.

## Android (Jetpack Compose)

Renderer:
```text
com.nativephp.plugins.reorderable.ui.ReorderListRenderer
com.nativephp.plugins.reorderable.ui.ReorderItemRenderer
com.nativephp.plugins.reorderable.ui.ReorderHandleRenderer
```

Implementation notes:
- `LazyColumn`
- stable string keys
- `Modifier.pointerInput`
- `detectDragGesturesAfterLongPress`
- live reorder
- `handleOnly`
- disabled
- 44dp handle
- built-in `☰` if no custom content
- custom handle content supported
- `LocalReorderController`, `LocalReorderItemKey`
- `NativeElementBridge.sendTextChangeEvent(onReorder, nodeId, json)`
- `JSONObject` / `JSONArray`
- `HapticFeedbackType.LongPress`
- edge auto-scroll using `LazyListState.scrollBy`
- restore `originalKeys` on cancel
- no event if order unchanged

`handle-only=true`: long-press `ReorderHandle`.
`handle-only=false`: long-press anywhere in row. Rendering a handle too does not trigger a second drag because handle modifier is only attached in one place.

**Full-row drag + inner pressables:** child buttons/inputs may conflict with long-press drag. Keep reorder handle as safest mode for rich rows. QA nested pressables.

## iOS (SwiftUI)

Renderer:
```text
NativeUIReorderListRenderer
NativeUIReorderItemRenderer
NativeUIReorderHandleRenderer
```

Implementation notes:
- `List`
- `ForEach` keyed children
- `.onMove`
- `.move(fromOffsets:toOffset:)`
- `.environment(\.editMode, .constant(...))`
- `.listStyle(.plain)`
- `.scrollContentBackground(.hidden)`
- `@State keys`
- `.onAppear`, `.onChange`
- `originalKeysSnapshot`, `orderedKeys`
- `UIImpactFeedbackGenerator`
- `JSONSerialization`
- `NativeElementBridge.sendTextChangeEvent`
- `EmptyView` handle marker to avoid duplicate custom handle because SwiftUI renders native reorder affordance

SwiftUI supplies native insertion animation and scrolling. SwiftUI `List` uses native reorder handles in active edit mode. `handle-only` is accepted for shared Blade but iOS v1 is always native-handle reordering. `handle-only=false` does not emulate full-row drag. Custom `label` on `native:reorder-handle` is not applied to SwiftUI's generated native handle.

When `disabled`, `.onMove` callback returns without emitting and edit mode is inactive. Prevent app-side race/stale events too.

## iOS renderer typecheck

We generated an iOS app with this plugin and ran unsigned **Release** `xcodebuild`, `CODE_SIGNING_ALLOWED=NO`. Signed App Store/device provisioning is consumer responsibility.

## Android renderer typecheck

We generated an Android app with this plugin and built `assembleRelease`. Signed Play packaging and device testing are consumer responsibility.

## Requirements

- `nativephp/mobile` `^4.5`
- PHP `^8.3`
- iOS min version `15.0` in manifest; NativePHP app itself may require newer. We used `.scrollContentBackground`, `.onChange`, `.onMove`, SwiftUI features available on modern iOS; check your app deployment target.
- Android min version `33` in plugin manifest; NativePHP app itself may require newer.
- Current local verification used NativePHP app generated iOS target iOS 18.2.

## v1 limitations

- Vertical lists only; no horizontal/grid reorder.
- No drag between lists.
- No dragging outside current list.
- No per-item `disabled`; disabled is list-level.
- No custom insertion animation protocol; platform defaults.
- No custom event fields beyond `list`, `from`, `to`, `itemKey`, `keys`.
- No renderer-enforced persistence; PHP/app must rebuild list and optionally persist.
- No renderer-enforced permutation check; app must validate current keys.
- No automatic key generation; app must generate stable unique IDs.
- No automatic accessibility arrow buttons; app must supply fallback.
- No web-view/Livewire/Inertia JavaScript renderer.
- No external reorderable dependency; implementations use platform native APIs.
- `iOS custom handle content` not rendered as duplicate; native SwiftUI handle is used.
- `iOS full-row dragging` not emulated.
- `handle-only` on iOS accepted but native list is handle-only in v1.
- `class` does not turn renderer into arbitrary CSS styling.
- Keys must remain stable and unique; changing keys while dragging is unsupported.
- No API for horizontal axis (an earlier draft property was intentionally removed).

## Styling + layout

Wrap `native:reorder-list` in a bounded scroll area. It renders its own scrolling `LazyColumn`/`List`. Don't nest unbounded same-axis scroll. Style cards inside `native:reorder-item`, not rely on renderer-specific list props. Android renderer adds `fillMaxWidth`. iOS renders rows with `maxWidth`. Gap between items can be implemented inside row padding; renderer-level `gap` is not exposed.

## Data integrity

Keys are transport identity, not display order. When rebuilding from `keys`, preserve associated fields, correct-answer keyed IDs, media, metadata, etc. If correct answer is stored as `correct_index`, recalculate after keyed reorder. If correct answer is stored as `correct_id`, no recalculation is needed. If questions/options are server-backed, check authorization + current server order + stale event `list`, `itemKey`, and complete key permutation before writing.
