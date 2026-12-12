<?php

namespace DanielMabadeje\NativephpMobileReorderable\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

class ReorderList extends Element
{
    protected string $type = 'reorder_list';

    /** @var array<string, mixed> */
    protected array $listProps = [
        'handle_only' => true,
        'disabled' => false,
        'list' => '',
    ];

    protected ?string $reorderCallback = null;

    public static function make(Element ...$children): static
    {
        $el = new static;
        $el->children = $children;

        return $el;
    }

    public function applyAttributes(array $attrs): void
    {
        if (isset($attrs['handleOnly']) || isset($attrs['handle-only'])) {
            $this->handleOnly($this->booleanAttribute($attrs['handleOnly'] ?? $attrs['handle-only']));
        }

        if (isset($attrs['disabled'])) {
            $this->disabled($this->booleanAttribute($attrs['disabled']));
        }

        if (isset($attrs['list']) || isset($attrs['name']) || isset($attrs['ref'])) {
            $this->list((string) ($attrs['list'] ?? $attrs['name'] ?? $attrs['ref'] ?? ''));
        }

        if (isset($attrs['_reorder'])
            || isset($attrs['_event-reorder'])
            || isset($attrs['on-reorder'])
            || isset($attrs['onReorder'])) {
            $this->onReorder((string) (
                $attrs['_reorder']
                ?? $attrs['_event-reorder']
                ?? $attrs['on-reorder']
                ?? $attrs['onReorder']
            ));
        }

        $this->applyA11yAttributes($attrs);
    }

    /** @return string[] */
    public static function elementEvents(): array
    {
        return ['reorder'];
    }

    public function handleOnly(bool $value = true): static
    {
        $this->listProps['handle_only'] = $value;

        return $this;
    }

    public function disabled(bool $value = true): static
    {
        $this->listProps['disabled'] = $value;

        return $this;
    }

    public function list(string $name): static
    {
        $this->listProps['list'] = $name;

        return $this;
    }

    public function onReorder(string $method): static
    {
        $this->reorderCallback = $method;

        return $this;
    }

    protected function booleanAttribute(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['', '0', 'false', 'no', 'off', 'null'], true);
        }

        return (bool) $value;
    }

    /** @return array<string, mixed> */
    protected function resolveProps(CallbackRegistry $registry): array
    {
        $props = $this->listProps;

        if ($this->reorderCallback !== null) {
            $props['on_reorder'] = $registry->register($this->reorderCallback);
        }

        return $props;
    }
}
