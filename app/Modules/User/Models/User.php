<?php

namespace App\Modules\User\Models;

use App\Modules\Company\Models\Company;
use App\Modules\User\Database\Factories\UserFactory;
use App\Modules\User\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'email',
        'password',
        'organization',
        'phone',
        'address',
        'state',
        'zip_code',
        'country',
        'language',
        'timezone',
        'currency',
        'avatar_url',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions_configured' => 'boolean',
        ];
    }

    /**
     * The factory lives inside the module, so point Eloquent at it explicitly.
     */
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * The company this user belongs to.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Determine whether this user may access records owned by a company.
     */
    public function canAccessCompany(int $companyId): bool
    {
        return $this->hasRole(Role::Developer->value) || $this->company_id === $companyId;
    }

    /**
     * Check explicit per-user access, falling back to the existing role defaults.
     */
    public function canAccessModule(string $module, string $action): bool
    {
        if ($this->hasRole(Role::Developer->value)) {
            return true;
        }

        if ($this->permissions_configured) {
            return $this->getDirectPermissions()->contains('name', "{$module}.{$action}");
        }

        return match ($action) {
            'view' => $this->hasRole([Role::Admin->value, Role::Operator->value, Role::Viewer->value]),
            'create', 'update' => $this->hasRole([Role::Admin->value, Role::Operator->value]),
            'delete' => $this->hasRole(Role::Admin->value),
            default => false,
        };
    }

    /**
     * Determine whether this user may configure another member's module access.
     */
    public function canManageModulePermissionsFor(self $target): bool
    {
        if (
            $this->is($target)
            || $target->company_id === null
            || $target->hasRole(Role::Developer->value)
        ) {
            return false;
        }

        return $this->hasRole(Role::Developer->value)
            || (
                $this->hasRole(Role::Admin->value)
                && $this->company_id === $target->company_id
            );
    }
}
