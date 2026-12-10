<?php

namespace App\Modules\System\UserManagement\Domain;

use Illuminate\Validation\ValidationException;

class UserVersionConflict extends ValidationException {}
