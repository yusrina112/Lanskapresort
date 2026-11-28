<?php

namespace App\Console\Commands;

use App\Contracts\WhatsAppSender;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendMonthlyReport extends Command
{
    protected $signature = 'villa:send-monthly-report
                            {--month= : Periode YYYY-MM (default: bulan lalu)}
                            {--no-send : Hanya hitung & simpan, jangan kirim WhatsApp}';

    protected $description = 'Hitung laporan untung/rugi bulanan dan kirim ringkasannya ke WhatsApp pemilik';

    public function handle(ReportService $reports, WhatsAppSender $wa): int
    {
        $period = $this->option('month')
            ? Carbon::createFromFormat('Y-m', $this->option('month'))->startOfMonth()
            : now()->subMonthNoOverflow()->startOfMonth();

        $report = $reports->build($period->year, $period->month);
        $this->line($reports->summaryText($report));

        if ($this->option('no-send')) {
            return self::SUCCESS;
        }

        if (! $reports->send($report, $wa)) {
            $this->error('Gagal mengirim ke WhatsApp pemilik (cek owner_phone di Pengaturan dan konfigurasi WhatsApp).');

            return self::FAILURE;
        }

        $this->info('Terkirim ke '.$report->sent_to);

        return self::SUCCESS;
    }
}
