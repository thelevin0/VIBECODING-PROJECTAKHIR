<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreServiceUnitRequest;
use App\Http\Requests\Admin\UpdateServiceUnitRequest;
use App\Models\ServiceUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceUnitController extends Controller
{
    public function index(): View
    {
        return view('admin.service-units.index', [
            'units' => ServiceUnit::withCount(['tickets', 'users'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.service-units.create');
    }

    public function store(StoreServiceUnitRequest $request): RedirectResponse
    {
        ServiceUnit::create($request->validated());

        return redirect()->route('admin.service-units.index')
            ->with('success', 'Unit layanan berhasil ditambahkan.');
    }

    public function edit(ServiceUnit $serviceUnit): View
    {
        return view('admin.service-units.edit', ['unit' => $serviceUnit]);
    }

    public function update(UpdateServiceUnitRequest $request, ServiceUnit $serviceUnit): RedirectResponse
    {
        $serviceUnit->update($request->validated());

        return redirect()->route('admin.service-units.index')
            ->with('success', 'Unit layanan berhasil diperbarui.');
    }

    public function destroy(ServiceUnit $serviceUnit): RedirectResponse
    {
        if ($serviceUnit->tickets()->exists()) {
            return back()->with('error', 'Unit tidak dapat dihapus karena masih digunakan oleh laporan.');
        }

        if ($serviceUnit->users()->exists()) {
            return back()->with('error', 'Unit tidak dapat dihapus karena masih memiliki petugas.');
        }

        $serviceUnit->delete();

        return redirect()->route('admin.service-units.index')
            ->with('success', 'Unit layanan berhasil dihapus.');
    }
}
