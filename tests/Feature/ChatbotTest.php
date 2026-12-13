<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    private function makeReport(User $user, Category $category, ReportType $type, array $attributes = []): Report
    {
        $report = new Report;
        $report->user_id = $user->id;
        $report->category_id = $category->id;
        $report->type = $type;
        $report->title = $attributes['title'] ?? 'Dompet Kulit';
        $report->description = $attributes['description'] ?? 'Dompet kulit warna cokelat.';
        $report->color = $attributes['color'] ?? 'Cokelat';
        $report->additional_info = $attributes['additional_info'] ?? null;
        $report->location_area = $attributes['location_area'] ?? 'Perpustakaan';
        $report->private_location_details = $attributes['private_location_details'] ?? 'Loker rahasia 99';
        $report->private_identification_details = $attributes['private_identification_details'] ?? 'Nomor KTP rahasia 123456';
        $report->event_at = $attributes['event_at'] ?? now();
        $report->status = $attributes['status'] ?? ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        return $report;
    }

    public function test_chatbot_widget_is_embedded_on_public_layouts_and_excluded_from_admin_layout(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('js/chatbot-widget.js', false)
            ->assertSee('data-endpoint="'.route('chatbot.message', [], false).'"', false);

        $this->get(route('lost.index'))
            ->assertOk()
            ->assertSee('js/chatbot-widget.js', false)
            ->assertSee('data-endpoint="'.route('chatbot.message', [], false).'"', false);

        $this->get(route('found.index'))
            ->assertOk()
            ->assertSee('js/chatbot-widget.js', false);

        $this->get(route('search.index'))
            ->assertOk()
            ->assertSee('js/chatbot-widget.js', false);

        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('js/chatbot-widget.js', false);
    }

    public function test_chatbot_returns_validation_error_for_empty_message(): void
    {
        $this->postJson(route('chatbot.message'), [
            'message' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['message']);
    }

    public function test_chatbot_returns_service_unavailable_when_api_key_is_missing(): void
    {
        config()->set('services.gemini.api_key', '');

        $this->postJson(route('chatbot.message'), [
            'message' => 'Halo',
        ])->assertStatus(503)
            ->assertJsonPath('error', 'Chatbot belum dikonfigurasi. Pastikan GEMINI_API_KEY sudah diisi di file .env.');
    }

    public function test_chatbot_executes_search_reports_tool_without_exposing_private_or_draft_data(): void
    {
        config()->set('services.gemini.api_key', 'test-gemini-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');

        $user = User::factory()->create([
            'email' => 'rahasia@example.com',
            'phone' => '081234567890',
        ]);
        $category = Category::query()->create([
            'name' => 'Dompet',
            'slug' => 'dompet',
            'is_active' => true,
        ]);

        $published = $this->makeReport($user, $category, ReportType::FOUND, [
            'title' => 'Dompet Hitam Kulit',
            'color' => 'Hitam',
            'location_area' => 'Kantin Teknik',
            'status' => ReportStatus::PUBLISHED,
        ]);

        $draft = $this->makeReport($user, $category, ReportType::FOUND, [
            'title' => 'Dompet Draft Rahasia',
            'color' => 'Hitam',
            'status' => ReportStatus::DRAFT,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::sequence()
                ->push([
                    'id' => 'interaction-step-1',
                    'steps' => [
                        [
                            'type' => 'model_output',
                            'content' => [
                                [
                                    'type' => 'function_call',
                                    'id' => 'call-1',
                                    'name' => 'search_reports',
                                    'arguments' => [
                                        'keyword' => 'Dompet',
                                        'type' => 'found',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    'id' => 'interaction-step-2',
                    'steps' => [
                        [
                            'type' => 'model_output',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => "Saya menemukan laporan #{$published->id} berupa Dompet Hitam Kulit di Kantin Teknik.",
                                ],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $response = $this->postJson(route('chatbot.message'), [
            'message' => 'Ada dompet hitam yang ditemukan?',
        ]);

        $response->assertOk()
            ->assertJsonPath('interactionId', 'interaction-step-2')
            ->assertJsonPath('reply', "Saya menemukan laporan #{$published->id} berupa Dompet Hitam Kulit di Kantin Teknik.")
            ->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.id', $published->id)
            ->assertJsonPath('cards.0.type', 'found')
            ->assertJsonPath('cards.0.title', 'Dompet Hitam Kulit')
            ->assertJsonPath('cards.0.url', route('found.show', ['id' => $published->id]));

        Http::assertSentCount(2);
        Http::assertSent(function (HttpRequest $request) use ($published, $draft): bool {
            $input = $request->data()['input'] ?? null;
            if (! is_array($input)) {
                return false;
            }

            $resultText = (string) ($input[0]['result'][0]['text'] ?? '');

            return str_contains($resultText, $published->title)
                && ! str_contains($resultText, $draft->title)
                && ! str_contains($resultText, 'Loker rahasia 99')
                && ! str_contains($resultText, 'Nomor KTP rahasia 123456')
                && ! str_contains($resultText, 'rahasia@example.com')
                && ! str_contains($resultText, '081234567890');
        });
    }

    public function test_chatbot_executes_public_overview_and_report_detail_tools(): void
    {
        config()->set('services.gemini.api_key', 'test-gemini-key');

        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
            'is_active' => true,
        ]);
        $lost = $this->makeReport($user, $category, ReportType::LOST, [
            'title' => 'Earbuds Putih',
            'color' => 'Putih',
            'location_area' => 'Auditorium',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::sequence()
                ->push([
                    'id' => 'int-1',
                    'outputs' => [
                        [
                            'type' => 'function_call',
                            'id' => 'call-overview',
                            'name' => 'get_public_overview',
                            'arguments' => [],
                        ],
                        [
                            'type' => 'function_call',
                            'id' => 'call-detail',
                            'name' => 'get_report_detail',
                            'arguments' => ['report_id' => $lost->id],
                        ],
                    ],
                ], 200)
                ->push([
                    'id' => 'int-2',
                    'outputs' => [
                        [
                            'type' => 'text',
                            'text' => "Saat ini terdapat 1 laporan barang hilang, yaitu #{$lost->id} Earbuds Putih.",
                        ],
                    ],
                ], 200),
        ]);

        $this->postJson(route('chatbot.message'), [
            'message' => 'Berapa statistik laporan sekarang?',
            'previousInteractionId' => 'prev-123',
        ])->assertOk()
            ->assertJsonPath('interactionId', 'int-2')
            ->assertJsonCount(1, 'cards')
            ->assertJsonPath('cards.0.id', $lost->id)
            ->assertJsonPath('cards.0.type', 'lost')
            ->assertJsonPath('cards.0.url', route('lost.show', ['id' => $lost->id]));
    }
}
