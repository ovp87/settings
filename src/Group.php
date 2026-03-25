<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Contracts\Support\Arrayable;

class Group implements Arrayable
{
    /** @var array<Setting|Group> */
    private array $items = [];
    private bool $isCollapsible = false;
    private bool $isCollapsed = false;

    private function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly ?string $description = null,
    ) {}

    public static function make(string $id, string $title, ?string $description = null): self
    {
        return new self($id, $title, $description);
    }

    /**
     * Define the settings (and nested groups) that belong to this group.
     */
    public function settings(Setting|Group ...$items): self
    {
        $this->items = $items;

        return $this;
    }

    /**
     * Allow the group to be collapsed/expanded.
     */
    public function collapsible(bool $collapsed = false): self
    {
        $this->isCollapsible = true;
        $this->isCollapsed = $collapsed;

        return $this;
    }

    /**
     * @return array<Setting|Group>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * Recursively extract all Setting instances from this group and nested groups.
     *
     * @return Setting[]
     */
    public function flattenSettings(): array
    {
        $settings = [];

        foreach ($this->items as $item) {
            if ($item instanceof Setting) {
                $settings[] = $item;
            } elseif ($item instanceof self) {
                $settings = array_merge($settings, $item->flattenSettings());
            }
        }

        return $settings;
    }

    /**
     * Build the layout descriptor for this group.
     */
    public function toArray(): array
    {
        $children = [];

        foreach ($this->items as $item) {
            if ($item instanceof Setting) {
                $children[] = ['type' => 'setting', 'key' => $item->key];
            } elseif ($item instanceof self) {
                $children[] = $item->toArray();
            }
        }

        return [
            'type'        => 'group',
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'collapsible' => $this->isCollapsible,
            'collapsed'   => $this->isCollapsed,
            'children'    => $children,
        ];
    }
}
