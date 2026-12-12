package com.nativephp.plugins.reorderable.ui

import androidx.compose.foundation.gestures.detectDragGesturesAfterLongPress
import androidx.compose.foundation.lazy.LazyListState
import androidx.compose.runtime.compositionLocalOf
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.composed
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.hapticfeedback.HapticFeedback
import androidx.compose.ui.hapticfeedback.HapticFeedbackType
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.layout.onGloballyPositioned
import androidx.compose.ui.layout.positionInRoot
import com.nativephp.mobile.ui.nativerender.NativeElementBridge
import com.nativephp.mobile.ui.nativerender.NativeUINode
import org.json.JSONArray
import org.json.JSONObject

/**
 * Shared per-list drag state. Rendered keys always use stable app-provided IDs;
 * list positions are never sent as the canonical identity.
 */
val LocalReorderController = compositionLocalOf<ReorderableController?> { null }
val LocalReorderItemKey = compositionLocalOf { "" }

class ReorderableController(
    val handleOnly: Boolean,
    val disabled: Boolean,
    private val onReorder: Int,
    private val nodeId: Int,
    private val listId: String,
) {
    var keys by mutableStateOf<List<String>>(emptyList())
    var draggingKey by mutableStateOf<String?>(null)
    var dragRootY by mutableStateOf(0f)
    var listRootTop by mutableStateOf(0f)

    var listState: LazyListState? = null
    private var originalKeys: List<String> = emptyList()
    private var originalIndex: Int = -1

    fun sync(itemKeys: List<String>) {
        if (draggingKey == null) {
            keys = itemKeys.distinct()
        }
    }

    fun start(itemKey: String, startRootY: Float) {
        if (disabled || itemKey.isEmpty() || draggingKey != null) return

        originalKeys = keys
        originalIndex = originalKeys.indexOf(itemKey)
        if (originalIndex < 0) return

        dragRootY = startRootY
        draggingKey = itemKey
    }

    fun drag(deltaY: Float) {
        if (draggingKey == null || disabled) return

        dragRootY += deltaY
        reorderToFinger()
    }

    fun reorderToFinger() {
        val itemKey = draggingKey ?: return
        val currentKeys = keys
        val currentIndex = currentKeys.indexOf(itemKey)
        if (currentIndex < 0) return

        val listState = listState ?: return
        val listY = dragRootY - listRootTop
        val targetIndex = findTargetIndex(
            listState = listState,
            listY = listY,
            currentIndex = currentIndex,
            keyCount = currentKeys.size,
        )

        if (targetIndex == currentIndex || targetIndex !in currentKeys.indices) return

        keys = currentKeys.toMutableList().apply {
            add(targetIndex, removeAt(currentIndex))
        }
    }

    fun finish() {
        val itemKey = draggingKey
        if (itemKey == null) return

        val orderedKeys = keys
        if (!disabled && originalKeys != orderedKeys && onReorder != 0) {
            emitReorder(itemKey, orderedKeys)
        }

        draggingKey = null
        originalIndex = -1
    }

    fun cancel() {
        keys = originalKeys
        draggingKey = null
        originalIndex = -1
    }

    private fun emitReorder(itemKey: String, orderedKeys: List<String>) {
        val from = originalIndex.coerceAtLeast(0)
        val to = orderedKeys.indexOf(itemKey).coerceAtLeast(0)
        val keysJson = JSONArray()
        orderedKeys.forEach { keysJson.put(it) }

        val payload = JSONObject().apply {
            put("list", listId)
            put("from", from)
            put("to", to)
            put("itemKey", itemKey)
            put("keys", keysJson)
        }

        NativeElementBridge.sendTextChangeEvent(
            onReorder,
            nodeId,
            payload.toString(),
        )
    }

    private fun findTargetIndex(
        listState: LazyListState,
        listY: Float,
        currentIndex: Int,
        keyCount: Int,
    ): Int {
        if (keyCount <= 1) return currentIndex

        val visible = listState.layoutInfo.visibleItemsInfo.sortedBy { it.offset }
        if (visible.isEmpty()) return currentIndex

        val firstBelowMidpoint = visible.firstOrNull { listY < it.offset + (it.size / 2f) }
        if (firstBelowMidpoint != null) {
            return firstBelowMidpoint.index.coerceIn(0, keyCount - 1)
        }

        val lastVisible = visible.maxOfOrNull { it.index } ?: currentIndex
        return lastVisible.coerceIn(0, keyCount - 1)
    }
}

fun reorderItemKey(node: NativeUINode): String {
    val explicitKey = node.props.getString("item_key", "")
    return explicitKey.ifEmpty { "native-${node.id}" }
}

/** Long-press drag attachment shared by full-row and handle-only reordering. */
fun Modifier.reorderableDrag(
    itemKey: String,
    controller: ReorderableController?,
    enabled: Boolean,
    hapticFeedback: HapticFeedback? = null,
): Modifier {
    if (controller == null || !enabled || controller.disabled || itemKey.isEmpty()) return this

    return composed {
        val rootTop = remember { mutableStateOf(0f) }

        this
            .onGloballyPositioned { coordinates ->
                rootTop.value = coordinates.positionInRoot().y
            }
            .pointerInput(itemKey, controller, enabled) {
                detectDragGesturesAfterLongPress(
                    onDragStart = { startOffset: Offset ->
                        controller.start(itemKey, rootTop.value + startOffset.y)
                        if (controller.draggingKey != null) {
                            hapticFeedback?.performHapticFeedback(HapticFeedbackType.LongPress)
                        }
                    },
                    onDrag = { change, dragAmount ->
                        controller.drag(dragAmount.y)
                        change.consume()
                    },
                    onDragEnd = {
                        controller.finish()
                        hapticFeedback?.performHapticFeedback(HapticFeedbackType.LongPress)
                    },
                    onDragCancel = { controller.cancel() },
                )
            }
    }
}
