<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class NotificationTest extends TestCase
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

    private function makeNotification(
        User $user,
        array $attributes = []
    ): Notification {
        return Notification::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Notifikasi Pengujian',
            'message' => 'Pesan untuk pengujian.',
            'type' => 'pesanan',
            'is_read' => false,
        ], $attributes));
    }

    #[Test]
    public function user_can_view_notifications(): void
    {
        $user = $this->makeUser();

        $this->makeNotification($user, [
            'title' => 'Pesanan Baru',
        ]);

        $response = $this->actingAs($user)
            ->get(route('notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('Pesanan Baru');
    }

    #[Test]
    public function user_cannot_view_other_users_notifications(): void
    {
        $user1 = $this->makeUser();
        $user2 = $this->makeUser();

        $this->makeNotification($user2, [
            'title' => 'Notifikasi Rahasia',
        ]);

        $response = $this->actingAs($user1)
            ->get(route('notifications.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Notifikasi Rahasia');
    }

    #[Test]
    public function user_can_mark_notification_as_read(): void
    {
        $user = $this->makeUser();
        $notification = $this->makeNotification($user);

        $response = $this->actingAs($user)
            ->patch(route('notifications.update', $notification->id));

        $response->assertRedirect(route('notifications.index'));

        $notification->refresh();

        $this->assertTrue($notification->is_read);
        $this->assertNotNull($notification->read_at);
    }

    #[Test]
    public function user_can_mark_all_notifications_as_read(): void
    {
        $user = $this->makeUser();

        $notification1 = $this->makeNotification($user);
        $notification2 = $this->makeNotification($user);

        $response = $this->actingAs($user)
            ->patch(route('notifications.readAll'));

        $response->assertRedirect(route('notifications.index'));

        foreach ([$notification1, $notification2] as $notification) {
            $notification->refresh();

            $this->assertTrue($notification->is_read);
            $this->assertNotNull($notification->read_at);
        }
    }

    #[Test]
    public function user_can_delete_own_notification(): void
    {
        $user = $this->makeUser();
        $notification = $this->makeNotification($user);

        $response = $this->actingAs($user)
            ->delete(route('notifications.destroy', $notification->id));

        $response->assertRedirect(route('notifications.index'));

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
        ]);
    }

    #[Test]
    public function user_cannot_delete_other_users_notification(): void
    {
        $user1 = $this->makeUser();
        $user2 = $this->makeUser();

        $notification = $this->makeNotification($user2);

        $response = $this->actingAs($user1)
            ->delete(route('notifications.destroy', $notification->id));

        $response->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
        ]);
    }

    #[Test]
    public function user_can_delete_all_read_notifications(): void
    {
        $user = $this->makeUser();

        $readNotification = $this->makeNotification($user, [
            'is_read' => true,
            'read_at' => now(),
        ]);

        $unreadNotification = $this->makeNotification($user, [
            'is_read' => false,
        ]);

        $response = $this->actingAs($user)
            ->delete(route('notifications.destroyRead'));

        $response->assertRedirect(route('notifications.index'));

        $this->assertDatabaseMissing('notifications', [
            'id' => $readNotification->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $unreadNotification->id,
        ]);
    }

    #[Test]
    public function user_can_filter_unread_notifications(): void
    {
        $user = $this->makeUser();

        $this->makeNotification($user, [
            'title' => 'Notifikasi Belum Dibaca',
            'is_read' => false,
        ]);

        $this->makeNotification($user, [
            'title' => 'Notifikasi Sudah Dibaca',
            'is_read' => true,
            'read_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->get(route('notifications.index', [
                'status' => 'unread',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Notifikasi Belum Dibaca');
        $response->assertDontSee('Notifikasi Sudah Dibaca');
    }

    #[Test]
    public function user_can_filter_notifications_by_type(): void
    {
        $user = $this->makeUser();

        $this->makeNotification($user, [
            'title' => 'Notifikasi Pesanan',
            'type' => 'pesanan',
        ]);

        $this->makeNotification($user, [
            'title' => 'Notifikasi Pembayaran',
            'type' => 'pembayaran',
        ]);

        $response = $this->actingAs($user)
            ->get(route('notifications.index', [
                'type' => 'pesanan',
            ]));

        $response->assertStatus(200);

        $response->assertViewHas('notifications', function ($notifications) {
            return $notifications->count() === 1
                && $notifications->first()->title === 'Notifikasi Pesanan'
                && $notifications->first()->type === 'pesanan';
        });
    }

    #[Test]
    public function filter_jenis_mencocokkan_tipe_asli_dari_modul_lain(): void
    {
        $user = $this->makeUser();

        foreach ([
            'request_baru'         => 'Request masuk',
            'work_progress'        => 'Status pengerjaan',
            'pembayaran_masuk'     => 'Bukti bayar masuk',
            'pembayaran_lunas'     => 'Pembayaran lunas',
            'negosiasi_disepakati' => 'Negosiasi sepakat',
            'message'              => 'Pesan baru',
            'review'               => 'Ulasan baru',
        ] as $type => $title) {
            $this->makeNotification($user, ['type' => $type, 'title' => $title]);
        }

        $titlesFor = function (string $category) use ($user) {
            $response = $this->actingAs($user)
                ->get(route('notifications.index', ['type' => $category]))
                ->assertOk();

            return $response->viewData('notifications')->pluck('title')->sort()->values()->all();
        };

        $this->assertSame(['Request masuk', 'Status pengerjaan'], $titlesFor('pesanan'));
        $this->assertSame(['Bukti bayar masuk', 'Pembayaran lunas'], $titlesFor('pembayaran'));
        $this->assertSame(['Negosiasi sepakat'], $titlesFor('negosiasi'));
        $this->assertSame(['Pesan baru'], $titlesFor('pesan'));
        $this->assertSame(['Ulasan baru'], $titlesFor('lainnya'));

        // Jenis tak dikenal diabaikan: semua notifikasi tetap tampil.
        $this->assertCount(7, $titlesFor('ngawur'));
    }

    #[Test]
    public function jenis_ditampilkan_dengan_label_dan_filter_kosong_punya_pesan_sendiri(): void
    {
        $user = $this->makeUser();
        $this->makeNotification($user, ['type' => 'pembayaran_masuk', 'title' => 'Bukti bayar masuk']);

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pembayaran Masuk')
            ->assertDontSee('Pembayaran_masuk');

        $this->actingAs($user)->get(route('notifications.index', ['type' => 'negosiasi']))
            ->assertOk()
            ->assertSee('Tidak ada notifikasi yang cocok')
            ->assertDontSee('Belum ada notifikasi');
    }

    #[Test]
    public function user_cannot_delete_other_users_notifications_in_bulk(): void
    {
        $user1 = $this->makeUser();
        $user2 = $this->makeUser();

        $notification = $this->makeNotification($user2, [
            'is_read' => true,
            'read_at' => now(),
        ]);

        $response = $this->actingAs($user1)
            ->delete(route('notifications.destroyRead'));

        $response->assertRedirect(route('notifications.index'));

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
        ]);
    }

    #[Test]
    public function guest_cannot_access_notifications(): void
    {
        $response = $this->get(route('notifications.index'));

        $response->assertRedirect(route('login'));
    }
}