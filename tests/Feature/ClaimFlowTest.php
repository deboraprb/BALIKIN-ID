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
use App\Notifications\ClaimMatchedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaimFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $user = User::factory()->create(['name' => 'Admin Utama']);
        $user->role = UserRole::ADMIN;
        $user->status = UserStatus::ACTIVE;
        $user->save();

        return $user;
    }

    private function createReport(User $owner, Category $category, ReportType $type, array $overrides = []): Report
    {
        $report = new Report;
        $report->user_id = $owner->id;
        $report->category_id = $category->id;
        $report->type = $type;
        $report->title = $overrides['title'] ?? ($type === ReportType::LOST ? 'Dompet Hilang Hitam' : 'Kunci Motor Ditemukan');
        $report->description = $overrides['description'] ?? 'Deskripsi barang untuk verifikasi.';
        $report->location_area = $overrides['location_area'] ?? 'Perpustakaan Pusat';
        $report->photo = $overrides['photo'] ?? null;
        $report->latitude = $overrides['latitude'] ?? null;
        $report->longitude = $overrides['longitude'] ?? null;
        $report->private_location_details = $overrides['private_location_details'] ?? 'Dekat loker lantai 1';
        $report->private_identification_details = $overrides['private_identification_details'] ?? 'Gantungan kunci perak inisial R';
        $report->status = ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        return $report;
    }

    public function test_users_can_view_and_submit_claims_on_lost_and_found_reports(): void
    {
        Storage::fake('public');

        $category = Category::query()->create(['name' => 'Aksesoris', 'slug' => 'aksesoris']);
        $lostOwner = User::factory()->create(['name' => 'Pemilik Barang']);
        $finder = User::factory()->create(['name' => 'Penemu Barang']);
        $foundOwner = User::factory()->create(['name' => 'Pelapor Temuan']);
        $claimant = User::factory()->create(['name' => 'Pengklaim Barang']);

        $lostReport = $this->createReport($lostOwner, $category, ReportType::LOST);
        $foundReport = $this->createReport($foundOwner, $category, ReportType::FOUND);

        // Guest sees login prompt
        $this->get(route('lost.show', $lostReport->id))
            ->assertOk()
            ->assertSee('Masuk untuk Saya Menemukan Barang Ini');

        // Report owner cannot claim own report
        $this->actingAs($lostOwner)
            ->get(route('lost.show', $lostReport->id))
            ->assertOk()
            ->assertSee('Anda adalah pembuat laporan ini');

        $this->actingAs($lostOwner)
            ->from(route('lost.show', $lostReport->id))
            ->post(route('claims.store', $lostReport), [
                'ownership_proof' => 'Klaim sendiri tidak boleh',
            ])
            ->assertSessionHasErrors('claim');

        // Finder submits a claim on a LOST item report
        $this->actingAs($finder)
            ->get(route('lost.show', $lostReport->id))
            ->assertOk()
            ->assertSee('Saya Menemukan Barang Ini')
            ->assertSee('Formulir Klaim Penemuan Barang');

        $lostEvidence = UploadedFile::fake()->image('found-proof.jpg');
        $this->actingAs($finder)
            ->post(route('claims.store', $lostReport), [
                'ownership_proof' => 'Ada kartu mahasiswa dan stiker bintang di dalam dompet.',
                'claimant_message' => 'Saya amankan di pos satpam gedung utama.',
                'evidence' => $lostEvidence,
            ])
            ->assertRedirect(route('lost.show', $lostReport->id))
            ->assertSessionHas('success');

        $lostClaim = Claim::query()->where('report_id', $lostReport->id)->firstOrFail();
        $this->assertSame($finder->id, $lostClaim->claimant_id);
        $this->assertSame(ClaimStatus::PENDING, $lostClaim->status);
        $this->assertSame('Ada kartu mahasiswa dan stiker bintang di dalam dompet.', $lostClaim->ownership_proof);
        $this->assertSame('Saya amankan di pos satpam gedung utama.', $lostClaim->claimant_message);
        $this->assertNotNull($lostClaim->evidence_path);
        Storage::disk('public')->assertExists($lostClaim->evidence_path);

        // Duplicate active claim is blocked
        $this->actingAs($finder)
            ->post(route('claims.store', $lostReport), [
                'ownership_proof' => 'Kirim ulang klaim yang sama.',
            ])
            ->assertSessionHasErrors('claim');

        // Claimant submits a claim on a FOUND item report
        $this->actingAs($claimant)
            ->get(route('found.show', $foundReport->id))
            ->assertOk()
            ->assertSee('Ajukan Klaim Kepemilikan')
            ->assertSee('Formulir Klaim Kepemilikan Barang');

        $foundEvidence = UploadedFile::fake()->image('ownership-proof.png');
        $this->actingAs($claimant)
            ->post(route('claims.store', $foundReport), [
                'ownership_proof' => 'Gantungan kunci perak dengan inisial R dan baret di ujung.',
                'claimant_message' => 'Hilang sekitar pukul 14.00 WIB.',
                'evidence' => $foundEvidence,
            ])
            ->assertRedirect(route('found.show', $foundReport->id))
            ->assertSessionHas('success');

        $foundClaim = Claim::query()->where('report_id', $foundReport->id)->firstOrFail();
        $this->assertSame($claimant->id, $foundClaim->claimant_id);
        $this->assertSame(ClaimStatus::PENDING, $foundClaim->status);
        Storage::disk('public')->assertExists($foundClaim->evidence_path);
    }

    public function test_admin_can_verify_approve_reject_claims_and_send_notifications_to_both_users(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();
        $category = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $reporter = User::factory()->create(['name' => 'Budi Pelapor']);
        $claimant = User::factory()->create(['name' => 'Ani Pengklaim']);
        $otherClaimant = User::factory()->create(['name' => 'Citra Pengklaim']);

        $reportPhoto = UploadedFile::fake()->image('laptop.jpg')->store('found-items', 'public');
        $claimPhoto = UploadedFile::fake()->image('nota-laptop.jpg')->store('claim-evidences', 'public');

        $report = $this->createReport($reporter, $category, ReportType::FOUND, [
            'title' => 'Laptop Ultrabook Perak',
            'photo' => $reportPhoto,
            'latitude' => '-7.25750000',
            'longitude' => '112.75210000',
        ]);

        $claim = new Claim;
        $claim->report_id = $report->id;
        $claim->claimant_id = $claimant->id;
        $claim->status = ClaimStatus::PENDING;
        $claim->ownership_proof = 'Nomor seri ABC12345 dan stiker kampus di sudut kiri.';
        $claim->claimant_message = 'Siap menunjukkan KTP dan dus asli.';
        $claim->evidence_path = $claimPhoto;
        $claim->save();

        $rejectedClaim = new Claim;
        $rejectedClaim->report_id = $report->id;
        $rejectedClaim->claimant_id = $otherClaimant->id;
        $rejectedClaim->status = ClaimStatus::PENDING;
        $rejectedClaim->ownership_proof = 'Sepertinya mirip punya saya.';
        $rejectedClaim->save();

        // Admin views claims list
        $this->actingAs($admin)
            ->get(route('admin.claims.index'))
            ->assertOk()
            ->assertSee('Manajemen Klaim Barang')
            ->assertSee('Laptop Ultrabook Perak')
            ->assertSee('Ani Pengklaim')
            ->assertSee('Budi Pelapor')
            ->assertSee('Nomor seri ABC12345');

        // Admin views report detail with map, coordinates, report photo, and claim evidence photo
        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('storage/'.$reportPhoto, false)
            ->assertSee('storage/'.$claimPhoto, false)
            ->assertSee('-7.257500', false)
            ->assertSee('112.752100', false)
            ->assertSee('admin-report-detail-map', false);

        // Admin rejects the weak claim first
        $this->actingAs($admin)
            ->patch(route('admin.claims.reject', $rejectedClaim), [
                'review_notes' => 'Bukti ciri khusus tidak spesifik.',
            ])
            ->assertRedirect();

        $this->assertSame(ClaimStatus::REJECTED, $rejectedClaim->fresh()->status);
        $this->assertSame(ReportStatus::PUBLISHED, $report->fresh()->status);

        // Admin approves the valid claim
        Notification::fake();
        $this->actingAs($admin)
            ->patch(route('admin.claims.approve', $claim), [
                'review_notes' => 'Nomor seri dan nota cocok.',
            ])
            ->assertRedirect();

        $this->assertSame(ClaimStatus::APPROVED, $claim->fresh()->status);
        $this->assertSame($admin->id, $claim->fresh()->reviewed_by);
        $this->assertSame(ReportStatus::RESOLVED, $report->fresh()->status);

        Notification::assertSentTo(
            $claimant,
            ClaimMatchedNotification::class,
            fn (ClaimMatchedNotification $notification): bool => $notification->recipientRole === 'claimant'
        );
        Notification::assertSentTo(
            $reporter,
            ClaimMatchedNotification::class,
            fn (ClaimMatchedNotification $notification): bool => $notification->recipientRole === 'reporter'
        );
    }

    public function test_notifications_are_persisted_to_database_and_visible_on_user_dashboard(): void
    {
        $admin = $this->createAdmin();
        $category = Category::query()->create(['name' => 'Dokumen', 'slug' => 'dokumen']);
        $reporter = User::factory()->create(['name' => 'Dewi Pemilik']);
        $finder = User::factory()->create(['name' => 'Eko Penemu']);

        $lostReport = $this->createReport($reporter, $category, ReportType::LOST, [
            'title' => 'Dompet Kulit Biru',
        ]);

        $claim = new Claim;
        $claim->report_id = $lostReport->id;
        $claim->claimant_id = $finder->id;
        $claim->status = ClaimStatus::PENDING;
        $claim->ownership_proof = 'Ditemukan di parkiran utara.';
        $claim->save();

        $this->actingAs($admin)
            ->patch(route('admin.claims.approve', $claim))
            ->assertRedirect();

        $this->assertSame(1, $finder->notifications()->count());
        $this->assertSame(1, $reporter->notifications()->count());

        $this->actingAs($finder)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Klaim Penemuan Disetujui!')
            ->assertSee('Dompet Kulit Biru');

        $this->actingAs($reporter)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Klaim Barang Dinyatakan Cocok!')
            ->assertSee('Dompet Kulit Biru');
    }
}
