package com.nativephp.plugins.reorderable.ui

import androidx.compose.foundation.gestures.scrollBy
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.layout.onGloballyPositioned
import androidx.compose.ui.layout.positionInRoot
import com.nativephp.mobile.ui.nativerender.NativeUINode
import com.nativephp.mobile.ui.nativerender.NodeView
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive

object ReorderListRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val listState = rememberLazyListState()
        val disabled = node.props.getBool("disabled")
        val handleOnly = node.props.getBool("handle_only", true)
        val onReorder = node.props.getInt("on_reorder", 0)
        val listId = node.props.getString("list", "").ifEmpty { node.id.toString() }

        val controller = remember(node.id, disabled, handleOnly, onReorder, listId) {
            ReorderableController(
                handleOnly = handleOnly,
                disabled = disabled,
                onReorder = onReorder,
                nodeId = node.id,
                listId = listId,
            )
        }
        controller.listState = listState

        val itemChildren = node.children.filter { it.type == "reorder_item" }
        val itemKeys = itemChildren.map { reorderItemKey(it) }.distinct()
        val childrenByKey = itemChildren.associateBy { reorderItemKey(it) }

        LaunchedEffect(itemKeys) {
            controller.sync(itemKeys)
        }

        // v1 intentionally renders a vertical list. `keys`, not positions, are canonical.
        val renderKeys = controller.keys.filter { childrenByKey.containsKey(it) }.ifEmpty { itemKeys }

        // Scroll while a dragged row approaches either edge. Re-evaluate target
        // insertion after each scroll step so long lists remain reorderable.
        LaunchedEffect(controller.draggingKey) {
            if (controller.draggingKey == null || disabled) return@LaunchedEffect

            while (isActive) {
                val viewportHeight = listState.layoutInfo.viewportSize.height
                if (viewportHeight > 0) {
                    val listY = controller.dragRootY - controller.listRootTop
                    val edgePx = 72f
                    val scrollDelta = when {
                        listY < edgePx -> -18f
                        listY > viewportHeight - edgePx -> 18f
                        else -> 0f
                    }

                    if (scrollDelta != 0f) {
                        listState.scrollBy(scrollDelta)
                        controller.reorderToFinger()
                    }
                }
                delay(16)
            }
        }

        CompositionLocalProvider(LocalReorderController provides controller) {
            LazyColumn(
                modifier = modifier
                    .fillMaxWidth()
                    .onGloballyPositioned { coordinates ->
                        controller.listRootTop = coordinates.positionInRoot().y
                    },
                state = listState,
            ) {
                items(renderKeys, key = { it }) { itemKey ->
                    val child = childrenByKey[itemKey]
                    if (child != null) {
                        NodeView(node = child)
                    }
                }
            }
        }
    }
}
