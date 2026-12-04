<?php

namespace Tests\Feature;

use App\Events\AdminActionPerformed;
use App\Listeners\RecordAdminLog;
use App\Models\AdminLog;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * AdminLogTest – PBI-03 Manajemen Log Admin (FR-09)
 */
class AdminLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin SKENA', 'email' => 'admin@skena.test', 'password' => 'password123']);
    }

    #[Test]
    public function listener_terdaftar_untuk_event_aksi_admin(): void
    {
        Event::fake();
        Event::assertListening(AdminActionPerformed::class, RecordAdminLog::class);
    }

    #[Test]
    public function event_aksi_admin_dicatat_lengkap(): void
    {
        $admin = $this->admin();
        $target = ServiceCategory::create(['nama_kategori' => 'Desain']);

        $this->app->instance('request', \Illuminate\Http\Request::create('/', 'POST', server: ['REMOTE_ADDR' => '10.0.0.7', 'HTTP_USER_AGENT' => 'PHPUnit Browser']));

        AdminActionPerformed::dispatch($admin, 'kategori.tambah', 'Menambah kategori "Desain"', $target);

        $log = AdminLog::sole();
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame('kategori.tambah', $log->action);
        $this->assertSame('Menambah kategori "Desain"', $log->description);
        $this->assertSame('ServiceCategory', $log->target_type);
        $this->assertSame($target->id, $log->target_id);
        $this->assertSame('10.0.0.7', $log->ip_address);
        $this->assertSame('PHPUnit Browser', $log->user_agent);
        $this->assertTrue($log->admin->is($admin));
    }

    #[Test]
    public function event_tanpa_target_tetap_dicatat(): void
    {
        AdminActionPerformed::dispatch($this->admin(), 'sistem.cadangan', 'Menjalankan backup database');

        $log = AdminLog::sole();
        $this->assertNull($log->target_type);
        $this->assertNull($log->target_id);
    }
}
