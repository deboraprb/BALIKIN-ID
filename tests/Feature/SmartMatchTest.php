<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\MatchSource;
use App\Enums\MatchStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
use App\Models\ReportMatch;
use App\Models\User;
use App\Notifications\SmartMatchFoundNotification;
use App\Services\SmartMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SmartMatchTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create(['name' => 'Admin SmartMatch']);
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
        $report->title = $overrides['title'] ?? 'Dompet';
        $report->description = $overrides['description'] ?? 'Dompet kulit polos.';
        $report->color = $overrides['color'] ?? null;
        $report->location_area = $overrides['location_area'] ?? 'Perpustakaan';
        $report->latitude = $overrides['latitude'] ?? null;
        $report->longitude = $overrides['longitude'] ?? null;
        $report->event_at = $overrides['event_at'] ?? now();
        $report->status = $overrides['status'] ?? ReportStatus::PUBLISHED;
        $report->published_at = $report->status === ReportStatus::PUBLISHED ? now() : null;
        $report->save();

        return $report;
    }

    public function test_smartmatch_scores_similar_items_high_and_unrelated_items_low(): void
    {
        $service = app(SmartMatchService::class);
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $accessories = Category::query()->create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);
        $electronics = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $lostWallet = $this->createReport($userA, $accessories, ReportType::LOST, [
            'title' => 'Dompet',
            'color' => 'Hitam',
            'location_area' => 'Perpustakaan',
            'event_at' => '2026-11-18 10:00:00',
        ]);

        $foundWallet = $this->createReport($userB, $accessories, ReportType::FOUND, [
            'title' => 'Dompet',
            'color' => 'Hitam',
            'location_area' => 'Perpustakaan',
            'event_at' => '2026-11-19 10:00:00',
        ]);

        $unrelatedFound = $this->createReport($userB, $electronics, ReportType::FOUND, [
            'title' => 'Charger Laptop Putih',
            'description' => 'Adapter 65W warna putih.',
            'color' => 'Putih',
            'location_area' => 'Parkiran Selatan',
            'event_at' => '2026-10-01 10:00:00',
        ]);

        $highScore = $service->calculateScore($lostWallet, $foundWallet);
        $lowScore = $service->calculateScore($lostWallet, $unrelatedFound);

        $this->assertGreaterThanOrEqual(0.95, $highScore);
        $this->assertLessThan(SmartMatchService::MIN_CONFIDENCE_SCORE, $lowScore);
    }

    public function test_publishing_report_triggers_smartmatch_notifies_both_users_and_displays_recommendations(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $lostOwner = User::factory()->create(['name' => 'Pemilik Dompet']);
        $foundOwner = User::factory()->create(['name' => 'Penemu Dompet']);
        $outsider = User::factory()->create(['name' => 'Pengguna Lain']);
        $category = Category::query()->create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);

        $lostReport = $this->createReport($lostOwner, $category, ReportType::LOST, [
            'title' => 'Dompet Kulit Hitam',
            'color' => 'Hitam',
            'location_area' => 'Perpustakaan Pusat',
            'status' => ReportStatus::PUBLISHED,
        ]);

        $draftFound = $this->createReport($foundOwner, $category, ReportType::FOUND, [
            'title' => 'Dompet Kulit Hitam',
            'color' => 'Hitam',
            'location_area' => 'Perpustakaan Pusat',
            'status' => ReportStatus::DRAFT,
        ]);

        // Admin publishes found report -> SmartMatch automatically runs
        $this->actingAs($admin)
            ->patch(route('admin.reports.updateStatus', $draftFound), ['status' => 'published'])
            ->assertRedirect();

        $match = ReportMatch::query()
            ->where('lost_report_id', $lostReport->id)
            ->where('found_report_id', $draftFound->id)
            ->first();

        $this->assertNotNull($match);
        $this->assertSame(MatchStatus::PROPOSED, $match->status);
        $this->assertSame(MatchSource::SYSTEM, $match->source);
        $this->assertGreaterThanOrEqual(0.85, (float) $match->confidence_score);

        Notification::assertSentTo(
            $lostOwner,
            SmartMatchFoundNotification::class,
            fn (SmartMatchFoundNotification $notification): bool => $notification->recipientRole === 'lost_owner'
        );
        Notification::assertSentTo(
            $foundOwner,
            SmartMatchFoundNotification::class,
            fn (SmartMatchFoundNotification $notification): bool => $notification->recipientRole === 'found_owner'
        );

        // Lost owner sees recommendation on dashboard, /smartmatch, and report detail page
        $this->actingAs($lostOwner)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Rekomendasi Barang yang Cocok (SmartMatch)')
            ->assertSee('Dompet Kulit Hitam');

        $this->actingAs($lostOwner)
            ->get(route('user.matches.index'))
            ->assertOk()
            ->assertSee('Rekomendasi SmartMatch')
            ->assertSee('Dompet Kulit Hitam');

        $this->actingAs($lostOwner)
            ->get(route('lost.show', $lostReport->id))
            ->assertOk()
            ->assertSee('SMARTMATCH OTOMATIS')
            ->assertSee('Kemungkinan Barang yang Cocok');

        // Outsider cannot dismiss another user's match
        $this->actingAs($outsider)
            ->patch(route('user.matches.dismiss', $match))
            ->assertForbidden();

        // Owner can dismiss match
        $this->actingAs($lostOwner)
            ->patch(route('user.matches.dismiss', $match))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(MatchStatus::REJECTED, $match->fresh()->status);
    }

    public function test_admin_can_scan_and_manage_smartmatch_and_claim_approval_expires_matches(): void
    {
        $admin = $this->createAdmin();
        $lostOwner = User::factory()->create();
        $foundOwner = User::factory()->create();
        $category = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);

        $lostReport = $this->createReport($lostOwner, $category, ReportType::LOST, [
            'title' => 'Tas Ransel Biru',
            'color' => 'Biru',
            'location_area' => 'Gedung Teknik',
        ]);
        $foundReport = $this->createReport($foundOwner, $category, ReportType::FOUND, [
            'title' => 'Tas Ransel Biru',
            'color' => 'Biru',
            'location_area' => 'Gedung Teknik',
        ]);

        // Admin triggers manual scan on already published reports
        $this->actingAs($admin)
            ->post(route('admin.matches.scan'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $match = ReportMatch::query()
            ->where('lost_report_id', $lostReport->id)
            ->where('found_report_id', $foundReport->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.matches.index'))
            ->assertOk()
            ->assertSee('SmartMatch (Pencocokan Otomatis)')
            ->assertSee('Tas Ransel Biru');

        // Approving a claim on foundReport expires proposed SmartMatch entries for it
        $claim = new Claim;
        $claim->report_id = $foundReport->id;
        $claim->claimant_id = $lostOwner->id;
        $claim->status = ClaimStatus::PENDING;
        $claim->ownership_proof = 'Ada patch di saku depan.';
        $claim->save();

        $this->actingAs($admin)
            ->patch(route('admin.claims.approve', $claim))
            ->assertRedirect();

        $this->assertSame(MatchStatus::EXPIRED, $match->fresh()->status);
    }

    public function test_admin_can_accept_or_reject_a_proposed_match(): void
    {
        $admin = $this->createAdmin();
        $lostOwner = User::factory()->create();
        $foundOwner = User::factory()->create();
        $category = Category::query()->create(['name' => 'Kunci', 'slug' => 'kunci']);

        $lost = $this->createReport($lostOwner, $category, ReportType::LOST, ['title' => 'Kunci Motor Honda']);
        $found = $this->createReport($foundOwner, $category, ReportType::FOUND, ['title' => 'Kunci Motor Honda']);

        $match = new ReportMatch;
        $match->lost_report_id = $lost->id;
        $match->found_report_id = $found->id;
        $match->status = MatchStatus::PROPOSED;
        $match->confidence_score = '0.9200';
        $match->source = MatchSource::SYSTEM;
        $match->save();

        $this->actingAs($admin)
            ->patch(route('admin.matches.updateStatus', $match), ['status' => 'accepted'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(MatchStatus::ACCEPTED, $match->fresh()->status);
        $this->assertSame($admin->id, $match->fresh()->reviewed_by);
    }
}
