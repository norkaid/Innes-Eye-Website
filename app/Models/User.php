<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;

/**
 * A customer or staff account. Staff permissions come from their roles (config/innes.php).
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property ?string $phone
 * @property string $account_type
 * @property bool $is_active
 * @property bool $notify_email
 * @property bool $notify_sms
 */
class User extends Model
{
    public const TYPE_CUSTOMER = 'customer';

    public const TYPE_STAFF = 'staff';

    protected static string $table = 'users';

    protected static bool $softDeletes = true;

    /**
     * Only profile fields are mass assignable. account_type, is_active and roles are
     * always set explicitly by authorised code paths.
     */
    protected static array $fillable = ['first_name', 'last_name', 'email', 'phone', 'password'];

    protected static array $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'is_active' => 'bool',
        'notify_email' => 'bool',
        'notify_sms' => 'bool',
        'password' => 'hashed',
    ];

    /** @var array<string,bool>|null */
    private ?array $permissionCache = null;

    public function getNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function roles(): QueryBuilder
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id')->orderByDesc('rank');
    }

    /** @param list<int> $roleIds */
    public function syncRoles(array $roleIds): void
    {
        $this->syncPivot('role_user', 'user_id', 'role_id', $roleIds);
        $this->unsetRelations();
        $this->permissionCache = null;
    }

    public function appointments(): QueryBuilder
    {
        return $this->hasMany(Appointment::class, 'user_id');
    }

    public function orders(): QueryBuilder
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function enquiries(): QueryBuilder
    {
        return $this->hasMany(Enquiry::class, 'user_id');
    }

    public function isStaff(): bool
    {
        return $this->account_type === self::TYPE_STAFF;
    }

    public function isCustomer(): bool
    {
        return $this->account_type === self::TYPE_CUSTOMER;
    }

    public function hasRole(string $slug): bool
    {
        foreach ($this->roles as $role) {
            if ($role->slug === $slug) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isStaff() && $this->hasRole('super-admin');
    }

    /** Highest role rank held – used to stop privilege escalation. */
    public function highestRoleRank(): int
    {
        $max = 0;
        foreach ($this->roles as $role) {
            $max = max($max, (int) $role->rank);
        }

        return $max;
    }

    public function roleNames(): string
    {
        return implode(', ', array_map(fn ($r) => $r->name, $this->roles));
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isStaff() || ! $this->is_active) {
            return false;
        }
        if ($this->permissionCache === null) {
            $this->permissionCache = [];
            foreach ($this->roles as $role) {
                foreach ($role->permissions() as $p) {
                    $this->permissionCache[$p] = true;
                }
            }
        }

        return isset($this->permissionCache['*']) || isset($this->permissionCache[$permission]);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return array_values(array_filter(array_keys(config('innes.permissions')), fn ($p) => $this->hasPermission($p)));
    }

    /** Number of unread messages on the customer's Notifications page. */
    public function unreadNotificationCount(): int
    {
        return AccountNotification::query()->where('user_id', $this->id)->whereNull('read_at')->count();
    }

    public static function scopeStaff(QueryBuilder $q): QueryBuilder
    {
        return $q->where('account_type', self::TYPE_STAFF);
    }

    public static function scopeCustomers(QueryBuilder $q): QueryBuilder
    {
        return $q->where('account_type', self::TYPE_CUSTOMER);
    }

    public static function scopeSearch(QueryBuilder $q, ?string $term): QueryBuilder
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.$term.'%';

        return $q->where(fn (QueryBuilder $w) => $w->whereLike('first_name', $like)
            ->orWhereLike('last_name', $like)
            ->orWhereLike('email', $like)
            ->orWhereLike('phone', $like));
    }

    protected function saving(): void
    {
        if ($this->getRaw('email') !== null) {
            $this->setAttribute('email', mb_strtolower(trim((string) $this->getRaw('email'))));
        }
    }
}
