<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Skill – PBI-02 Manajemen Skill (FR-08)
 * PIC: Earliyanza
 *
 * Katalog nama skill per kategori. Kepemilikan skill oleh mahasiswa
 * (tingkat kemahiran, pengalaman, bukti, unggulan) ada di UserSkill.
 */
class Skill extends Model
{
    use HasFactory;

    /** Kategori skill sesuai desain PBI-02 (filter & pilihan form). */
    public const CATEGORIES = ['Desain', 'Tutor', 'Video', 'Web', 'Dokumen'];

    protected $table = 'skills';

    protected $fillable = ['name', 'category'];

    public function userSkills()
    {
        return $this->hasMany(UserSkill::class);
    }

    /** Rapikan spasi agar "Desain  PPT" dan "Desain PPT" dianggap skill yang sama. */
    public static function normalizeName(string $name): string
    {
        return Str::squish($name);
    }

    /** Cari skill di katalog tanpa membedakan huruf besar/kecil, buat jika belum ada. */
    public static function findOrCreateByName(string $name, string $category): self
    {
        $name = self::normalizeName($name);

        return self::where('category', $category)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first()
            ?? self::create(['name' => $name, 'category' => $category]);
    }
}
