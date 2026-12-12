# Examples

## Reusable keyed reorder helper

```php
namespace App\Support;

use InvalidArgumentException;

final class OrderedKeys
{
    /**
     * @param array<int, array<string,mixed>> $items
     * @param list<string> $orderedIds
     * @return array<int, array<string,mixed>>
     */
    public static function apply(array $items, array $orderedIds, string $idField = '_id'): array
    {
        $byId = [];
        foreach ($items as $item) {
            $rawId = $item[$idField] ?? null;
            if (! is_scalar($rawId) || trim((string) $rawId) === '') {
                throw new InvalidArgumentException("Missing stable [{$idField}].");
            }
            $id = (string) $rawId;
            if (isset($byId[$id])) throw new InvalidArgumentException("Duplicate [{$id}].");
            $byId[$id] = $item;
        }

        if (count($orderedIds) !== count($byId)) {
            throw new InvalidArgumentException('Incomplete reorder event.');
        }

        $out = [];
        $seen = [];
        foreach ($orderedIds as $id) {
            if (! isset($byId[$id]) || isset($seen[$id])) {
                throw new InvalidArgumentException("Invalid key [{$id}].");
            }
            $out[] = $byId[$id];
            $seen[$id] = true;
        }

        return $out;
    }
}
```

## 1. Reorder questions

```blade
<native:reorder-list list="questions" @reorder="reorderQuestions">
    @foreach ($questions as $question)
        <native:reorder-item item-key="{{ $question['_id'] }}" key="{{ $question['_id'] }}">
            <native:reorder-handle />
            <native:column class="flex-1 p-3">
                <native:text>{{ $question['text'] }}</native:text>
            </native:column>
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

```php
use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;

public function reorderQuestions(string $payload): void
{
    $orderedIds = ReorderEvent::orderedKeys($payload);
    $this->questions = OrderedKeys::apply($this->questions, $orderedIds, '_id');
}
```

## 2. Reorder quiz/poll options and preserve correct answer

Assume options have stable `_id`, and `correct_index` is currently an integer. Convert correctness to a stable correct key when possible. If retaining `correct_index`, capture the correct `_id`, reorder, then find its new index.

```blade
<native:reorder-list list="options" @reorder="reorderOptions">
    @foreach ($question['options'] as $option)
        <native:reorder-item item-key="{{ $option['_id'] }}" key="{{ $option['_id'] }}">
            <native:reorder-handle />
            <native:text class="flex-1 p-3">{{ $option['text'] }}</native:text>
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

```php
public function reorderOptions(string $payload): void
{
    $orderedIds = ReorderEvent::orderedKeys($payload);
    $qIndex = 0; // current question in this example
    $options = $this->questions[$qIndex]['options'] ?? [];

    $correctIndex = (int) ($this->questions[$qIndex]['correct_index'] ?? 0);
    $correctId = $options[$correctIndex]['_id'] ?? null;

    $reordered = OrderedKeys::apply($options, $orderedIds, '_id');

    $newCorrectIndex = array_search($correctId, array_column($reordered, '_id'), true);
    $this->questions[$qIndex]['options'] = $reordered;
    $this->questions[$qIndex]['correct_index'] = $newCorrectIndex === false ? 0 : (int) $newCorrectIndex;
}
```

For multiple questions on one screen, put `list="options-{{ $qIndex }}"`, include `$qIndex` in your handler design, or render one reorder list per question with a shared handler that parses `ReorderEvent::fromPayload($payload)->list`. Separate list IDs prevent confusing which question received an event. `list="options"` in this minimal example assumes one question. Nested reorder lists should be QA'd on device.

## 3. Preserve option correctness by ID

Safer than `correct_index`, store `correct_id`. Keep integer `correct_index` only at render/API boundary:

```php
$correctId = $question['correct_id'] ?? null;
$options = OrderedKeys::apply($question['options'], $orderedIds, '_id');
// correctness remains attached to the stable correct option ID automatically
```

At save time:
```php
$correctIndex = array_search($question['correct_id'], array_column($options, '_id'), true);
$payloadCorrectIndex = $correctIndex === false ? 0 : $correctIndex;
```

## 4. Conditional disabled

```blade
<native:reorder-list :disabled="$reorderingLocked || $saving" @reorder="reorderQuestions">
    ...
</native:reorder-list>
```

You can still render rows while disabled. Reorder event handlers should still defend against stale events emitted just before `disabled` changed.

## 5. Full-row Android + handle iOS shared Blade

```blade
<native:reorder-list handle-only="false" @reorder="reorderQuestions">
    @foreach ($items as $item)
        <native:reorder-item item-key="{{ $item['_id'] }}">
            <native:reorder-handle /> {{-- iOS native handle marker / Android not used for drag trigger when handle-only=false --}}
            <native:text class="flex-1 p-3">{{ $item['name'] }}</native:text>
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

iOS remains native-handle reordering; `handle-only="false"` does not guarantee full-row iOS dragging.

## 6. Icon-based reorder-mode fallback

```blade
<native:row class="items-center gap-2">
    <native:text>Question</native:text>
    <native:pressable @press="moveQuestionUp({{ $loop->index }})">
        <native:icon name="chevron-up" />
    </native:pressable>
    <native:pressable @press="moveQuestionDown({{ $loop->index }})">
        <native:icon name="chevron-down" />
    </native:pressable>
</native:row>
```

Reuse one shared `applyOrderedIds(array $orderedIds)` helper. Arrow controls only need construct ordered IDs; they should not invent a second reorder representation.

```php
public function moveQuestionUp(int $index): void
{
    if ($index <= 0 || $index >= count($this->questions)) return;

    $orderedIds = array_column($this->questions, '_id');
    [$orderedIds[$index - 1], $orderedIds[$index]] = [$orderedIds[$index], $orderedIds[$index - 1]];

    $this->questions = OrderedKeys::apply($this->questions, $orderedIds, '_id');
}

public function moveQuestionDown(int $index): void
{
    if ($index < 0 || $index >= count($this->questions) - 1) return;

    $orderedIds = array_column($this->questions, '_id');
    [$orderedIds[$index + 1], $orderedIds[$index]] = [$orderedIds[$index], $orderedIds[$index + 1]];

    $this->questions = OrderedKeys::apply($this->questions, $orderedIds, '_id');
}
```
