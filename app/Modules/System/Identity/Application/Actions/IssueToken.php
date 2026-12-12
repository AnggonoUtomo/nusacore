<?php

namespace App\Modules\System\Identity\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordSecurityAudit;
use App\Modules\System\Identity\Domain\TokenCapabilities;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class IssueToken
{
    public function execute(User $actor, array $input, string $source, ?PersonalAccessToken $parent = null): NewAccessToken
    {
        Gate::forUser($actor)->authorize('create', PersonalAccessToken::class);
        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:80'],
            'abilities' => ['required', 'array', 'list', 'min:1', 'max:'.TokenCapabilities::MAX_ABILITIES],
            'abilities.*' => ['required', 'string', 'distinct', Rule::in(TokenCapabilities::allowedFor($actor))],
            'expires_at' => ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', 'after:now', 'before_or_equal:'.now()->addDays(30)->toIso8601String()],
        ], [
            'required' => 'Kolom :attribute wajib diisi.', 'string' => 'Kolom :attribute harus berupa teks.',
            'max' => 'Kolom :attribute melebihi batas yang diizinkan.', 'min' => 'Pilih sedikitnya satu kemampuan.',
            'array' => 'Daftar kemampuan tidak sah.', 'distinct' => 'Kemampuan tidak boleh berulang.',
            'list' => 'Daftar kemampuan harus berupa larik berurutan.',
            'in' => 'Kemampuan tersebut tidak diizinkan.', 'date' => 'Waktu kedaluwarsa tidak sah.',
            'regex' => 'Gunakan waktu ISO 8601 lengkap dengan zona waktu.',
            'after' => 'Waktu kedaluwarsa harus setelah waktu sekarang.', 'before_or_equal' => 'Masa berlaku maksimal 30 hari.',
        ], ['name' => 'nama token', 'abilities' => 'kemampuan', 'expires_at' => 'waktu kedaluwarsa'])->validate();
        $expires = CarbonImmutable::parse($data['expires_at'])->utc();
        if ($parent && (array_diff($data['abilities'], $parent->abilities ?? []) || ! $parent->expires_at || $expires->greaterThan($parent->expires_at))) {
            throw ValidationException::withMessages(['abilities' => 'Kemampuan dan masa berlaku tidak boleh melebihi token asal.']);
        }

        return DB::transaction(function () use ($actor, $data, $expires, $source): NewAccessToken {
            $locked = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($locked)->authorize('create', PersonalAccessToken::class);
            if (array_diff($data['abilities'], TokenCapabilities::allowedFor($locked))) {
                throw ValidationException::withMessages(['abilities' => 'Kemampuan tersebut tidak diizinkan oleh izin pengguna terkini.']);
            }
            $token = $locked->createToken(trim($data['name']), $data['abilities'], $expires);
            app(RecordSecurityAudit::class)->execute($locked, 'token.created', (string) $token->accessToken->id, $source, ['abilities' => $data['abilities'], 'expires_at' => $expires->toIso8601String()]);

            return $token;
        });
    }
}
