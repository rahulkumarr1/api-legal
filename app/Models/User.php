<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'employee_code',
        'department',
        'designation',
        'role',
        'manager_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'manager_id' => 'integer',
    ];

    public function manager()
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function reports()
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function agreements()
    {
        return $this->hasMany(Agreement::class, 'user_id');
    }

    public function approvals()
    {
        return $this->hasMany(AgreementApproval::class, 'approver_id');
    }

    public function getRoleLabelAttribute(): ?string
    {
        return UserRole::label($this->role);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SUPER_ADMIN;
    }

    /**
     * Administrators manage day-to-day accounts. Only a super administrator
     * may manage other administrators.
     */
    public function canManageUser(self $target): bool
    {
        if (! $this->is_active || ! $this->isAdmin()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return ! in_array($target->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN], true);
    }

    /**
     * Only a super administrator may grant administrator-level access.
     */
    public function canAssignRole(?string $role): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return ! in_array($role, [UserRole::ADMIN, UserRole::SUPER_ADMIN], true);
    }

    public function isApprover(): bool
    {
        return UserRole::isApprover($this->role);
    }
}
