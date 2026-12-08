<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class SharedPersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $connection = 'auth';
}
