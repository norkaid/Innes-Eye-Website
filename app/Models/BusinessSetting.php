<?php

namespace App\Models;

use App\Core\Model;

class BusinessSetting extends Model
{
    protected static string $table = 'business_settings';

    protected static array $fillable = ['key', 'value'];
}
