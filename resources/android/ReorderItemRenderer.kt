package com.nativephp.plugins.reorderable.ui

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalHapticFeedback
import com.nativephp.mobile.ui.nativerender.NativeUINode
import com.nativephp.mobile.ui.nativerender.NodeView

/** Renders arbitrary NativePHP content inside one keyed reorderable row. */
object ReorderItemRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val itemKey = reorderItemKey(node)
        val controller = LocalReorderController.current
        val hapticFeedback = LocalHapticFeedback.current

        val itemModifier = if (controller != null && !controller.handleOnly && !controller.disabled) {
            modifier.reorderableDrag(
                itemKey = itemKey,
                controller = controller,
                enabled = true,
                hapticFeedback = hapticFeedback,
            )
        } else {
            modifier
        }

        Column(modifier = itemModifier.fillMaxWidth()) {
            CompositionLocalProvider(LocalReorderItemKey provides itemKey) {
                node.children.forEach { child ->
                    NodeView(node = child)
                }
            }
        }
    }
}
