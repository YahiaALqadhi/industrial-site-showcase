<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceStoreRequest;
use App\Http\Requests\Admin\ServiceUpdateRequest;
use App\Models\Service;
use App\Services\MediaTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminServiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Service::class);

        $query = Service::query();

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $isActive = $request->query('is_active');
        if ($isActive !== null && $isActive !== '') {
            $query->where('is_active', (bool) $isActive);
        }

        $services = $query
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.services.index', compact('services', 'search', 'isActive'));
    }

    public function create()
    {
        $this->authorize('create', Service::class);

        return view('admin.services.create');
    }

    public function store(ServiceStoreRequest $request)
    {
        $service = $this->saveService($request, new Service);

        return redirect()->route('admin.services.edit', $service)->with('success', 'Service created successfully.');
    }

    public function edit(Service $service)
    {
        $this->authorize('update', $service);

        return view('admin.services.edit', compact('service'));
    }

    public function update(ServiceUpdateRequest $request, Service $service)
    {
        $this->saveService($request, $service);

        return redirect()->route('admin.services.edit', $service)->with('success', 'Service updated successfully.');
    }

    private function saveService(ServiceStoreRequest|ServiceUpdateRequest $request, Service $service): Service
    {
        return (new MediaTransaction)->run(function (MediaTransaction $media) use ($request, $service) {
            if ($service->exists) {
                $service = Service::query()->whereKey($service->id)->lockForUpdate()->firstOrFail();
            }
            $data = $request->safe()->except('image');
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['title']);
            }
            if ($request->hasFile('image')) {
                $data['image'] = $media->store($request->file('image'), 'services');
                $media->deleteAfterCommit($service->image);
            }
            $data['is_active'] = (bool) ($data['is_active'] ?? false);
            $service->fill($data)->save();

            return $service;
        });
    }

    public function destroy(Service $service)
    {
        $this->authorize('delete', $service);
        (new MediaTransaction)->run(function (MediaTransaction $media) use ($service) {
            $service = Service::query()->whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($service->inquiries()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'delete' => 'Cannot delete service: it has associated inquiries.',
                ]);
            }
            $media->deleteAfterCommit($service->image);
            $service->delete();
        });

        return redirect()->route('admin.services.index')->with('success', 'Service deleted successfully.');
    }

    public function show(Service $service)
    {
        $this->authorize('view', $service);

        return redirect()->route('admin.services.edit', $service);
    }
}
