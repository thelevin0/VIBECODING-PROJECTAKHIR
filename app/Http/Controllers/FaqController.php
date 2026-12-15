<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\ServiceUnit;
use Illuminate\View\View;

class FaqController extends Controller
{
    /**
     * Halaman publik hanya menampilkan FAQ yang dipublikasikan.
     */
    public function index(): View
    {
        $faqs = Faq::query()
            ->where('is_published', true)
            ->with('serviceUnit')
            ->when(request('service_unit_id'), fn ($query, $value) => $query->where('service_unit_id', $value))
            ->latest()
            ->get();

        $units = ServiceUnit::whereHas('faqs', fn ($query) => $query->where('is_published', true))
            ->orderBy('name')
            ->get();

        return view('faq.index', [
            'faqs' => $faqs,
            'units' => $units,
        ]);
    }
}
