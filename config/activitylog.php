<?php

use App\Modules\System\AuditLog\Application\Actions\BlockGenericAuditCleanup;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\AuditLog\Infrastructure\SpatieAuditAction;

return [
    // Audit wajib sinkron dalam transaksi domain, tanpa pengambilan request otomatis.
    'enabled' => true,
    'default_log_name' => 'NusaCore',
    'default_auth_driver' => 'web',
    'include_soft_deleted_subjects' => false,
    'activity_model' => AuditLog::class,
    'default_except_attributes' => ['password', 'remember_token', 'token', 'plain_text_token', 'secret', 'api_key'],
    'buffer' => ['enabled' => false],
    'actions' => ['log_activity' => SpatieAuditAction::class, 'clean_log' => BlockGenericAuditCleanup::class],
];
