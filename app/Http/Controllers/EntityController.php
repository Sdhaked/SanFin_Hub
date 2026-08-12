<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEntityRequest;
use App\Http\Requests\UpdateEntityRequest;
use App\Models\Entity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EntityController extends Controller
{
    public function index(): View
    {
        $entities = request()->user()->entities()
            ->withCount(['accounts', 'transactions'])
            ->orderBy('entities.id')
            ->get();

        return view('entities.index', compact('entities'));
    }

    public function create(): View
    {
        return view('entities.create');
    }

    public function store(StoreEntityRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('logo');
        $data['type'] = 'business';
        $logoPath = null;

        if ($request->hasFile('logo')) {
            $logoPath = $this->storeLogo($request->file('logo'));
            $data['logo_path'] = $logoPath;
        }

        try {
            $entity = DB::transaction(function () use ($data, $request): Entity {
                $entity = Entity::query()->create($data);

                $entity->users()->attach($request->user()->getKey(), [
                    'role' => 'owner',
                ]);

                $entity->accounts()->create([
                    'name' => $entity->name.' Income',
                    'code' => 'INCOME',
                    'type' => 'income',
                    'category' => 'Sales',
                    'description' => 'Default income account for '.$entity->name.'.',
                    'is_system' => true,
                    'is_active' => true,
                ]);

                return $entity;
            });
        } catch (Throwable $exception) {
            $this->deleteManagedLogo($logoPath);

            throw $exception;
        }

        return redirect()->route('entities.index')->with(
            'success',
            $entity->name.' company and its default income account were created successfully.',
        );
    }

    public function edit(Entity $entity): View
    {
        $this->ensureAccess($entity);

        return view('entities.edit', compact('entity'));
    }

    public function update(UpdateEntityRequest $request, Entity $entity): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'remove_logo']);
        $oldLogo = $entity->logo_path;
        $newLogo = null;

        if ($request->hasFile('logo')) {
            $newLogo = $this->storeLogo($request->file('logo'));
            $data['logo_path'] = $newLogo;
        } elseif ($request->boolean('remove_logo')) {
            $data['logo_path'] = null;
        }

        try {
            $entity->fill($data)->saveOrFail();
        } catch (Throwable $exception) {
            $this->deleteManagedLogo($newLogo);

            throw $exception;
        }

        if ($oldLogo && $oldLogo !== $entity->logo_path) {
            $this->deleteManagedLogo($oldLogo);
        }

        return redirect()->route('entities.index')->with('success', $entity->name.' settings updated successfully.');
    }

    private function ensureAccess(Entity $entity): void
    {
        abort_unless(
            request()->user()->entities()->whereKey($entity->getKey())->exists(),
            403,
        );
    }

    private function storeLogo(UploadedFile $logo): string
    {
        $path = $logo->store('entity-logos', 'public');

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'logo' => 'The logo could not be stored. Please try again.',
            ]);
        }

        return $path;
    }

    private function deleteManagedLogo(?string $path): void
    {
        if ($path && str_starts_with(str_replace('\\', '/', $path), 'entity-logos/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
