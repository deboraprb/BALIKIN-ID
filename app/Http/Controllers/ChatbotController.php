<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotController extends Controller
{
    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'previousInteractionId' => ['nullable', 'string', 'max:255'],
        ]);

        $message = trim($validated['message']);
        if ($message === '') {
            return response()->json([
                'error' => 'Pesan tidak boleh kosong.',
            ], 400);
        }

        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            return response()->json([
                'error' => 'Chatbot belum dikonfigurasi. Pastikan GEMINI_API_KEY sudah diisi di file .env.',
            ], 503);
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $apiVersion = trim((string) config('services.gemini.api_version', 'v1'), '/');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com'), '/');
        $endpoint = "{$baseUrl}/{$apiVersion}/interactions";

        /** @var array<int, array<string, mixed>> $collectedReports */
        $collectedReports = [];
        $input = $message;
        $currentPrevId = $validated['previousInteractionId'] ?? null;
        $interaction = [];

        try {
            for ($round = 0; $round < 5; $round++) {
                $payload = [
                    'model' => $model,
                    'system_instruction' => $this->systemInstruction(),
                    'input' => $input,
                    'tools' => $this->toolDefinitions(),
                ];

                if (is_string($currentPrevId) && $currentPrevId !== '') {
                    $payload['previous_interaction_id'] = $currentPrevId;
                }

                $http = Http::timeout(30)
                    ->acceptJson()
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ]);

                $caBundle = $this->resolveCaBundle();
                if ($caBundle !== null) {
                    $http = $http->withOptions(['verify' => $caBundle]);
                }

                $response = $http->post($endpoint, $payload);

                if ($response->failed()) {
                    Log::error('Gemini chatbot API request failed.', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);

                    return response()->json([
                        'error' => 'Maaf, sistem sedang sibuk.',
                    ], 502);
                }

                $decoded = $response->json();
                $interaction = is_array($decoded) ? $decoded : [];

                $calls = $this->extractFunctionCalls($interaction);
                if ($calls === []) {
                    break;
                }

                $functionResults = [];
                foreach ($calls as $call) {
                    $callName = (string) ($call['name'] ?? '');
                    $callId = (string) ($call['id'] ?? '');
                    $parsedArgs = $this->parseArguments($call['arguments'] ?? []);
                    $resultData = $this->executeTool($callName, $parsedArgs, $collectedReports);

                    $functionResults[] = [
                        'type' => 'function_result',
                        'name' => $callName,
                        'call_id' => $callId,
                        'result' => [
                            [
                                'type' => 'text',
                                'text' => (string) json_encode($resultData, JSON_UNESCAPED_UNICODE),
                            ],
                        ],
                    ];
                }

                $input = $functionResults;
                $currentPrevId = is_string($interaction['id'] ?? null) ? $interaction['id'] : $currentPrevId;
            }
        } catch (Throwable $exception) {
            Log::error('Error Gemini/Chatbot controller.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'error' => 'Maaf, sistem sedang sibuk.',
            ], 500);
        }

        $replyText = $this->extractReplyText($interaction);
        $cards = $this->selectCards($replyText, $collectedReports);

        return response()->json([
            'reply' => $replyText,
            'interactionId' => $interaction['id'] ?? null,
            'cards' => $cards,
        ]);
    }

    private function systemInstruction(): string
    {
        $foundUrl = route('found.index');
        $lostUrl = route('lost.index');
        $searchUrl = route('search.index');

        return <<<PROMPT
Kamu adalah asisten virtual resmi website BALIKIN-ID (platform Lost & Found / Barang Hilang & Temuan).
Jawablah dengan ramah, singkat, jelas, dan dalam Bahasa Indonesia.

Panduan Sistem BALIKIN-ID untuk Pengguna:
- Daftar Barang Ditemukan: {$foundUrl}
- Daftar Barang Hilang: {$lostUrl}
- Pencarian: {$searchUrl}
- Untuk melapor barang hilang (/lost-items/create), melapor barang temuan (/found-items/create), atau mengajukan klaim barang, pengguna harus login terlebih dahulu lalu membuka halaman detail barangnya.

Aturan Penting & Privasi:
1. Kamu hanya bersifat READ-ONLY (tidak bisa mengubah, menambah, atau menghapus data di sistem).
2. Selalu gunakan tool database untuk mencari data nyata di database. Jangan pernah mengarang data barang.
3. Saat menyebut barang dari database, SELALU cantumkan ID-nya dengan format #ID (contoh: #12) agar kartu gambar & tombol link ke halaman barang tersebut muncul otomatis untuk pengguna.
4. ATURAN PRIVASI KETAT: Kamu TIDAK MEMILIKI akses dan TIDAK BOLEH memberikan data pribadi siapa pun (email, nomor HP, nama/username pelapor, detail lokasi privat, ciri identifikasi rahasia, bukti kepemilikan, klaim user lain, atau log admin). Jika pengguna menanyakan data pribadi pemilik/penemu barang, jelaskan dengan sopan bahwa demi privasi, informasi tersebut dirahasiakan dan pengguna dapat menekan tombol "Lihat Barang" untuk melihat halaman barang atau mengajukan klaim resmi di website.
PROMPT;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function toolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'name' => 'get_public_overview',
                'description' => 'Mengambil daftar kategori aktif dan jumlah statistik laporan barang hilang/temuan publik.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'search_reports',
                'description' => 'Mencari laporan publik barang hilang (lost) atau ditemukan (found) berdasarkan kata kunci, tipe, kategori, lokasi, atau status.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'keyword' => ['type' => 'string', 'description' => 'Kata kunci judul, deskripsi, warna, info tambahan, atau lokasi.'],
                        'type' => ['type' => 'string', 'description' => "Tipe laporan: 'lost' atau 'found'."],
                        'category' => ['type' => 'string', 'description' => 'Nama atau slug kategori.'],
                        'location' => ['type' => 'string', 'description' => 'Area lokasi barang.'],
                        'status' => ['type' => 'string', 'description' => 'Status laporan.'],
                        'limit' => ['type' => 'integer', 'description' => 'Jumlah maksimal hasil (default 6, maks 15).'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_report_detail',
                'description' => 'Mengambil detail publik satu laporan berdasarkan ID (tanpa data pribadi pelapor).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'report_id' => ['type' => 'integer', 'description' => 'ID laporan.'],
                    ],
                    'required' => ['report_id'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<int, array<string, mixed>>  $collectedReports
     * @return array<string, mixed>
     */
    private function executeTool(string $name, array $args, array &$collectedReports): array
    {
        try {
            return match ($name) {
                'get_public_overview' => $this->getPublicOverview(),
                'search_reports' => $this->searchReports($args, $collectedReports),
                'get_report_detail' => $this->getReportDetail($args, $collectedReports),
                default => ['error' => "Tool {$name} tidak ditemukan"],
            };
        } catch (Throwable $exception) {
            Log::error("DB Error di chatbot tool {$name}.", [
                'message' => $exception->getMessage(),
            ]);

            return ['error' => 'Gagal membaca database.'];
        }
    }

    /**
     * @return array{categories: array<int, array<string, mixed>>, reportStats: array<int, array<string, mixed>>}
     */
    private function getPublicOverview(): array
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description'])
            ->toArray();

        $reportStats = Report::query()
            ->where('status', '!=', ReportStatus::DRAFT->value)
            ->selectRaw('type, status, COUNT(*) AS total')
            ->groupBy('type', 'status')
            ->get()
            ->map(function (Report $row): array {
                return [
                    'type' => $this->normalizeType($row->type),
                    'status' => $row->status instanceof ReportStatus ? $row->status->value : (string) $row->status,
                    'total' => (int) $row->getAttribute('total'),
                ];
            })
            ->all();

        return [
            'categories' => $categories,
            'reportStats' => $reportStats,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<int, array<string, mixed>>  $collectedReports
     * @return array{total_found: int, reports: array<int, array<string, mixed>>}
     */
    private function searchReports(array $args, array &$collectedReports): array
    {
        $query = Report::query()
            ->with('category:id,name,slug')
            ->select([
                'id',
                'category_id',
                'type',
                'title',
                'description',
                'color',
                'additional_info',
                'location_area',
                'event_at',
                'status',
                'photo',
                'published_at',
                'created_at',
            ])
            ->where('status', '!=', ReportStatus::DRAFT->value);

        if (is_string($args['status'] ?? null) && trim($args['status']) !== '') {
            $query->where('status', strtolower(trim($args['status'])));
        }

        if (is_string($args['type'] ?? null) && trim($args['type']) !== '') {
            $query->whereRaw('LOWER(type) = ?', [strtolower(trim($args['type']))]);
        }

        if (is_string($args['category'] ?? null) && trim($args['category']) !== '') {
            $categoryLike = '%'.trim($args['category']).'%';
            $query->whereHas('category', function (Builder $categoryQuery) use ($categoryLike): void {
                $categoryQuery->where('name', 'like', $categoryLike)
                    ->orWhere('slug', 'like', $categoryLike);
            });
        }

        if (is_string($args['location'] ?? null) && trim($args['location']) !== '') {
            $query->where('location_area', 'like', '%'.trim($args['location']).'%');
        }

        if (is_string($args['keyword'] ?? null) && trim($args['keyword']) !== '') {
            $keywordLike = '%'.trim($args['keyword']).'%';
            $query->where(function (Builder $sub) use ($keywordLike): void {
                $sub->where('title', 'like', $keywordLike)
                    ->orWhere('description', 'like', $keywordLike)
                    ->orWhere('color', 'like', $keywordLike)
                    ->orWhere('additional_info', 'like', $keywordLike)
                    ->orWhere('location_area', 'like', $keywordLike)
                    ->orWhereHas('category', function (Builder $categoryQuery) use ($keywordLike): void {
                        $categoryQuery->where('name', 'like', $keywordLike);
                    });
            });
        }

        $requestedLimit = (int) ($args['limit'] ?? 6);
        $safeLimit = min(max($requestedLimit > 0 ? $requestedLimit : 6, 1), 15);

        $reports = $query->orderByDesc('created_at')
            ->limit($safeLimit)
            ->get()
            ->map(function (Report $report) use (&$collectedReports): array {
                $formatted = $this->formatPublicReport($report);
                $collectedReports[$report->id] = $formatted;

                return $formatted;
            })
            ->all();

        return [
            'total_found' => count($reports),
            'reports' => $reports,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<int, array<string, mixed>>  $collectedReports
     * @return array<string, mixed>
     */
    private function getReportDetail(array $args, array &$collectedReports): array
    {
        $id = (int) ($args['report_id'] ?? 0);
        if ($id <= 0) {
            return ['error' => 'report_id tidak valid'];
        }

        $report = Report::query()
            ->with('category:id,name,slug')
            ->select([
                'id',
                'category_id',
                'type',
                'title',
                'description',
                'color',
                'additional_info',
                'location_area',
                'event_at',
                'status',
                'photo',
                'published_at',
                'created_at',
            ])
            ->where('status', '!=', ReportStatus::DRAFT->value)
            ->find($id);

        if ($report === null) {
            return ['error' => "Laporan ID {$id} tidak ditemukan."];
        }

        $formatted = $this->formatPublicReport($report);
        $collectedReports[$report->id] = $formatted;

        return ['report' => $formatted];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPublicReport(Report $report): array
    {
        $type = $this->normalizeType($report->type);

        return [
            'id' => $report->id,
            'type' => $type,
            'title' => $report->title,
            'description' => $report->description,
            'color' => $report->color,
            'additional_info' => $report->additional_info,
            'location_area' => $report->location_area,
            'event_at' => $report->event_at?->toIso8601String(),
            'status' => $report->status instanceof ReportStatus ? $report->status->value : (string) $report->status,
            'photo' => $report->photo,
            'published_at' => $report->published_at?->toIso8601String(),
            'created_at' => $report->created_at?->toIso8601String(),
            'category_name' => $report->category?->name,
            'url' => $this->buildReportUrl($report->id, $type),
            'photo_url' => $this->buildPhotoUrl($report->photo),
        ];
    }

    private function normalizeType(mixed $type): string
    {
        if ($type instanceof ReportType) {
            return strtolower($type->value);
        }

        return strtolower(trim((string) $type));
    }

    private function buildReportUrl(int $id, string $type): string
    {
        if ($type === 'found') {
            return route('found.show', ['id' => $id]);
        }

        if ($type === 'lost') {
            return route('lost.show', ['id' => $id]);
        }

        return route('search.index');
    }

    private function buildPhotoUrl(?string $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        $clean = str_replace('\\', '/', trim($photo));
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $clean) === 1) {
            return $clean;
        }

        $noSlash = ltrim($clean, '/');
        if (is_file(public_path($noSlash))) {
            return asset($noSlash);
        }

        if (is_file(public_path('storage/'.$noSlash))) {
            return asset('storage/'.$noSlash);
        }

        return asset('storage/'.$noSlash);
    }

    /**
     * @param  array<string, mixed>  $interaction
     * @return array<int, array<string, mixed>>
     */
    private function extractFunctionCalls(array $interaction): array
    {
        $items = $this->latestTurnItems($interaction);

        return array_values(array_filter(
            $items,
            static fn (mixed $item): bool => is_array($item) && ($item['type'] ?? null) === 'function_call'
        ));
    }

    /**
     * @param  array<string, mixed>  $interaction
     */
    private function extractReplyText(array $interaction): string
    {
        $outputText = $interaction['output_text'] ?? null;
        if (is_string($outputText) && trim($outputText) !== '') {
            return trim($outputText);
        }

        $items = $this->latestTurnItems($interaction);
        $textParts = [];

        foreach ($items as $item) {
            if (is_array($item) && ($item['type'] ?? null) === 'text' && is_string($item['text'] ?? null)) {
                $textParts[] = $item['text'];
            }
        }

        $reply = trim(implode("\n", $textParts));

        return $reply !== '' ? $reply : 'Maaf, saya tidak dapat memproses jawaban saat ini.';
    }

    /**
     * @param  array<string, mixed>  $interaction
     * @return array<int, array<string, mixed>>
     */
    private function latestTurnItems(array $interaction): array
    {
        $rawList = [];
        if (is_array($interaction['steps'] ?? null) && $interaction['steps'] !== []) {
            $rawList = $interaction['steps'];
        } elseif (is_array($interaction['outputs'] ?? null)) {
            $rawList = $interaction['outputs'];
        }

        $turnSlice = [];
        for ($i = count($rawList) - 1; $i >= 0; $i--) {
            $entry = $rawList[$i];
            if (! is_array($entry)) {
                continue;
            }

            if (($entry['type'] ?? null) === 'user_input') {
                break;
            }

            $turnSlice[] = $entry;
        }

        $turnSlice = array_reverse($turnSlice);
        $flattened = [];

        foreach ($turnSlice as $entry) {
            if (($entry['type'] ?? null) === 'model_output' && is_array($entry['content'] ?? null)) {
                foreach ($entry['content'] as $contentItem) {
                    if (is_array($contentItem)) {
                        $flattened[] = $contentItem;
                    }
                }
            } else {
                $flattened[] = $entry;
            }
        }

        return $flattened;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseArguments(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $collectedReports
     * @return array<int, array<string, mixed>>
     */
    private function selectCards(string $replyText, array $collectedReports): array
    {
        $selected = [];
        $seenIds = [];

        if (preg_match_all('/(?:#|\bID\s*)(\d+)\b/i', $replyText, $matches) > 0) {
            foreach ($matches[1] as $rawId) {
                $id = (int) $rawId;
                if (isset($collectedReports[$id]) && ! isset($seenIds[$id])) {
                    $selected[] = $collectedReports[$id];
                    $seenIds[$id] = true;
                }
            }
        }

        if ($selected === [] && $collectedReports !== []) {
            $selected = array_slice(array_values($collectedReports), 0, 4);
        }

        return array_map(
            static fn (array $report): array => [
                'id' => $report['id'],
                'type' => $report['type'],
                'status' => $report['status'],
                'title' => $report['title'],
                'color' => $report['color'],
                'location_area' => $report['location_area'],
                'category_name' => $report['category_name'],
                'photo_url' => $report['photo_url'],
                'url' => $report['url'],
            ],
            array_slice($selected, 0, 5)
        );
    }

    private function resolveCaBundle(): ?string
    {
        $configured = config('services.gemini.ca_bundle');
        if (is_string($configured) && trim($configured) !== '' && is_file(trim($configured))) {
            return trim($configured);
        }

        $curlCaInfo = ini_get('curl.cainfo');
        if (is_string($curlCaInfo) && trim($curlCaInfo) !== '' && is_file(trim($curlCaInfo))) {
            return null;
        }

        $opensslCaFile = ini_get('openssl.cafile');
        if (is_string($opensslCaFile) && trim($opensslCaFile) !== '' && is_file(trim($opensslCaFile))) {
            return null;
        }

        if (function_exists('openssl_get_cert_locations')) {
            $defaultCertFile = openssl_get_cert_locations()['default_cert_file'] ?? null;
            if (is_string($defaultCertFile) && $defaultCertFile !== '' && is_file($defaultCertFile)) {
                return null;
            }
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        $candidates = [
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
            'C:\\xampp\\perl\\vendor\\lib\\Mozilla\\CA\\cacert.pem',
            'C:\\laragon\\etc\\ssl\\cacert.pem',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
