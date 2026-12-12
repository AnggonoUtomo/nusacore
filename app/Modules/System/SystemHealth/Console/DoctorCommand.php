<?php

namespace App\Modules\System\SystemHealth\Console;

use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use Illuminate\Console\Command;

class DoctorCommand extends Command
{
    protected $signature = 'nusacore:doctor {--json : Keluaran terstruktur tanpa rahasia}';

    protected $description = 'Memeriksa kesehatan sistem tanpa memperbaiki atau memulai ulang layanan.';

    public function handle(SystemDiagnostics $diagnostics): int
    {
        $report = $diagnostics->inspect();
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $labels = ['healthy' => 'Sehat', 'warning' => 'Peringatan', 'critical' => 'Kritis'];
            $this->table(['Pemeriksaan', 'Status', 'Keterangan', 'Tindak lanjut'], array_map(fn ($c) => [$c['name'], $labels[$c['status']], $c['message'], $c['advice']], $report['checks']));
            $this->line('Pemeriksaan hanya baca; tidak ada layanan diperbaiki atau data dihapus.');
        }

        return $report['summary']['critical'] ? self::FAILURE : self::SUCCESS;
    }
}
