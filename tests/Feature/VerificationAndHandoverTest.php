<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ReportFlagStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
use App\Models\ReportFlag;
use App\Models\User;
use App\Notifications\ClaimCompletedNotification;
use App\Notifications\ReportStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificationAndHandoverTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create(['name' => 'Admin Moderasi']);
        $admin->role = UserRole::ADMIN;
        $admin->status = UserStatus::ACTIVE;
        $admin->save();

        return $admin;
    }

    private function createReport(User $owner, Category $category, ReportType $type, ReportStatus $status = ReportStatus::PUBLISHED): Report
    {
        $report = new Report;
        $report->user_id = $owner->id;
        $report->category_id = $category->id;
        $report->type = $type;
        $report->title = $type === ReportType::LOST ? 'Tas Laptop Hitam' : 'Jam Tangan Perak';
        $report->description = 'Deskripsi lengkap barang.';
        $report->location_area = 'Gedung Kuliah Utama';
        $report->status = $status;
        $report->published_at = $status === ReportStatus::PUBLISHED ? now() : null;
        $report->save();

        return $report;
    }

    public function test_new_reports_require_admin_verification_and_notify_owner_when_published(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $owner = User::factory()->create(['name' => 'Pelapor Awal']);
        $otherUser = User::factory()->create(['name' => 'Pengguna Lain']);
        $category = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);

        $this->actingAs($owner)->post(route('lost.store'), [
            'title' => 'Ransel Baru Belum Verifikasi',
            'category_id' => $category->id,
            'description' => 'Ransel abu-abu.',
            'location_area' => 'Kantin',
        ])->assertRedirectToRoute('lost.index');

        $report = Report::query()->where('title', 'Ransel Baru Belum Verifikasi')->firstOrFail();
        $this->assertSame(ReportStatus::DRAFT, $report->status);
        $this->assertNull($report->published_at);

        // Hidden from public index and other users while draft
        $this->post(route('logout'));
        $this->get(route('lost.index'))->assertDontSee('Ransel Baru Belum Verifikasi');
        $this->get(route('lost.show', $report->id))->assertNotFound();
        $this->actingAs($otherUser)->get(route('lost.show', $report->id))->assertNotFound();

        // Owner can preview own draft report
        $this->actingAs($owner)
            ->get(route('lost.show', $report->id))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi Admin');

        // Admin verifies and publishes report -> owner receives notification
        $this->actingAs($admin)
            ->patch(route('admin.reports.updateStatus', $report), ['status' => 'published'])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(ReportStatus::PUBLISHED, $report->status);
        $this->assertNotNull($report->published_at);

        Notification::assertSentTo(
            $owner,
            ReportStatusNotification::class,
            fn (ReportStatusNotification $notification): bool => $notification->newStatus === ReportStatus::PUBLISHED
        );

        // Now visible to public
        $this->get(route('lost.index'))->assertSee('Ransel Baru Belum Verifikasi');
        $this->get(route('lost.show', $report->id))->assertOk();
    }

    public function test_users_can_flag_suspicious_reports_and_admin_can_dismiss_or_resolve_them(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $owner = User::factory()->create(['name' => 'Pembuat Laporan']);
        $flagger = User::factory()->create(['name' => 'Pelapor Mencurigakan']);
        $secondFlagger = User::factory()->create(['name' => 'Pelapor Kedua']);
        $category = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $report = $this->createReport($owner, $category, ReportType::FOUND);

        // Owner cannot flag own report
        $this->actingAs($owner)
            ->post(route('reports.flags.store', $report), ['reason' => 'spam'])
            ->assertSessionHasErrors('flag');

        // Another user flags the report
        $this->actingAs($flagger)
            ->post(route('reports.flags.store', $report), [
                'reason' => 'suspected_fraud',
                'details' => 'Pelapor meminta transfer uang sebelum serah terima.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $flag = ReportFlag::query()->where('report_id', $report->id)->firstOrFail();
        $this->assertSame(ReportFlagStatus::OPEN, $flag->status);

        // Duplicate open flag from same user blocked
        $this->actingAs($flagger)
            ->post(route('reports.flags.store', $report), ['reason' => 'spam'])
            ->assertSessionHasErrors('flag');

        // Admin sees flag in moderation list and dismisses it
        $this->actingAs($admin)
            ->get(route('admin.flags.index'))
            ->assertOk()
            ->assertSee('Jam Tangan Perak')
            ->assertSee('Indikasi penipuan / penyalahgunaan');

        $this->actingAs($admin)
            ->patch(route('admin.flags.dismiss', $flag))
            ->assertRedirect();

        $this->assertSame(ReportFlagStatus::DISMISSED, $flag->fresh()->status);
        $this->assertSame(ReportStatus::PUBLISHED, $report->fresh()->status);

        // Second user flags it again and admin resolves by rejecting & archiving
        $this->actingAs($secondFlagger)
            ->post(route('reports.flags.store', $report), [
                'reason' => 'fake_info',
                'details' => 'Foto diambil dari internet.',
            ])
            ->assertRedirect();

        $secondFlag = ReportFlag::query()
            ->where('reporter_id', $secondFlagger->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.flags.resolve', $secondFlag), [
                'action' => 'archive',
                'review_notes' => 'Terbukti menggunakan foto palsu.',
            ])
            ->assertRedirect();

        $this->assertSame(ReportFlagStatus::RESOLVED, $secondFlag->fresh()->status);
        $this->assertSoftDeleted('reports', ['id' => $report->id]);
        $this->assertSame(ReportStatus::REJECTED, Report::withTrashed()->findOrFail($report->id)->status);

        Notification::assertSentTo(
            $owner,
            ReportStatusNotification::class,
            fn (ReportStatusNotification $notification): bool => $notification->newStatus === ReportStatus::REJECTED
        );
    }

    public function test_approved_claim_shows_handover_contacts_and_can_be_marked_completed(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $reporter = User::factory()->create([
            'name' => 'Rina Pelapor',
            'email' => 'rina@example.com',
            'phone' => '081211112222',
        ]);
        $claimant = User::factory()->create([
            'name' => 'Tono Pengklaim',
            'email' => 'tono@example.com',
            'phone' => '081233334444',
        ]);
        $outsider = User::factory()->create(['name' => 'Orang Luar']);
        $category = Category::query()->create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);

        $report = $this->createReport($reporter, $category, ReportType::FOUND);

        $claim = new Claim;
        $claim->report_id = $report->id;
        $claim->claimant_id = $claimant->id;
        $claim->status = ClaimStatus::PENDING;
        $claim->ownership_proof = 'Ukiran inisial T di belakang jam.';
        $claim->save();

        // Admin approves claim
        $this->actingAs($admin)
            ->patch(route('admin.claims.approve', $claim))
            ->assertRedirect();

        $this->assertSame(ClaimStatus::APPROVED, $claim->fresh()->status);

        // Claimant sees reporter's contact & confirm button on detail page
        $this->actingAs($claimant)
            ->get(route('found.show', $report->id))
            ->assertOk()
            ->assertSee('Koordinasi Serah Terima Barang')
            ->assertSee('081211112222')
            ->assertSee('Konfirmasi Barang Sudah Diterima (Selesai)');

        // Reporter sees claimant's contact on detail page
        $this->actingAs($reporter)
            ->get(route('found.show', $report->id))
            ->assertOk()
            ->assertSee('081233334444');

        // Outsider does NOT see handover contact and cannot mark completed
        $this->actingAs($outsider)
            ->get(route('found.show', $report->id))
            ->assertOk()
            ->assertDontSee('081211112222')
            ->assertDontSee('081233334444');

        $this->actingAs($outsider)
            ->patch(route('claims.complete', $claim))
            ->assertForbidden();

        // Claimant marks handover completed
        $this->actingAs($claimant)
            ->patch(route('claims.complete', $claim))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ClaimStatus::COMPLETED, $claim->fresh()->status);
        $this->assertSame(ReportStatus::RESOLVED, $report->fresh()->status);

        Notification::assertSentTo($claimant, ClaimCompletedNotification::class);
        Notification::assertSentTo($reporter, ClaimCompletedNotification::class);
    }

    public function test_admin_can_also_mark_approved_claim_as_completed(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $reporter = User::factory()->create();
        $claimant = User::factory()->create();
        $category = Category::query()->create(['name' => 'Dokumen', 'slug' => 'dokumen']);

        $report = $this->createReport($reporter, $category, ReportType::LOST);

        $claim = new Claim;
        $claim->report_id = $report->id;
        $claim->claimant_id = $claimant->id;
        $claim->status = ClaimStatus::APPROVED;
        $claim->ownership_proof = 'Ditemukan di parkiran.';
        $claim->save();

        $this->actingAs($admin)
            ->patch(route('admin.claims.complete', $claim))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ClaimStatus::COMPLETED, $claim->fresh()->status);
        Notification::assertSentTo($claimant, ClaimCompletedNotification::class);
        Notification::assertSentTo($reporter, ClaimCompletedNotification::class);
    }
}
