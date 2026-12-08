<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddonController extends Controller
{
    public function index()
    {
        $addons = Addon::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.addons.index', compact('addons'));
    }

    public function create()
    {
        return view('admin.addons.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'type' => 'required|in:quantity,single',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        Addon::create($validated);

        return redirect()->route('admin.addons.index')->with('success', 'Layanan tambahan berhasil ditambahkan.');
    }

    public function edit(Addon $addon)
    {
        return view('admin.addons.edit', compact('addon'));
    }

    public function update(Request $request, Addon $addon)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'type' => 'required|in:quantity,single',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $addon->update($validated);

        return redirect()->route('admin.addons.index')->with('success', 'Layanan tambahan berhasil diperbarui.');
    }

    public function destroy(Addon $addon)
    {
        // Protect historical booking_addons snapshots (FK has cascadeOnDelete)
        $isUsedInBookings = DB::table('booking_addons')->where('addon_id', $addon->id)->exists();
        if ($isUsedInBookings) {
            $addon->update(['is_active' => false]);

            return redirect()->route('admin.addons.index')
                ->with('warning', 'Layanan ini sudah tercatat pada histori booking sehingga dinonaktifkan (tidak dihapus permanen demi menjaga data invoice).');
        }

        $addon->delete();

        return redirect()->route('admin.addons.index')->with('success', 'Layanan tambahan berhasil dihapus.');
    }
}
