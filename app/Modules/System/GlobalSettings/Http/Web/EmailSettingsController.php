<?php

namespace App\Modules\System\GlobalSettings\Http\Web;

use App\Modules\System\GlobalSettings\Application\ConfiguredMail;
use App\Modules\System\GlobalSettings\Application\EmailSettings;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\GlobalSettings\Mail\ConnectionTestMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailSettingsController
{
    public function update(Request $request, EmailSettings $settings): RedirectResponse
    {
        $input = $request->except('_token', '_method');
        $settings->update($request->user(), $input);

        return to_route('settings.index', ['section' => 'email'], 303);
    }

    public function test(Request $request, EmailSettings $settings, ConfiguredMail $mail): RedirectResponse
    {
        Gate::authorize('manageEmail', GlobalSetting::class);
        if (array_diff(array_keys($request->except('_token')), ['version'])) {
            throw ValidationException::withMessages(['recipient' => 'Uji kirim hanya ditujukan ke email akun Anda sendiri.']);
        }
        $data = $request->validate(['version' => 'required|string|size:64']);
        if (! hash_equals($settings->version(), $data['version'])) {
            throw ValidationException::withMessages(['version' => 'Simpan atau muat ulang konfigurasi email sebelum menguji.']);
        }
        try {
            $mail->send(new ConnectionTestMail, $request->user()->email, $request->user()->name);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Uji layanan email gagal.', ['exception_type' => get_class($exception)]);
            throw ValidationException::withMessages(['mail' => 'Email belum terkirim. Periksa layanan, host, port, TLS dan kredensial lalu coba lagi.']);
        }

        return to_route('settings.index', ['section' => 'email'], 303);
    }
}
