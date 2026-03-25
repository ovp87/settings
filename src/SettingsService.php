<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

class SettingsService
{
    /**
     * The repository is injected to ensure the singleton is resolved before any
     * Setting constructor calls loadValue(). The batch DB query is triggered lazily
     * on the first loadValue() call — at that point the singleton is already bound,
     * so all subsequent settings share the same in-memory collection.
     */
    public function __construct(protected SettingRepository $repository) {}

    public function make(Setting|Group ...$items): SettingCollection
    {
        return SettingCollection::fromItems(...$items);
    }

    /**
     * Flush the in-memory setting cache.
     * Call this between requests in long-running processes (Octane, queue workers)
     * to prevent stale values from persisting across requests.
     */
    public function flush(): void
    {
        $this->repository->flush();
    }
}
