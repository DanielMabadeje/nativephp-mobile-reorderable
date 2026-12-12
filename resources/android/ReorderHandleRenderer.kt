package com.nativephp.plugins.reorderable.ui

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.size
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalHapticFeedback
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import com.nativephp.mobile.ui.nativerender.NativeUINode
import com.nativephp.mobile.ui.nativerender.NodeView

object ReorderHandleRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val controller = LocalReorderController.current
        val itemKey = LocalReorderItemKey.current.ifEmpty { reorderItemKey(node) }
        val hapticFeedback = LocalHapticFeedback.current
        val label = node.props.getString("label", "Reorder").ifEmpty { "Reorder" }
        val enabled = controller?.disabled != true

        val handleModifier = if (controller?.handleOnly == true) {
            modifier.reorderableDrag(
                itemKey = itemKey,
                controller = controller,
                enabled = enabled,
                hapticFeedback = hapticFeedback,
            )
        } else {
            modifier
        }

        Box(
            modifier = handleModifier
                .size(44.dp)
                .semantics { contentDescription = label },
            contentAlignment = Alignment.Center,
        ) {
            if (node.children.isEmpty()) {
                Text(
                    text = "☰",
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            } else {
                node.children.forEach { child ->
                    NodeView(node = child)
                }
            }
        }
    }
}
