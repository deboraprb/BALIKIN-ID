<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ClaimSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DashboardNavigationMapTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create(['name' => 'Admin Statistik']);
        $admin->role = UserRole::ADMIN;
        $admin->status = UserStatus::ACTIVE;
        $admin->save();

        return $admin;
    }

    private function createReport(User $owner, Category $category, ReportType $type, array $overrides = []): Report
    {
        $report = new Report;
        $report->user_id = $owner->id;
        $report->category_id = $category->id;
        $report->type = $type;
        $report->title = $overrides['title'] ?? 'Barang Contoh';
        $report->description = $overrides['description'] ?? 'Deskripsi barang.';
        $report->location_area = $overrides['location_area'] ?? 'Gedung Pusat';
        $report->latitude = $overrides['latitude'] ?? null;
        $report->longitude = $overrides['longitude'] ?? null;
        $report->private_location_details = $overrides['private_location_details'] ?? null;
        $report->status = $overrides['status'] ?? ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        return $report;
    }

    public function test_user_dashboard_my_claims_and_notifications_pages_work(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik Laporan']);
        $claimant = User::factory()->create(['name' => 'Pengklaim Aktif']);
        $category = Category::query()->create(['name' => 'Dompet', 'slug' => 'dompet']);

        $this->createReport($claimant, $category, ReportType::LOST, ['title' => 'Dompet Hilang 1']);
        $this->createReport($claimant, $category, ReportType::LOST, ['title' => 'Dompet Hilang 2']);
        $this->createReport($claimant, $category, ReportType::FOUND, ['title' => 'Kunci Temuan 1']);

        $otherReport = $this->createReport($owner, $category, ReportType::FOUND, ['title' => 'Jam Tangan Ditemukan']);

        // Submitting claim triggers ClaimSubmittedNotification to both claimant and report owner
        $this->actingAs($claimant)
            ->post(route('claims.store', $otherReport), [
                'ownership_proof' => 'Ada ukiran nama di belakang jam.',
                'claimant_message' => 'Hilang kemarin siang.',
            ])
            ->assertRedirect(route('found.show', $otherReport->id));

        $this->assertSame(1, $claimant->notifications()->count());
        $this->assertSame(1, $owner->notifications()->count());

        // Dashboard shows split Lost/Found report metrics and links to My Claims & Notifications
        $this->actingAs($claimant)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Laporan Barang Hilang')
            ->assertSee('Laporan Barang Temuan')
            ->assertSee(route('user.claims.index'), false)
            ->assertSee(route('user.notifications.index'), false);

        // My Claims page shows submitted claim and filters by status
        $this->actingAs($claimant)
            ->get(route('user.claims.index'))
            ->assertOk()
            ->assertSee('Klaim Saya')
            ->assertSee('Jam Tangan Ditemukan');

        $this->actingAs($claimant)
            ->get(route('user.claims.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Belum ada pengajuan klaim.');

        // Notifications page shows notification and supports unread filter
        $this->actingAs($claimant)
            ->get(route('user.notifications.index'))
            ->assertOk()
            ->assertSee('Klaim Kepemilikan Sedang Diperiksa')
            ->assertSee('Jam Tangan Ditemukan');

        $this->actingAs($claimant)
            ->get(route('user.notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Klaim Kepemilikan Sedang Diperiksa');
    }

    public function test_submitting_claim_dispatches_claim_submitted_notification(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $category = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $report = $this->createReport($owner, $category, ReportType::LOST, ['title' => 'Headset Hilang']);

        $this->actingAs($claimant)
            ->post(route('claims.store', $report), [
                'ownership_proof' => 'Headset warna hitam dengan stiker merah.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($claimant, ClaimSubmittedNotification::class);
        Notification::assertSentTo($owner, ClaimSubmittedNotification::class);
    }

    public function test_admin_dashboard_shows_pending_claims_and_category_statistics(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();
        $claimant = User::factory()->create();
        $electronics = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $bags = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);

        $report = $this->createReport($user, $electronics, ReportType::FOUND, ['title' => 'Powerbank']);
        $this->createReport($user, $bags, ReportType::LOST, ['title' => 'Ransel', 'status' => ReportStatus::RESOLVED]);

        $claim = new Claim;
        $claim->report_id = $report->id;
        $claim->claimant_id = $claimant->id;
        $claim->status = ClaimStatus::PENDING;
        $claim->ownership_proof = 'Kapasitas 20000mAh.';
        $claim->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Klaim Menunggu Persetujuan')
            ->assertSee('Laporan Mencurigakan')
            ->assertSee('Statistik Laporan Berdasarkan Kategori')
            ->assertSee('Elektronik')
            ->assertSee('Tas');
    }

    public function test_item_module_header_shows_notification_bell_and_public_details_show_maps(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $category = Category::query()->create(['name' => 'Kunci', 'slug' => 'kunci']);

        $lostReport = $this->createReport($owner, $category, ReportType::LOST, [
            'title' => 'Kunci Mobil Hilang',
            'latitude' => '-7.25750000',
            'longitude' => '112.75210000',
        ]);
        $foundReport = $this->createReport($owner, $category, ReportType::FOUND, [
            'title' => 'Kunci Motor Ditemukan',
            'latitude' => '-7.26000000',
            'longitude' => '112.75000000',
            'private_location_details' => 'Di balik pot bunga selatan',
        ]);

        // Guest sees Masuk link and no notification dropdown
        $this->get(route('lost.show', $lostReport->id))
            ->assertOk()
            ->assertSee('Masuk')
            ->assertDontSee('id="lostPageNotifications"', false)
            ->assertSee('Peta Perkiraan Lokasi Kehilangan')
            ->assertSee('id="public-lost-map"', false);

        // Authenticated viewer sees notification bell, Dasbor link, and privacy-preserving area map on found detail
        $this->actingAs($viewer)
            ->get(route('found.show', $foundReport->id))
            ->assertOk()
            ->assertSee('id="lostPageNotifications"', false)
            ->assertSee('Dasbor')
            ->assertSee('Peta Area Perkiraan Penemuan')
            ->assertSee('id="public-found-map"', false)
            ->assertDontSee('Di balik pot bunga selatan');
    }
}
