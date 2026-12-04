<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;

/** A staff role. Its permissions are defined in config/innes.php, not in the database. */
class Role extends Model
{
    protected static string $table = 'roles';

    protected static array $fillable = ['name', 'slug', 'description', 'rank'];

    protected static array $casts = ['rank' => 'int'];

    public function users(): QueryBuilder
    {
        return User::query()->whereRaw('`users`.`id` IN (SELECT user_id FROM role_user WHERE role_id = ?)', [$this->id]);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return config("innes.roles.{$this->slug}.permissions", []);
    }
}
