<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_found_items_index_and_create_use_indonesian_and_shared_logo(): void
    {
        $indexResponse = $this->get(route('found.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Daftar Barang Temuan');
        $indexResponse->assertSee('Terapkan Filter');
        $indexResponse->assertSee('Atur Ulang');
        $indexResponse->assertSee('brand-mark', false);

        $user = User::factory()->create();
        $createResponse = $this->actingAs($user)->get(route('found.create', ['title' => 'Dompet hitam']));
        $createResponse->assertOk();
        $createResponse->assertSee('Lapor Barang Temuan');
        $createResponse->assertSee('Simpan Laporan Temuan');
        $createResponse->assertSee('value="Dompet hitam"', false);
        $createResponse->assertSee('lost-form-card', false);
        $createResponse->assertSee('id="foto-barang"', false);
        $createResponse->assertSee('id="peta-lokasi"', false);
        $createResponse->assertSee('Gunakan Lokasi Saya');
    }

    public function test_found_item_report_can_be_stored_and_public_detail_hides_private_fields(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Dompet & Tas',
            'slug' => 'dompet-tas',
        ]);

        $response = $this->actingAs($user)->post(route('found.store'), [
            'title' => 'Dompet Kulit Cokelat',
            'category_id' => $category->id,
            'description' => 'Dompet kulit warna cokelat polos.',
            'location_area' => 'Perpustakaan Pusat',
            'private_location_details' => 'Di bawah meja baca sudut barat',
            'private_identification_details' => 'Terdapat kartu mahasiswa atas nama Budi',
        ]);

        $response->assertRedirectToRoute('found.index');
        $response->assertSessionHas('success', 'Laporan barang temuan berhasil dikirim dan sedang menunggu verifikasi admin.');

        $report = Report::query()->where('title', 'Dompet Kulit Cokelat')->firstOrFail();
        $this->assertSame(ReportType::FOUND, $report->type);
        $this->assertSame(ReportStatus::DRAFT, $report->status);

        // Publish report (simulating admin verification) before checking public detail
        $report->status = ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        $detailResponse = $this->get(route('found.show', $report->id));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Dompet Kulit Cokelat');
        $detailResponse->assertSee('Perpustakaan Pusat');
        $detailResponse->assertDontSee('Di bawah meja baca sudut barat');
        $detailResponse->assertDontSee('Terdapat kartu mahasiswa atas nama Budi');
    }

    public function test_found_item_validation_messages_are_in_indonesian(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->from(route('found.create'))->post(route('found.store'), []);

        $response->assertRedirect(route('found.create'));
        $response->assertSessionHasErrors(['title', 'category_id', 'description', 'location_area']);
        $errors = session('errors')->all();
        $this->assertStringContainsString('wajib diisi', implode(' ', $errors));
    }
}
