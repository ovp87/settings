<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

readonly class EnumOption implements Arrayable, JsonSerializable
{
    public function __construct(
        public string $value,
        public string $title,
        public ?string $description,
    ){}

    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'title' => $this->title,
            'description' => $this->description
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
