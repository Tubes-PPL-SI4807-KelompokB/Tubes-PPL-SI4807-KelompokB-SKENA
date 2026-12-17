<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


/**
 * ModerasiKonten – PBI-03 Manajemen Log Admin (FR-09), bagian moderasi konten.
 * PIC: Earliyanza
 *
 * Satu baris = satu keputusan admin atas sebuah konten (jasa, portofolio, ulasan):
 * tetap ditampilkan, disembunyikan, atau dihapus. Modul pemilik konten cukup MEMBACA
 * keputusan terbaru lewat ModerasiKonten::hiddenIds() — tabel konten milik PBI lain
 * tidak diubah dari sini.
 */
class ModerasiKonten extends Model
{
    use HasFactory;

    protected $table = 'moderasi_konten';

    protected $fillable = [
        'report_id',
        'moderator_id',
        'content_type',
        'content_id',
        'action',
        'reason',
        'status',
        'moderated_at',
    ];

    protected function casts(): array
    {
        return [
            'moderated_at' => 'datetime',
        ];
    }

    // Status moderasi (CLAUDE.md: tampil, disembunyikan, dihapus)
    public const TAMPIL        = 'tampil';
    public const DISEMBUNYIKAN = 'disembunyikan';
    public const DIHAPUS       = 'dihapus';

    public const STATUSES = [self::TAMPIL, self::DISEMBUNYIKAN, self::DIHAPUS];

    public const STATUS_LABELS = [
        self::TAMPIL        => 'Tampil',
        self::DISEMBUNYIKAN => 'Disembunyikan',
        self::DIHAPUS       => 'Dihapus',
    ];

    /** Kata kerja yang disimpan di kolom action untuk setiap status. */
    public const ACTIONS = [
        self::TAMPIL        => 'tampilkan',
        self::DISEMBUNYIKAN => 'sembunyikan',
        self::DIHAPUS       => 'hapus',
    ];

    /**
     * Jenis konten yang bisa dimoderasi → [label, model, kolom judul].
     */
    public const TYPES = [
        'service'   => ['Jasa', Service::class, 'judul'],
        'portfolio' => ['Portofolio', Portfolio::class, 'title'],
        'review'    => ['Ulasan', Review::class, 'comment'],
    ];

    public function moderator()
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }

    public function report()
    {
        return $this->belongsTo(Report::class, 'report_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->content_type][0] ?? ucfirst((string) $this->content_type);
    }

    /** Model konten yang dimoderasi (null bila sudah tidak ada). */
    public function content(): ?Model
    {
        [, $class] = self::TYPES[$this->content_type] ?? [null, null];

        return $class ? $class::find($this->content_id) : null;
    }

    /** Ringkasan teks konten untuk ditampilkan di daftar. */
    public static function describe(?Model $content, string $type): ?string
    {
        if (! $content) {
            return null;
        }

        $column = self::TYPES[$type][2] ?? null;
        $text = $column ? trim((string) $content->{$column}) : '';

        if ($type === 'review') {
            return '★' . $content->rating . ($text !== '' ? ' · “' . $text . '”' : '');
        }

        return $text !== '' ? $text : self::TYPES[$type][0] . ' #' . $content->getKey();
    }

    /**
     * Muat ringkasan konten untuk banyak keputusan sekaligus (menghindari N+1).
     *
     * @param  iterable<self>  $items
     */
    public static function attachContent(iterable $items): void
    {
        $byType = collect($items)->groupBy('content_type');

        foreach ($byType as $type => $group) {
            [, $class] = self::TYPES[$type] ?? [null, null];
            $found = $class ? $class::whereIn('id', $group->pluck('content_id')->unique())->get()->keyBy('id') : collect();

            foreach ($group as $item) {
                $item->setRelation('contentModel', $found->get($item->content_id));
                $item->setAttribute('content_summary', self::describe($found->get($item->content_id), $type));
            }
        }
    }

    /** Hanya keputusan terbaru untuk suatu konten yang berlaku. */
    public function isLatest(): bool
    {
        return ! self::where('content_type', $this->content_type)
            ->where('content_id', $this->content_id)
            ->where('id', '>', $this->id)
            ->exists();
    }

    /** Keputusan terbaru per konten. */
    public function scopeLatestPerContent(Builder $q): Builder
    {
        return $q->whereIn('id', self::query()
            ->selectRaw('MAX(id)')
            ->groupBy('content_type', 'content_id'));
    }

    /**
     * ID konten yang keputusan terbarunya disembunyikan/dihapus.
     * Dipakai modul pemilik konten untuk menyaring tampilan publik, mis.
     * Service::whereNotIn('id', ModerasiKonten::hiddenIds('service')).
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public static function hiddenIds(string $type): \Illuminate\Support\Collection
    {
        return self::latestPerContent()
            ->where('content_type', $type)
            ->whereIn('status', [self::DISEMBUNYIKAN, self::DIHAPUS])
            ->pluck('content_id');
    }
}
