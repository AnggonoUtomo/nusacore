<?php

namespace App\Modules\System\Impersonation\Http\Web;

use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Application\Queries\ImpersonationTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImpersonationController
{
    public function index(Request $request, ImpersonationTable $sessions): Response
    {
        return Inertia::render('System/Impersonation/Index', ['table' => fn () => $sessions->for($request), 'targets' => fn () => $sessions->targets($request->user()), 'summary' => fn () => $sessions->summary($request->user())]);
    }

    public function store(Request $request, StartImpersonation $start): RedirectResponse
    {
        $data = $request->validate(['target_user_id' => 'required|ulid', 'mode' => 'required|in:read_only,controlled_write',
            'reason' => ['required', 'string', 'min:10', 'max:500', 'regex:/[\pL]{3,}/u']],
            ['required' => 'Isian :attribute wajib diisi.', 'min' => ':attribute minimal :min karakter.', 'max' => ':attribute maksimal :max karakter.', 'regex' => 'Isi alasan yang bermakna.', 'in' => 'Pilihan :attribute tidak sah.', 'ulid' => 'Pilih target yang sah.'],
            ['target_user_id' => 'target pengguna', 'mode' => 'mode', 'reason' => 'alasan']);
        $data['reason'] = trim($data['reason']);
        validator($data, ['reason' => 'min:10'], ['min' => 'Alasan minimal 10 karakter setelah spasi dirapikan.'])->validate();
        $start->execute($request, $data);

        return to_route('dashboard', [], 303);
    }

    public function stop(): RedirectResponse
    {
        // Middleware menutup marker server sebelum handler; pengulangan tetap aman.
        return to_route('dashboard', [], 303);
    }
}
