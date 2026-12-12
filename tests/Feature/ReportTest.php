<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
            'password'          => 'password123',
            'email_verified_at' => now(),
        ]);
    }

    private function makeReport(): Report
    {
        return Report::create([]);
    }


    public function user_can_view_reports(): void
    {
        $user = $this->makeUser();

        $report = $this->makeReport();

        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        $response->assertStatus(200);
        $response->assertSee($report->id);
    }


    public function user_can_view_create_report_page(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('reports.create'));

        $response->assertStatus(200);
        $response->assertViewIs('reports.create');
    }


    public function user_can_create_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->post(route('reports.store'));

        $response->assertRedirect(route('reports.index'));

        $this->assertDatabaseCount('reports', 1);
    }


    public function user_can_view_report_detail(): void
    {
        $user = $this->makeUser();

        $report = $this->makeReport();

        $response = $this->actingAs($user)
            ->get(route('reports.show', $report->id));

        $response->assertStatus(200);
        $response->assertViewIs('reports.show');
        $response->assertSee($report->id);
    }


    public function user_can_view_edit_report_page(): void
    {
        $user = $this->makeUser();

        $report = $this->makeReport();

        $response = $this->actingAs($user)
            ->get(route('reports.edit', $report->id));

        $response->assertStatus(200);
        $response->assertViewIs('reports.edit');
    }


    public function user_can_update_report(): void
    {
        $user = $this->makeUser();

        $report = $this->makeReport();

        $oldUpdatedAt = $report->updated_at;

        $this->travel(1)->seconds();

        $response = $this->actingAs($user)
            ->put(route('reports.update', $report->id));

        $response->assertRedirect(route('reports.index'));

        $report->refresh();

        $this->assertTrue(
            $report->updated_at->greaterThan($oldUpdatedAt)
        );
    }


    public function user_can_delete_report(): void
    {
        $user = $this->makeUser();

        $report = $this->makeReport();

        $response = $this->actingAs($user)
            ->delete(route('reports.destroy', $report->id));

        $response->assertRedirect(route('reports.index'));

        $this->assertDatabaseMissing('reports', [
            'id' => $report->id,
        ]);
    }


    public function guest_cannot_access_reports(): void
    {
        $response = $this->get(route('reports.index'));

        $response->assertRedirect(route('login'));
    }


    public function user_cannot_view_nonexistent_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('reports.show', 99999));

        $response->assertNotFound();
    }


    public function user_cannot_edit_nonexistent_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('reports.edit', 99999));

        $response->assertNotFound();
    }


    public function user_cannot_delete_nonexistent_report(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->delete(route('reports.destroy', 99999));

        $response->assertNotFound();
    }
}