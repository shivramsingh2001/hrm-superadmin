<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Platform staff. Maps to the shared hrm_22_04.super_admins table.
 * `role` = access tier of the panel role (superadmin | support | billing, or
 * null when the role has none); only the superadmin tier changes access.
 */
class SuperAdmin extends Authenticatable
{
    protected $table = 'super_admins';

    protected $guarded = [];

    protected $hidden = ['password', 'totp_secret'];

    protected $casts = [
        'allowed_ips' => 'array',
        'is_active' => 'boolean',
        'totp_secret' => 'encrypted',
        'totp_enabled_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    public function hasTotp(): bool
    {
        return $this->totp_enabled_at !== null && ! empty($this->totp_secret);
    }

    /** Per-account IP allowlist (super_admins.allowed_ips JSON), if set. */
    public function ipAllowed(string $ip): bool
    {
        $list = $this->allowed_ips;
        if (empty($list) || ! is_array($list)) {
            return true;
        }

        return in_array($ip, $list, true);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isSupport(): bool
    {
        return $this->role === 'support';
    }

    public function isBilling(): bool
    {
        return $this->role === 'billing';
    }

    public function panelRole()
    {
        return $this->belongsTo(SuperAdminRole::class, 'role_id');
    }

    /** "module:action" ticks of this user's panel role, loaded once per request. */
    private ?array $panelPermissionKeys = null;

    /**
     * What a panel user may see and open. The Superadmin access tier has
     * everything; every other user has exactly the View/Create/Edit/Delete
     * ticks of their panel role (no role = nothing). Enforced by the
     * sa_perm / api.sa_perm middleware, the sidebar and the page buttons.
     * (Deliberately not named `can()` — that's reserved by Laravel's
     * Authorizable contract and shouldn't be overridden here.)
     */
    public function hasPanelPermission(string $module, string $action = 'view'): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        $this->panelPermissionKeys ??= $this->role_id
            ? SuperAdminRolePermission::where('role_id', $this->role_id)->get(['module', 'action'])
                ->map(fn ($p) => "{$p->module}:{$p->action}")->flip()->all()
            : [];

        return isset($this->panelPermissionKeys["{$module}:{$action}"]);
    }

    /** First sidebar page this user may open — where they land when the Dashboard isn't theirs. */
    public function firstPanelRoute(): ?string
    {
        foreach (config('sa_rbac.menu') as $item) {
            if ($this->hasPanelPermission($item['module'])) {
                return $item['route'];
            }
        }

        return null;
    }
}
