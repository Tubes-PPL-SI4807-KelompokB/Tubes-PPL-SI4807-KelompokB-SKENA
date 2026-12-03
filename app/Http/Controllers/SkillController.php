<?php

namespace App\Http\Controllers;

use App\Http\Requests\SkillRequest;
use App\Models\Skill;
use App\Models\UserSkill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * SkillController – PBI-02 Manajemen Skill (FR-08)
 * PIC: Earliyanza
 *
 * Sesuai Claude Design "PBI-02 Skill":
 * p02-1 daftar skill (cari, filter kategori, tandai unggulan),
 * p02-2 slide-over tambah/ubah skill, p02-3 modal hapus, keadaan kosong, galat, toast.
 * Form tambah/ubah dan konfirmasi hapus tampil di halaman daftar.
 */
class SkillController extends Controller
{
    public function index(Request $request)
    {
        $userId   = $request->user()->id;
        $category = in_array($request->input('kategori'), Skill::CATEGORIES, true) ? $request->input('kategori') : null;
        $search   = trim((string) $request->input('q'));

        $skills = UserSkill::with('skill')
            ->where('user_id', $userId)
            ->when($category, fn ($q) => $q->whereHas('skill', fn ($s) => $s->where('category', $category)))
            ->when($search !== '', fn ($q) => $q->whereHas('skill', fn ($s) => $s->where('name', 'like', "%{$search}%")))
            ->orderByDesc('is_featured')
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        $counts = UserSkill::where('user_id', $userId)
            ->selectRaw('count(*) as total, sum(case when is_featured = 1 then 1 else 0 end) as featured')
            ->first();

        return view('skills.index', [
            'skills'   => $skills,
            'category' => $category,
            'search'   => $search,
            'total'    => (int) $counts->total,
            'featured' => (int) $counts->featured,
        ]);
    }

    /** Form tambah tampil sebagai slide-over di halaman daftar. */
    public function create()
    {
        return redirect()->route('skills.index', ['tambah' => 1]);
    }

    public function store(SkillRequest $request)
    {
        $userSkill = new UserSkill(['user_id' => $request->user()->id]);
        $this->fill($userSkill, $request)->save();

        return redirect()->route('skills.index')
            ->with('success', "Skill \"{$userSkill->skill->name}\" berhasil disimpan");
    }

    public function update(SkillRequest $request, UserSkill $skill)
    {
        Gate::authorize('update', $skill);

        $this->fill($skill, $request)->save();

        return redirect()->route('skills.index')
            ->with('success', "Skill \"{$skill->skill->name}\" berhasil diperbarui");
    }

    /** Tombol "Unggulan" di kartu skill. */
    public function toggleFeatured(UserSkill $skill)
    {
        Gate::authorize('update', $skill);

        $skill->update(['is_featured' => ! $skill->is_featured]);
        $name = $skill->skill->name;

        return back()->with('success', $skill->is_featured
            ? "\"{$name}\" ditandai sebagai skill unggulan"
            : "\"{$name}\" tidak lagi menjadi skill unggulan");
    }

    public function destroy(UserSkill $skill)
    {
        Gate::authorize('delete', $skill);

        $name = $skill->skill->name;
        if ($skill->proof_path) {
            Storage::disk('public')->delete($skill->proof_path);
        }
        $skill->delete();

        return redirect()->route('skills.index')->with('success', "Skill \"{$name}\" berhasil dihapus");
    }

    private function fill(UserSkill $userSkill, SkillRequest $request): UserSkill
    {
        $data  = $request->validated();
        $skill = Skill::findOrCreateByName($data['name'], $data['category']);

        $userSkill->fill([
            'skill_id'    => $skill->id,
            'proficiency' => $data['proficiency'],
            'is_featured' => $request->boolean('is_featured'),
        ])->setExperience($request->experienceMonths());

        if ($request->hasFile('proof')) {
            $old = $userSkill->proof_path;
            $file = $request->file('proof');
            $userSkill->proof_path = $file->store('skills', 'public');
            $userSkill->proof_name = mb_substr($file->getClientOriginalName(), 0, 255);
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $userSkill->setRelation('skill', $skill);

        return $userSkill;
    }
}
