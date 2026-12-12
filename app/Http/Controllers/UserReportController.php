<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use App\Services\SmartMatchService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserReportController extends Controller
{
    public function index(Request $request): View
    {
        $reports = $request->user()
            ->reports()
            ->with('category')
            ->withCount('claims')
            ->when($request->filled('type'), function ($query) use ($request): void {
                $query->whereRaw('LOWER(type) = ?', [strtolower($request->string('type')->toString())]);
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('user.reports.index', compact('reports'));
    }

    public function edit(Request $request, Report $report): View|RedirectResponse
    {
        $this->authorizeOwnership($request, $report);

        if ($this->isLockedStatus($report)) {
            return redirect()
                ->route('user.reports.index')
                ->withErrors(['report' => 'Laporan yang sudah selesai atau ditutup tidak dapat diubah lagi.']);
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->orWhere('id', $report->category_id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rawPrivate = DB::table('reports')
            ->where('id', $report->id)
            ->select(['private_location_details', 'private_identification_details'])
            ->first();

        $privateLocation = $this->readEncryptedOrPlain(
            fn () => $report->private_location_details,
            $rawPrivate?->private_location_details,
        );
        $privateIdentification = $this->readEncryptedOrPlain(
            fn () => $report->private_identification_details,
            $rawPrivate?->private_identification_details,
        );

        return view('user.reports.edit', compact(
            'report',
            'categories',
            'privateLocation',
            'privateIdentification',
        ));
    }

    public function update(Request $request, Report $report, SmartMatchService $smartMatch): RedirectResponse
    {
        $this->authorizeOwnership($request, $report);

        if ($this->isLockedStatus($report)) {
            return redirect()
                ->route('user.reports.index')
                ->withErrors(['report' => 'Laporan yang sudah selesai atau ditutup tidak dapat diubah lagi.']);
        }

        $isFound = $report->type === ReportType::FOUND;

        $rules = [
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string'],
            'color' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_at' => ['nullable', 'date'],
            'location_area' => ['required', 'string', 'max:255'],
        ];

        if ($isFound) {
            $rules['private_location_details'] = ['nullable', 'string'];
            $rules['private_identification_details'] = ['nullable', 'string'];
        } else {
            $rules['additional_info'] = ['nullable', 'string', 'max:1000'];
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            if ($report->photo) {
                Storage::disk('public')->delete($report->photo);
            }
            $directory = $isFound ? 'found-items' : 'lost-items';
            $report->photo = $request->file('photo')->store($directory, 'public');
        }

        $report->category_id = $validated['category_id'];
        $report->title = $validated['title'];
        $report->description = $validated['description'];
        $report->color = filled($validated['color'] ?? null) ? trim($validated['color']) : null;
        $report->location_area = $validated['location_area'];
        $report->event_at = $validated['event_at'] ?? null;
        $report->latitude = $validated['latitude'] ?? null;
        $report->longitude = $validated['longitude'] ?? null;

        if ($isFound) {
            $report->private_location_details = $validated['private_location_details'] ?? null;
            $report->private_identification_details = $validated['private_identification_details'] ?? null;
        } else {
            $report->additional_info = $validated['additional_info'] ?? null;
        }

        $report->save();

        if ($report->status === ReportStatus::PUBLISHED) {
            $smartMatch->matchForReport($report);
        }

        return redirect()
            ->route('user.reports.index')
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    public function destroy(Request $request, Report $report, SmartMatchService $smartMatch): RedirectResponse
    {
        $this->authorizeOwnership($request, $report);

        $smartMatch->expireForReport($report);
        $report->delete();

        return redirect()
            ->route('user.reports.index')
            ->with('success', 'Laporan berhasil dihapus.');
    }

    private function authorizeOwnership(Request $request, Report $report): void
    {
        if ((int) $report->user_id !== (int) $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola laporan milik pengguna lain.');
        }
    }

    private function isLockedStatus(Report $report): bool
    {
        return in_array($report->status, [ReportStatus::RESOLVED, ReportStatus::CLOSED], true);
    }

    private function readEncryptedOrPlain(callable $accessor, ?string $fallback): ?string
    {
        try {
            return $accessor();
        } catch (DecryptException) {
            return $fallback;
        }
    }
}
