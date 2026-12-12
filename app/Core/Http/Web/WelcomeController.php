<?php

namespace App\Core\Http\Web;

use Inertia\Inertia;
use Inertia\Response;

class WelcomeController
{
    public function __invoke(): Response
    {
        return Inertia::render('System/Welcome');
    }
}
