<?php
use Illuminate\Contracts\Console\Kernel;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
require __DIR__.'/../../../../vendor/autoload.php';
$app=require __DIR__.'/../../../../bootstrap/app.php';$app->make(Kernel::class)->bootstrap();


$target=User::where('email','contoh.pengguna.1@nusacore.test')->where('is_active',false)->doesntHave('roles')->firstOrFail();
$record=['id'=>$target->id,'name'=>$target->name,'inactive'=>!$target->is_active,'roles'=>[],'identity_digest'=>hash('sha256',json_encode($target->getAttributes()))];
file_put_contents(__DIR__.'/BROWSER_FIXTURE.json',json_encode($record,JSON_PRETTY_PRINT));
echo json_encode(['id'=>$target->id,'name'=>$target->name,'inactive'=>!$target->is_active]);
