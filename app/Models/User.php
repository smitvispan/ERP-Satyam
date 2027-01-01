<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\DispatchStock;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'recovery_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\SoftDeletes, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'module_rights' => 'array',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public const MODULE_ACTIONS = ['view', 'add', 'edit', 'delete', 'close'];

    public function employeeRights(): array
    {
        return $this->module_rights ?? ($this->role === 'Employee' ? ['Leave' => ['view', 'add', 'edit', 'delete']] : []);
    }

    public function permits(string $area, string $action = 'view'): bool
    {
        if ($area === 'Complaints' && $action === 'close') {
            return $this->role === 'Admin';
        }
        if ($area === 'Team') {
            return $this->role === 'Admin';
        }
        if (! isset(config('registers')[$area]) || ! in_array($action, self::MODULE_ACTIONS, true) || ($area === 'Leave' && $action === 'close')) {
            return false;
        }
        if ($this->role === 'Employee') {
            $rights = $this->employeeRights()[$area] ?? [];

            return in_array('view', $rights, true) && in_array($action, $rights, true);
        }

        return in_array($this->role, ['Admin', 'Operations'], true)
            || ($this->role === 'HR' && ($area === 'Leave' || (in_array($area, ['Complaints', 'Maintenance'], true) && $action === 'view')));
    }

    public function canChangeEntry(object $entry, string $action): bool
    {
        if (DispatchStock::generated($entry) || ! $this->permits($entry->area, $action)) {
            return false;
        }
        if ($entry->area === 'Leave') {
            return $entry->status === 'Pending' && ($this->id == $entry->owner || $this->role === 'Admin');
        }

        return $entry->status === 'Open' || $this->role === 'Admin';
    }

    public function photoPath(): string
    {
        return "avatars/{$this->id}.jpg";
    }
}
