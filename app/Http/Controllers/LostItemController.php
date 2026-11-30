<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LostItemController extends Controller
{
    private const CATEGORY_LABELS = [
        'electronics' => 'Elektronik',
        'elektronik' => 'Elektronik',
        'bags & wallets' => 'Tas dan Dompet',
        'tas dan dompet' => 'Tas dan Dompet',
        'documents' => 'Dokumen',
        'dokumen' => 'Dokumen',
        'keys' => 'Kunci',
        'kunci' => 'Kunci',
        'clothing & accessories' => 'Pakaian dan Aksesori',
        'pakaian dan aksesori' => 'Pakaian dan Aksesori',
        'other' => 'Lainnya',
        'lainnya' => 'Lainnya',
    ];

    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $this->addCategoryLabels($categories);

        $query = Report::query()
            ->with('category:id,name,slug')
            ->where('type', ReportType::LOST)
            ->where('status', ReportStatus::PUBLISHED);

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('location')) {
            $query->where('location_area', 'like', '%'.$request->input('location').'%');
        }

        $reports = $query
            ->latest()
            ->get([
                'id',
                'category_id',
                'title',
                'description',
                'event_at',
                'location_area',
                'status',
                'published_at',
            ]);
        $reports->each(function (Report $report): void {
            if ($report->category) {
                $report->category->setAttribute(
                    'display_name',
                    $this->categoryDisplayName($report->category)
                );
            }
        });

        return view('lost.index', compact('categories', 'reports'));
    }

    public function create(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $this->addCategoryLabels($categories);

        return view('lost.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'location_area' => ['required', 'string', 'max:255'],
            'event_at' => ['nullable', 'date'],
            'description' => ['required', 'string'],
            'private_identification_details' => ['nullable', 'string'],
        ], [
            'title.required' => 'Nama atau judul barang wajib diisi.',
            'title.string' => 'Nama atau judul barang harus berupa teks.',
            'title.max' => 'Nama atau judul barang maksimal 160 karakter.',
            'category_id.required' => 'Silakan pilih kategori barang.',
            'category_id.integer' => 'Kategori barang yang dipilih tidak valid.',
            'category_id.exists' => 'Kategori tidak tersedia. Silakan pilih kategori lain.',
            'location_area.required' => 'Lokasi kehilangan wajib diisi.',
            'location_area.string' => 'Lokasi kehilangan harus berupa teks.',
            'location_area.max' => 'Lokasi kehilangan maksimal 255 karakter.',
            'event_at.date' => 'Waktu kehilangan tidak valid.',
            'description.required' => 'Deskripsi umum barang wajib diisi.',
            'description.string' => 'Deskripsi umum barang harus berupa teks.',
            'private_identification_details.string' => 'Detail rahasia harus berupa teks.',
        ], [
            'title' => 'nama atau judul barang',
            'category_id' => 'kategori',
            'location_area' => 'lokasi kehilangan',
            'event_at' => 'waktu kehilangan',
            'description' => 'deskripsi umum barang',
            'private_identification_details' => 'ciri khusus atau bukti kepemilikan',
        ]);

        $report = new Report;
        $report->user_id = $request->user()?->getKey();
        $report->category_id = $validated['category_id'];
        $report->type = ReportType::LOST;
        $report->title = $validated['title'];
        $report->location_area = $validated['location_area'];
        $report->event_at = $validated['event_at'] ?? null;
        $report->description = $validated['description'];
        $report->private_identification_details = $validated['private_identification_details'] ?? null;
        $report->status = ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        return redirect()
            ->route('lost.index')
            ->with('success', 'Laporan barang hilang berhasil disimpan.');
    }

    private function addCategoryLabels(Collection $categories): void
    {
        $categories->each(function (Category $category): void {
            $category->setAttribute('display_name', $this->categoryDisplayName($category));
        });
    }

    private function categoryDisplayName(Category $category): string
    {
        return self::CATEGORY_LABELS[strtolower(trim($category->name))] ?? 'Lainnya';
    }
}
