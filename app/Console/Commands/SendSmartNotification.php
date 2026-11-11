<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Attendance;
use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SendSmartNotification extends Command
{
    protected $signature = 'notify:smart-attendance {--test} {--user=} {--type=}';
    protected $description = 'Kirim notifikasi pengingat absen otomatis via Firebase Cloud Messaging';

    public function handle()
    {
        $this->info('Fitur pengingat absensi otomatis telah dinonaktifkan.');
        return 0;
    }
}
