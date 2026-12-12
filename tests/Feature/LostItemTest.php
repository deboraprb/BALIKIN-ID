<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LostItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_lost_report_form_prefills_the_item_from_the_share_modal(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('lost.create', ['title' => 'Blue backpack']));

        $response->assertOk();
        $response->assertSee('value="Blue backpack"', false);
        $response->assertSee('id="foto-barang"', false);
        $response->assertSee('id="peta-lokasi"', false);
        $response->assertSee('Titik Lokasi Perkiraan Barang Hilang');
        $response->assertSee('Klik pada peta atau geser pin untuk menandai perkiraan lokasi barang hilang.');
        $response->assertSee('Gunakan Lokasi Saya');
        $response->assertDontSee('Detail Informasi Rahasia');
        $response->assertDontSee('Ciri Khusus / Bukti Kepemilikan');
        $response->assertDontSee('Detail Titik Lokasi Spesifik');
    }

    public function test_authenticated_user_can_publish_a_lost_item_report_with_photo_and_coordinates(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Bags',
            'slug' => 'bags',
        ]);

        $response = $this->actingAs($user)->post(route('lost.store'), [
            'title' => 'Blue backpack',
            'category_id' => $category->id,
            'description' => 'A blue backpack with a small patch.',
            'location_area' => 'Library',
            'photo' => UploadedFile::fake()->image('backpack.jpg'),
            'latitude' => '-6.2',
            'longitude' => '106.8',
        ]);

        $response->assertRedirectToRoute('lost.index');
        $response->assertSessionHas('success', 'Laporan barang hilang berhasil dikirim dan sedang menunggu verifikasi admin.');

        $report = Report::query()->where('title', 'Blue backpack')->firstOrFail();
        $this->assertDatabaseHas('reports', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'type' => 'LOST',
            'title' => 'Blue backpack',
            'status' => 'draft',
            'location_area' => 'Library',
            'photo' => $report->photo,
            'latitude' => '-6.2',
            'longitude' => '106.8',
        ]);
        Storage::disk('public')->assertExists($report->photo);

        // Publish report (simulating admin verification) before public index/detail checks
        $report->status = ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        $indexResponse = $this->get(route('lost.index'));
        $indexResponse->assertSee('storage/'.$report->photo, false);

        $detailResponse = $this->get(route('lost.show', $report->id));
        $detailResponse->assertOk();
        $detailResponse->assertSee('storage/'.$report->photo, false);
    }

    public function test_lost_report_rejects_an_unsupported_photo_format(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Bags',
            'slug' => 'bags',
        ]);

        $response = $this->actingAs($user)->from(route('lost.create'))->post(route('lost.store'), [
            'title' => 'Blue backpack',
            'category_id' => $category->id,
            'description' => 'A blue backpack with a small patch.',
            'location_area' => 'Library',
            'photo' => UploadedFile::fake()->create('backpack.gif', 10, 'image/gif'),
        ]);

        $response->assertRedirect(route('lost.create'));
        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('reports', ['title' => 'Blue backpack']);
    }

    public function test_lost_report_rejects_a_photo_larger_than_ten_megabytes(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Bags',
            'slug' => 'bags',
        ]);

        $response = $this->actingAs($user)->from(route('lost.create'))->post(route('lost.store'), [
            'title' => 'Blue backpack',
            'category_id' => $category->id,
            'description' => 'A blue backpack with a small patch.',
            'location_area' => 'Library',
            'photo' => UploadedFile::fake()->image('backpack.jpg')->size(10241),
        ]);

        $response->assertRedirect(route('lost.create'));
        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('reports', ['title' => 'Blue backpack']);
    }

    public function test_guest_must_sign_in_to_submit_a_lost_item_report(): void
    {
        $response = $this->post(route('lost.store'));

        $response->assertRedirectToRoute('login');
    }
}
