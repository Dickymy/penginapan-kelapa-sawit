<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNearbyPlaceRequest;
use App\Http\Requests\UpdateNearbyPlaceRequest;
use App\Models\NearbyPlace;
use App\Services\ImageUploadService;

class NearbyPlaceController extends Controller
{
    public function index()
    {
        $places = NearbyPlace::orderBy('sort_order')->orderBy('id')->paginate(16);
        $totalCount = NearbyPlace::count();
        $activeCount = NearbyPlace::where('is_active', true)->count();
        $inactiveCount = NearbyPlace::where('is_active', false)->count();
        $categories = NearbyPlace::select('category')->distinct()->whereNotNull('category')->pluck('category');

        return view('admin.nearby-places.index', compact('places', 'totalCount', 'activeCount', 'inactiveCount', 'categories'));
    }

    public function create()
    {
        return view('admin.nearby-places.create');
    }

    public function store(StoreNearbyPlaceRequest $request, ImageUploadService $imageUploadService)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            try {
                $data['image'] = $imageUploadService->upload($request->file('image'), 'nearby-places');
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
        } elseif ($request->filled('image')) {
            $data['image'] = $request->input('image');
        }

        NearbyPlace::create($data);

        return redirect()->route('admin.nearby-places.index')->with('success', 'Data produk / foto Toko Sembako berhasil ditambahkan.');
    }

    public function show(NearbyPlace $nearbyPlace)
    {
        return view('admin.nearby-places.show', compact('nearbyPlace'));
    }

    public function edit(NearbyPlace $nearbyPlace)
    {
        return view('admin.nearby-places.edit', compact('nearbyPlace'));
    }

    public function update(UpdateNearbyPlaceRequest $request, NearbyPlace $nearbyPlace, ImageUploadService $imageUploadService)
    {
        $data = $request->validated();
        $oldImage = $nearbyPlace->image;
        $hasNewImage = false;

        if ($request->hasFile('image')) {
            try {
                $data['image'] = $imageUploadService->upload($request->file('image'), 'nearby-places');
                $hasNewImage = true;
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
        } elseif ($request->filled('image')) {
            $data['image'] = $request->input('image');
            $hasNewImage = ($data['image'] !== $oldImage);
        }

        $nearbyPlace->update($data);

        if ($hasNewImage && $oldImage && ! str_starts_with($oldImage, 'http')) {
            $imageUploadService->delete($oldImage);
        }

        return redirect()->route('admin.nearby-places.index')->with('success', 'Data produk / foto Toko Sembako berhasil diperbarui.');
    }

    public function destroy(NearbyPlace $nearbyPlace, ImageUploadService $imageUploadService)
    {
        $oldImage = $nearbyPlace->image;
        $nearbyPlace->delete();

        if ($oldImage && ! str_starts_with($oldImage, 'http')) {
            $imageUploadService->delete($oldImage);
        }

        return redirect()->route('admin.nearby-places.index')->with('success', 'Data produk / foto Toko Sembako berhasil dihapus.');
    }
}
