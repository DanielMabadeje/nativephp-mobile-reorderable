<?php

namespace DanielMabadeje\NativephpMobileReorderable\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

class ReorderHandle extends Element
{
    protected string $type = 'reorder_handle';

    /** @var array<string, mixed> */
    protected array $handleProps = [
        'label' => 'Reorder',
    ];

    public static function make(Element ...$children): static
    {
        $el = new static;
        $el->children = $children;

        return $el;
    }

    public function applyAttributes(array $attrs): void
    {
        if (isset($attrs['label'])) {
            $this->label((string) $attrs['label']);
        }

        $this->applyA11yAttributes($attrs);
    }

    public function label(string $label): static
    {
        $this->handleProps['label'] = $label;

        return $this;
    }

    /** @return array<string, mixed> */
    protected function resolveProps(CallbackRegistry $registry): array
    {
        return $this->handleProps;
    }
}
