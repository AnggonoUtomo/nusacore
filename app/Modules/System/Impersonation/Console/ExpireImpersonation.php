<?php

namespace App\Modules\System\Impersonation\Console;

use App\Modules\System\Impersonation\Application\Actions\EndImpersonation;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use Illuminate\Console\Command;

class ExpireImpersonation extends Command
{
    protected $signature = 'nusacore:impersonation-expire';

    protected $description = 'Mengakhiri penanda impersonasi yang sudah kedaluwarsa tanpa menghapus riwayat.';

    public function handle(EndImpersonation $end): int
    {
        $count = 0;
        foreach (ImpersonationSession::whereNull('ended_at')->where('expires_at', '<=', now()->utc()->toIso8601String())->orderBy('id')->limit(1000)->pluck('id') as $id) {
            $end->execute($id, 'expired');
            $count++;
        }
        $this->info('Penanda kedaluwarsa diproses: '.$count.'.');

        return self::SUCCESS;
    }
}
