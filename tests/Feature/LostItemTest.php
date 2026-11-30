<?php

namespace Tests\Feature;

use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LostItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('x', 32)));
    }

    public function test_guest_can_open_lost_item_form(): void
    {
        Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $this->get(route('lost.create'))
            ->assertOk()
            ->assertSee('Lapor Barang Hilang')
            ->assertSee('Kategori')
            ->assertSee('Elektronik')
            ->assertDontSee('Electronics');
    }

    public function test_guest_report_is_saved_without_assigning_an_account_and_private_details_are_encrypted(): void
    {
        $category = Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        $response = $this->post(route('lost.store'), [
            'title' => 'Telepon genggam biru',
            'category_id' => $category->id,
            'location_area' => 'Perpustakaan lantai dua',
            'event_at' => '2026-11-30T09:30',
            'description' => 'Telepon berwarna biru dengan casing bening.',
            'private_identification_details' => 'Nomor seri khusus 12345.',
        ]);

        $response
            ->assertRedirect(route('lost.index'))
            ->assertSessionHas('success', 'Laporan barang hilang berhasil disimpan.');

        $report = Report::query()->firstOrFail();
        $storedDetails = DB::table('reports')
            ->where('id', $report->id)
            ->value('private_identification_details');

        $this->assertNull($report->user_id);
        $this->assertSame(ReportType::LOST, $report->type);
        $this->assertSame('2026-11-30 09:30', $report->event_at?->format('Y-m-d H:i'));
        $this->assertNotSame('Nomor seri khusus 12345.', $storedDetails);
        $this->assertSame('Nomor seri khusus 12345.', Crypt::decryptString($storedDetails));

        $this->get(route('lost.index'))
            ->assertOk()
            ->assertSee('Telepon genggam biru')
            ->assertSee('Elektronik')
            ->assertDontSee('Nomor seri khusus 12345.');
    }

    public function test_authenticated_report_keeps_its_real_owner(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Dokumen',
            'slug' => 'dokumen',
        ]);

        $this->actingAs($user)->post(route('lost.store'), [
            'title' => 'Kartu identitas',
            'category_id' => $category->id,
            'location_area' => 'Halte utama',
            'description' => 'Kartu identitas hilang di sekitar halte.',
        ])->assertRedirect(route('lost.index'));

        $this->assertDatabaseHas('reports', [
            'title' => 'Kartu identitas',
            'user_id' => $user->id,
        ]);
    }
}
