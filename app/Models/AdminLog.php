<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * AdminLog – PBI-03 Manajemen Log Admin (FR-09)
 * PIC: Earliyanza
 *
 * Satu baris = satu aksi admin. Diisi otomatis oleh listener RecordAdminLog
 * setiap kali modul admin memicu event AdminActionPerformed. Catatan bersifat
 * hanya-baca: tidak ada fitur ubah atau hapus log.
 *
 * Kode aksi berformat "modul.kata_kerja", mis. "kategori.tambah", "pengguna.nonaktif".
 */
class AdminLog extends Model
{
    use HasFactory;

    protected $table = 'admin_logs';

    protected $fillable = [
        'admin_id',
        'action',
        'description',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
    ];

    /** Zona waktu tampilan (data tersimpan dalam UTC). */
    public const TZ = 'Asia/Jakarta';

    /** Nama modul untuk tampilan dan filter. */
    public const MODULES = [
        'pengguna' => 'Pengguna',
        'role'     => 'Role & Hak Akses',
        'kategori' => 'Kategori Jasa',
        'voucher'  => 'Voucher/Promo',
        'moderasi' => 'Moderasi Konten',
        'laporan'  => 'Laporan Pengguna',
    ];

    /** Kata kerja aksi → bentuk pasif untuk judul. */
    private const VERBS = [
        'tambah'     => 'Ditambahkan',
        'ubah'       => 'Diperbarui',
        'hapus'      => 'Dihapus',
        'verifikasi' => 'Diverifikasi',
        'tolak'      => 'Ditolak',
        'aktif'      => 'Diaktifkan',
        'nonaktif'   => 'Dinonaktifkan',
        'hak_akses'  => 'Hak Akses Diperbarui',
    ];

    /** Ikon Material Symbols per modul. */
    private const ICONS = [
        'pengguna' => 'group',
        'role'     => 'admin_panel_settings',
        'kategori' => 'category',
        'voucher'  => 'confirmation_number',
        'moderasi' => 'shield_person',
        'laporan'  => 'flag',
    ];

    /** Waktu aksi dalam WIB. */
    public function getLocalTimeAttribute(): ?Carbon
    {
        return $this->created_at?->copy()->timezone(self::TZ)->locale('id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** Kode modul dari kode aksi, mis. "kategori". */
    public function getModuleAttribute(): string
    {
        return Str::before($this->action, '.');
    }

    public function getModuleLabelAttribute(): string
    {
        return self::MODULES[$this->module] ?? Str::headline($this->module);
    }

    public function getIconAttribute(): string
    {
        return self::ICONS[$this->module] ?? 'history';
    }

    /** Judul ramah, mis. "kategori.tambah" → "Kategori Ditambahkan". */
    public function getTitleAttribute(): string
    {
        $verb = Str::after($this->action, '.');

        $special = [
            'role.hak_akses'      => 'Hak Akses Role Diperbarui',
            'pengguna.verifikasi' => 'Mahasiswa Diverifikasi',
            'pengguna.tolak'      => 'Verifikasi Mahasiswa Ditolak',
            'pengguna.aktif'      => 'Akun Diaktifkan Kembali',
            'pengguna.nonaktif'   => 'Akun Dinonaktifkan',
            'laporan.ubah'        => 'Status Laporan Diperbarui',
        ];
        if (isset($special[$this->action])) {
            return $special[$this->action];
        }

        return isset(self::VERBS[$verb]) && $verb !== $this->action
            ? Str::headline($this->module) . ' ' . self::VERBS[$verb]
            : Str::headline(str_replace('.', ' ', $this->action));
    }

    /** Nama jenis target yang mudah dibaca. */
    public function getTargetLabelAttribute(): ?string
    {
        if (! $this->target_type) {
            return null;
        }

        $names = [
            'User' => 'Pengguna', 'Role' => 'Role', 'ServiceCategory' => 'Kategori',
            'Voucher' => 'Voucher', 'ModerasiKonten' => 'Moderasi',
        ];

        return ($names[$this->target_type] ?? Str::headline($this->target_type)) . ' #' . $this->target_id;
    }

    /** Filter daftar log dari query string (cari, modul, admin, rentang tanggal). */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['q'] ?? null, function ($q, $term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('description', 'like', $like)->orWhere('action', 'like', $like));
            })
            ->when($f['modul'] ?? null, fn ($q, $m) => $q->where('action', 'like', addcslashes($m, '%_\\') . '.%'))
            ->when($f['admin'] ?? null, fn ($q, $id) => $q->where('admin_id', (int) $id))
            // Tanggal diisi dalam WIB, sedangkan waktu tersimpan dalam UTC.
            ->when($f['dari'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, self::TZ)->startOfDay()->utc()))
            ->when($f['sampai'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, self::TZ)->endOfDay()->utc()));
    }
}
