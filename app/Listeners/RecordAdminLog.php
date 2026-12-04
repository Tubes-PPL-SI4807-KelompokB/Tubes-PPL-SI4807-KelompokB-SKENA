<?php

namespace App\Listeners;

use App\Events\AdminActionPerformed;
use App\Models\AdminLog;
use Illuminate\Support\Str;

/**
 * PBI-03 Manajemen Log Admin — mencatat setiap AdminActionPerformed ke admin_logs,
 * lengkap dengan target (jenis + id), alamat IP, dan user agent peramban admin.
 */
class RecordAdminLog
{
    public function handle(AdminActionPerformed $event): void
    {
        $request = request();

        AdminLog::create([
            'admin_id'    => $event->admin->id,
            'action'      => Str::limit($event->action, 100, ''),
            'description' => $event->description,
            'target_type' => $event->target ? class_basename($event->target) : null,
            'target_id'   => $event->target?->getKey(),
            'ip_address'  => $request?->ip(),
            'user_agent'  => $request?->userAgent() ? Str::limit($request->userAgent(), 500, '') : null,
        ]);
    }
}
