<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserReportManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createReport(User $owner, Category $category, ReportType $type, array $overrides = []): Report
    {
        $report = new Report;
        $report->user_id = $owner->id;
        $report->category_id = $category->id;
        $report->type = $type;
        $report->title = $overrides['title'] ?? 'Dompet Kulit';
        $report->description = $overrides['description'] ?? 'Dompet kulit polos.';
        $report->color = $overrides['color'] ?? 'Hitam';
        $report->additional_info = $overrides['additional_info'] ?? null;
        $report->location_area = $overrides['location_area'] ?? 'Gedung A';
        $report->private_location_details = $overrides['private_location_details'] ?? null;
        $report->private_identification_details = $overrides['private_identification_details'] ?? null;
        $report->status = $overrides['status'] ?? ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        return $report;
    }

    public function test_guests_cannot_access_create_or_store_lost_and_found_reports(): void
    {
        User::factory()->create();

        $this->get(route('found.create'))->assertRedirectToRoute('login');
        $this->post(route('found.store'), [])->assertRedirectToRoute('login');
        $this->get(route('lost.create'))->assertRedirectToRoute('login');
        $this->post(route('lost.store'), [])->assertRedirectToRoute('login');
        $this->get(route('user.reports.index'))->assertRedirectToRoute('login');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_suspended_user_cannot_create_or_manage_reports(): void
    {
        $suspended = User::factory()->create();
        $suspended->status = UserStatus::SUSPENDED;
        $suspended->save();

        $this->actingAs($suspended)->get(route('found.create'))->assertRedirectToRoute('login');
        $this->actingAs($suspended)->get(route('lost.create'))->assertRedirectToRoute('login');
        $this->actingAs($suspended)->get(route('user.reports.index'))->assertRedirectToRoute('login');
    }

    public function test_owner_can_list_edit_and_delete_own_reports(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create();
        $category = Category::query()->create(['name' => 'Dompet', 'slug' => 'dompet']);
        $newCategory = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);

        $lostReport = $this->createReport($owner, $category, ReportType::LOST, [
            'title' => 'Dompet Lama',
            'additional_info' => 'Info awal',
        ]);

        $foundReport = $this->createReport($owner, $category, ReportType::FOUND, [
            'title' => 'Kunci Temuan',
            'private_location_details' => 'Di bawah bangku',
            'private_identification_details' => 'Ada stiker biru',
        ]);

        $this->actingAs($owner)
            ->get(route('user.reports.index'))
            ->assertOk()
            ->assertSee('Dompet Lama')
            ->assertSee('Kunci Temuan');

        // Edit LOST report with new photo & coordinates
        $this->actingAs($owner)
            ->get(route('user.reports.edit', $lostReport))
            ->assertOk()
            ->assertSee('Dompet Lama')
            ->assertSee('Info awal');

        $newPhoto = UploadedFile::fake()->image('dompet-baru.jpg');
        $this->actingAs($owner)
            ->put(route('user.reports.update', $lostReport), [
                'title' => 'Dompet Kulit Diperbarui',
                'category_id' => $newCategory->id,
                'location_area' => 'Perpustakaan Lantai 2',
                'color' => 'Cokelat Tua',
                'description' => 'Dompet kulit dengan resleting kuningan.',
                'additional_info' => 'Hilang setelah jam makan siang.',
                'latitude' => '-7.2575',
                'longitude' => '112.7521',
                'photo' => $newPhoto,
            ])
            ->assertRedirectToRoute('user.reports.index')
            ->assertSessionHas('success');

        $lostReport->refresh();
        $this->assertSame('Dompet Kulit Diperbarui', $lostReport->title);
        $this->assertSame($newCategory->id, $lostReport->category_id);
        $this->assertSame('Cokelat Tua', $lostReport->color);
        $this->assertSame('Hilang setelah jam makan siang.', $lostReport->additional_info);
        $this->assertNotNull($lostReport->photo);
        Storage::disk('public')->assertExists($lostReport->photo);

        // Edit FOUND report private details
        $this->actingAs($owner)
            ->get(route('user.reports.edit', $foundReport))
            ->assertOk()
            ->assertSee('Di bawah bangku')
            ->assertSee('Ada stiker biru');

        $this->actingAs($owner)
            ->put(route('user.reports.update', $foundReport), [
                'title' => 'Kunci Temuan Diperbarui',
                'category_id' => $category->id,
                'location_area' => 'Lobby Utama',
                'color' => 'Perak',
                'description' => 'Kunci motor 2 buah.',
                'private_location_details' => 'Dekat meja resepsionis',
                'private_identification_details' => 'Gantungan kulit cokelat',
            ])
            ->assertRedirectToRoute('user.reports.index');

        $foundReport->refresh();
        $this->assertSame('Kunci Temuan Diperbarui', $foundReport->title);
        $this->assertSame('Dekat meja resepsionis', $foundReport->private_location_details);
        $this->assertSame('Gantungan kulit cokelat', $foundReport->private_identification_details);

        // Soft delete own report
        $this->actingAs($owner)
            ->delete(route('user.reports.destroy', $lostReport))
            ->assertRedirectToRoute('user.reports.index')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('reports', ['id' => $lostReport->id]);
    }

    public function test_user_cannot_edit_update_or_delete_another_users_report(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $report = $this->createReport($owner, $category, ReportType::LOST, ['title' => 'Laptop Milik Owner']);

        $this->actingAs($intruder)->get(route('user.reports.edit', $report))->assertForbidden();
        $this->actingAs($intruder)->put(route('user.reports.update', $report), [
            'title' => 'Diubah Penyusup',
            'category_id' => $category->id,
            'location_area' => 'Mana saja',
            'description' => 'Coba ubah',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('user.reports.destroy', $report))->assertForbidden();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => 'Laptop Milik Owner',
            'deleted_at' => null,
        ]);
    }

    public function test_owner_cannot_edit_resolved_report(): void
    {
        $owner = User::factory()->create();
        $category = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $resolvedReport = $this->createReport($owner, $category, ReportType::FOUND, [
            'title' => 'Barang Sudah Kembali',
            'status' => ReportStatus::RESOLVED,
        ]);

        $this->actingAs($owner)
            ->get(route('user.reports.edit', $resolvedReport))
            ->assertRedirectToRoute('user.reports.index')
            ->assertSessionHasErrors('report');

        $this->actingAs($owner)
            ->put(route('user.reports.update', $resolvedReport), [
                'title' => 'Coba Ubah',
                'category_id' => $category->id,
                'location_area' => 'Gedung A',
                'description' => 'Coba ubah',
            ])
            ->assertRedirectToRoute('user.reports.index')
            ->assertSessionHasErrors('report');
    }
}
