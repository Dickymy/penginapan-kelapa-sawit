<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Http\Requests\Admin\UpdateFacilityRequest;
use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(): View
    {
        $facilities = Facility::withCount('roomTypes')->ordered()->get();

        return view('admin.facilities.index', compact('facilities'));
    }

    public function create(): View
    {
        return view('admin.facilities.create');
    }

    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->resolveUniqueSlug($data['slug'] ?? null, $data['name']);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        Facility::create($data);

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function edit(Facility $facility): View
    {
        return view('admin.facilities.edit', compact('facility'));
    }

    public function update(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->resolveUniqueSlug($data['slug'] ?? null, $data['name'], $facility->id);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $facility->is_active;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $facility->update($data);

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        if ($facility->roomTypes()->count() > 0) {
            return back()->with('error', 'Fasilitas tidak dapat dihapus karena masih digunakan oleh tipe kamar.');
        }

        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas berhasil dihapus.');
    }

    private function resolveUniqueSlug(?string $customSlug, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug(filled($customSlug) ? $customSlug : $name) ?: 'fasilitas';
        $slug = $base;
        $counter = 2;

        while (
            Facility::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
