<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $user = User::factory()->create();
        $user->role = UserRole::ADMIN;
        $user->status = UserStatus::ACTIVE;
        $user->save();

        return $user;
    }

    public function test_guest_and_regular_user_cannot_access_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('login');

        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.activities.index'))->assertForbidden();
    }

    public function test_admin_can_view_dashboard_and_manage_reports_users_categories_and_activities(): void
    {
        $admin = $this->createAdmin();
        $member = User::factory()->create(['name' => 'Warga Biasa']);
        $category = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $report = new Report();
        $report->user_id = $member->id;
        $report->category_id = $category->id;
        $report->type = ReportType::LOST;
        $report->title = 'Laptop Perak';
        $report->description = 'Laptop 14 inci.';
        $report->location_area = 'Gedung Kuliah';
        $report->status = ReportStatus::DRAFT;
        $report->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dasbor Admin')
            ->assertSee('Total Barang Hilang');

        $this->actingAs($admin)
            ->patch(route('admin.reports.updateStatus', $report), ['status' => 'published'])
            ->assertRedirect();
        $this->assertSame(ReportStatus::PUBLISHED, $report->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Dokumen Penting',
                'description' => 'KTP, SIM, kartu mahasiswa',
                'sort_order' => 2,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['name' => 'Dokumen Penting', 'is_active' => true]);

        $newCategory = Category::query()->where('name', 'Dokumen Penting')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle', $newCategory))
            ->assertRedirect();
        $this->assertFalse($newCategory->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.users.updateStatus', $member), ['status' => 'suspended'])
            ->assertRedirect();
        $this->assertSame(UserStatus::SUSPENDED, $member->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.users.updateStatus', $admin), ['status' => 'suspended'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->delete(route('admin.reports.destroy', $report))
            ->assertRedirectToRoute('admin.reports.index');
        $this->assertSoftDeleted('reports', ['id' => $report->id]);

        $this->actingAs($admin)
            ->get(route('admin.activities.index'))
            ->assertOk()
            ->assertSee('Memperbarui status laporan')
            ->assertSee('Menambahkan kategori baru');
    }
}
