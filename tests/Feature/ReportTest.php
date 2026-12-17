<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function makeUser(): User
    {
        $this->seq++;

        return User::create([
            'name'              => "Mahasiswa {$this->seq}",
            'email'             => "mhs{$this->seq}@student.telkomuniversity.ac.id",
            'password'          => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);
    }

    private function makeReport(User $user): Report
    {
        return Report::create([
            'reporter_id'  => $user->id,
            'content_type' => 'review',
            'content_id'   => 1,
            'reason'       => 'Konten tidak sesuai',
            'description'  => 'Laporan untuk pengujian.',
            'status'       => 'baru',
        ]);
    }

    #[Test]
    public function user_can_view_reports(): void
    {
        $user = $this->makeUser();
        $report = $this->makeReport($user);

        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        $response->assertStatus(200);
        $response->assertSee($report->id);
    }

    #[Test]
    public function user_can_view_create_report_page(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('reports.create'));

        $response->assertStatus(200);
        $response->assertViewIs('reports.create');
    }

    #[Test]
    public function user_can_create_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->post(route('reports.store'), [
                'content_type' => 'review',
                'content_id'   => 1,
                'reason'       => 'Konten tidak sesuai',
                'description'  => 'Laporan untuk pengujian.',
            ]);

        $response->assertRedirect(route('reports.index'));

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $user->id,
            'reason'      => 'Konten tidak sesuai',
        ]);
    }

    #[Test]
    public function user_can_view_report_detail(): void
    {
        $user = $this->makeUser();
        $report = $this->makeReport($user);

        $response = $this->actingAs($user)
            ->get(route('reports.show', $report->id));

        $response->assertStatus(200);
        $response->assertViewIs('reports.show');
        $response->assertSee($report->id);
    }

    #[Test]
    public function user_can_view_edit_report_page(): void
    {
        $user = $this->makeUser();
        $report = $this->makeReport($user);

        $response = $this->actingAs($user)
            ->get(route('reports.edit', $report->id));

        $response->assertStatus(200);
        $response->assertViewIs('reports.edit');
    }

    #[Test]
    public function user_can_update_report(): void
    {
        $user = $this->makeUser();
        $report = $this->makeReport($user);

        $response = $this->actingAs($user)
            ->put(route('reports.update', $report->id), [
                'content_type' => 'review',
                'content_id'   => 1,
                'reason'       => 'Alasan diperbarui',
                'description'  => 'Deskripsi diperbarui.',
            ]);

        $response->assertRedirect(route('reports.index'));

        $this->assertDatabaseHas('reports', [
            'id'     => $report->id,
            'reason' => 'Alasan diperbarui',
        ]);
    }

    #[Test]
    public function user_can_delete_report(): void
    {
        $user = $this->makeUser();
        $report = $this->makeReport($user);

        $response = $this->actingAs($user)
            ->delete(route('reports.destroy', $report->id));

        $response->assertRedirect(route('reports.index'));

        $this->assertDatabaseMissing('reports', [
            'id' => $report->id,
        ]);
    }

    #[Test]
    public function guest_cannot_access_reports(): void
    {
        $response = $this->get(route('reports.index'));

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function user_cannot_view_nonexistent_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('reports.show', 99999));

        $response->assertNotFound();
    }

    #[Test]
    public function user_cannot_edit_nonexistent_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('reports.edit', 99999));

        $response->assertNotFound();
    }

    #[Test]
    public function user_cannot_delete_nonexistent_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->delete(route('reports.destroy', 99999));

        $response->assertNotFound();
    }
}