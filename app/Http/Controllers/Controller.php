<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** @var array<int, list<int>> */
    private array $assignedEntityIdsByUser = [];

    /**
     * Return the entities assigned to the authenticated user.
     *
     * @return list<int>
     */
    protected function assignedEntityIds(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        if (isset($this->assignedEntityIdsByUser[$user->getKey()])) {
            return $this->assignedEntityIdsByUser[$user->getKey()];
        }

        return $this->assignedEntityIdsByUser[$user->getKey()] = $user->entities()
            ->pluck('entities.id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    protected function authorizeEntityId(int|string|null $entityId): void
    {
        abort_unless(
            $entityId !== null && in_array((int) $entityId, $this->assignedEntityIds(), true),
            403,
        );
    }
}
