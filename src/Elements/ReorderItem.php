<?php

namespace DanielMabadeje\NativephpMobileReorderable\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

class ReorderItem extends Element
{
    protected string $type = 'reorder_item';

    /** @var array<string, mixed> */
    protected array $itemProps = [
        'item_key' => '',
    ];

    public static function make(Element ...$children): static
    {
        $el = new static;
        $el->children = $children;

        return $el;
    }

    public function applyAttributes(array $attrs): void
    {
        $key = $attrs['item-key']
            ?? $attrs['itemKey']
            ?? $attrs['item_key']
            ?? $attrs['key']
            ?? $attrs['id']
            ?? null;

        if ($key !== null && $key !== '') {
            $this->itemKey((string) $key);
        }

        $this->applyA11yAttributes($attrs);
    }

    public function itemKey(string $key): static
    {
        $this->itemProps['item_key'] = $key;

        return $this;
    }

    public function key(string|int $key): static
    {
        parent::key($key);
        $this->itemKey((string) $key);

        return $this;
    }

    /** @return array<string, mixed> */
    protected function resolveProps(CallbackRegistry $registry): array
    {
        return $this->itemProps;
    }
}
