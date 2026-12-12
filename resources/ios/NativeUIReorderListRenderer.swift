import Foundation
import SwiftUI
import UIKit

private func reorderItemKey(_ node: NativeUINode) -> String {
    let key = node.props.getString("item_key", default: "")
    return key.isEmpty ? "native-\(node.id)" : key
}

private func safeChildMap(_ children: [NativeUINode]) -> [String: NativeUINode] {
    var result: [String: NativeUINode] = [:]
    for child in children where child.type == "reorder_item" {
        let key = reorderItemKey(child)
        if result[key] == nil {
            result[key] = child
        }
    }
    return result
}

private func emitReorder(
    callbackId: Int,
    nodeId: Int,
    listId: String,
    from: Int,
    to: Int,
    itemKey: String,
    keys: [String]
) {
    guard callbackId != 0 else { return }

    let payload: [String: Any] = [
        "list": listId,
        "from": from,
        "to": to,
        "itemKey": itemKey,
        "keys": keys,
    ]

    guard
        JSONSerialization.isValidJSONObject(payload),
        let data = try? JSONSerialization.data(withJSONObject: payload),
        let json = String(data: data, encoding: .utf8)
    else { return }

    NativeElementBridge.sendTextChangeEvent(callbackId, nodeId: nodeId, text: json)

    let haptic = UIImpactFeedbackGenerator(style: .medium)
    haptic.prepare()
    haptic.impactOccurred()
}

struct NativeUIReorderListRenderer: View {
    let node: NativeUINode

    @State private var keys: [String] = []

    private var itemChildren: [NativeUINode] {
        node.children.filter { $0.type == "reorder_item" }
    }

    private var itemKeys: [String] {
        var seen = Set<String>()
        var ordered: [String] = []
        for child in itemChildren {
            let key = reorderItemKey(child)
            if seen.insert(key).inserted {
                ordered.append(key)
            }
        }
        return ordered
    }

    private var childrenByKey: [String: NativeUINode] {
        safeChildMap(itemChildren)
    }

    private var renderedChildren: [NativeUINode] {
        let map = childrenByKey
        let currentKeys = keys.isEmpty ? itemKeys : keys
        let rendered = currentKeys.compactMap { map[$0] }
        return rendered.isEmpty ? itemChildren : rendered
    }

    private var disabled: Bool { node.props.getBool("disabled") }
    private var onReorder: Int { node.props.getCallbackId("on_reorder") }
    private var listId: String {
        let value = node.props.getString("list", default: "")
        return value.isEmpty ? String(node.id) : value
    }

    var body: some View {
        List {
            ForEach(renderedChildren) { child in
                NodeView(node: child).equatable()
            }
            .onMove { source, destination in
                guard !disabled else { return }
                applyMove(source: source, destination: destination)
            }
        }
        .listStyle(.plain)
        .scrollContentBackground(.hidden)
        .environment(\.editMode, .constant(disabled ? .inactive : .active))
        .onAppear {
            keys = itemKeys
        }
        .onChange(of: itemKeys) { newValue in
            keys = newValue
        }
    }

    private func applyMove(source: IndexSet, destination: Int) {
        var originalKeys = keys.isEmpty ? itemKeys : keys
        let originalKeysSnapshot = originalKeys
        let from = source.first ?? 0
        guard originalKeys.indices.contains(from) else { return }
        let itemKey = originalKeys[from]

        originalKeys.move(fromOffsets: source, toOffset: destination)
        let orderedKeys = originalKeys

        if orderedKeys == originalKeysSnapshot {
            keys = originalKeysSnapshot
            return
        }

        keys = orderedKeys

        let to = orderedKeys.firstIndex(of: itemKey) ?? destination
        let originalFrom = originalKeysSnapshot.firstIndex(of: itemKey) ?? from

        emitReorder(
            callbackId: onReorder,
            nodeId: node.id,
            listId: listId,
            from: originalFrom,
            to: to,
            itemKey: itemKey,
            keys: orderedKeys
        )
    }
}

struct NativeUIReorderItemRenderer: View {
    let node: NativeUINode

    var body: some View {
        VStack(alignment: .leading, spacing: 0) {
            ForEach(node.children) { child in
                NodeView(node: child).equatable()
            }
        }
        .frame(maxWidth: .infinity, alignment: .leading)
    }
}

struct NativeUIReorderHandleRenderer: View {
    let node: NativeUINode

    // SwiftUI List.editMode already supplies a native reorder affordance.
    // Keep this component as a shared Blade marker without rendering a second
    // custom handle on iOS. Android renders/uses this handle explicitly.
    var body: some View { EmptyView() }
}
