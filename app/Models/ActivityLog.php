<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['actor_role_snapshot', 'action', 'subject_type', 'subject_id', 'metadata'])]
#[Hidden(['actor_id', 'subject_type', 'subject_id', 'metadata'])]
class ActivityLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Mencatat aktivitas administrasi secara konsisten.
     */
    public static function record(User $actor, string $action, ?Model $subject = null, array $metadata = []): self
    {
        $log = new self;
        $log->actor_id = $actor->id;
        $log->actor_role_snapshot = $actor->role instanceof \BackedEnum ? $actor->role->value : (string) $actor->role;
        $log->action = $action;
        if ($subject !== null) {
            $log->subject_type = $subject->getMorphClass();
            $log->subject_id = $subject->getKey();
        }
        $log->metadata = $metadata;
        $log->save();

        return $log;
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'admin.report.status_updated' => 'Memperbarui status laporan',
            'admin.report.archived' => 'Mengarsipkan laporan',
            'admin.user.status_updated' => 'Memperbarui status akun pengguna',
            'admin.category.created' => 'Menambahkan kategori baru',
            'admin.category.updated' => 'Mengubah data kategori',
            'admin.category.toggled' => 'Mengubah status aktif kategori',
            'admin.claim.approved' => 'Menyetujui klaim barang',
            'admin.claim.rejected' => 'Menolak klaim barang',
            'admin.claim.completed' => 'Mengonfirmasi serah terima barang selesai',
            'claim.completed' => 'Mengonfirmasi barang telah diterima (Selesai)',
            'admin.flag.resolved' => 'Menindak laporan mencurigakan',
            'admin.flag.dismissed' => 'Menandai laporan mencurigakan sebagai aman',
            'admin.match.scanned' => 'Menjalankan pemindaian otomatis SmartMatch',
            'admin.match.accepted' => 'Mengonfirmasi kecocokan SmartMatch',
            'admin.match.rejected' => 'Menolak kecocokan SmartMatch',
            default => ucfirst(str_replace(['.', '_'], ' ', $this->action)),
        };
    }

    public function summaryText(): string
    {
        $parts = [];
        $meta = $this->metadata ?? [];

        if (! empty($meta['title'])) {
            $parts[] = 'Laporan: '.$meta['title'];
        } elseif (! empty($meta['name'])) {
            $parts[] = 'Target: '.$meta['name'];
        }

        if (! empty($meta['from']) && ! empty($meta['to'])) {
            $parts[] = '('.self::translateStatusKey((string) $meta['from']).' → '.self::translateStatusKey((string) $meta['to']).')';
        }

        return implode(' ', $parts);
    }

    private static function translateStatusKey(string $key): string
    {
        return match (strtolower($key)) {
            'draft' => 'Menunggu Verifikasi',
            'published' => 'Aktif',
            'resolved' => 'Dikembalikan',
            'closed' => 'Ditutup',
            'rejected' => 'Ditolak',
            'active' => 'Aktif',
            'suspended' => 'Dinonaktifkan',
            'pending' => 'Menunggu Verifikasi',
            'approved' => 'Disetujui',
            'completed' => 'Selesai',
            'open' => 'Perlu Tinjauan',
            'dismissed' => 'Diabaikan',
            default => $key,
        };
    }
}
