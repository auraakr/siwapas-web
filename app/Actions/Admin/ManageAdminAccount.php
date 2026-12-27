<?php

namespace App\Actions\Admin;

use App\Enums\SecurityEvent;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creating, changing, switching off and deleting owner and staff accounts. Every change is written to
 * the security log, and the rules keep the panel from being locked out: there is always an active
 * owner, and nobody switches off or deletes their own account.
 */
class ManageAdminAccount
{
    public function __construct(private RecordSecurityEvent $record) {}

    /**
     * @param  array<string, mixed>  $data  name, email, role and password
     */
    public function create(User $actor, array $data): User
    {
        $role = $this->panelRole($data['role']);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['role' => $role, 'is_active' => true, 'email_verified_at' => now()])->save();

        $this->record->handle(SecurityEvent::AccountCreated, $user, actor: $actor, description: 'Peran: '.$role->label());

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data  any of name, email, role and password
     */
    public function update(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $role = isset($data['role']) ? $this->panelRole($data['role']) : $target->role;
            $roleChanged = $role !== $target->role;

            if ($roleChanged && $target->role === UserRole::Owner) {
                $this->ensureAnotherOwner($target);
            }

            $target->fill(array_intersect_key($data, array_flip(['name', 'email'])));
            $profileChanged = $target->isDirty(['name', 'email']);
            $previousRole = $target->role;

            $target->forceFill(['role' => $role]);

            $passwordChanged = filled($data['password'] ?? null);
            if ($passwordChanged) {
                $target->password = $data['password'];
            }

            $target->save();

            if ($profileChanged) {
                $this->record->handle(SecurityEvent::AccountUpdated, $target, actor: $actor, description: 'Nama atau email diubah');
            }

            if ($roleChanged) {
                $this->record->handle(SecurityEvent::RoleChanged, $target, actor: $actor, description: $previousRole->label().' → '.$role->label());
            }

            if ($passwordChanged) {
                $this->record->handle(SecurityEvent::PasswordChanged, $target, actor: $actor);
            }

            return $target;
        });
    }

    public function setActive(User $actor, User $target, bool $active): User
    {
        if (! $active) {
            if ($actor->is($target)) {
                throw new AdminAccountException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }

            if ($target->role === UserRole::Owner) {
                $this->ensureAnotherOwner($target);
            }
        }

        $target->forceFill(['is_active' => $active])->save();

        $this->record->handle($active ? SecurityEvent::AccountActivated : SecurityEvent::AccountDeactivated, $target, actor: $actor);

        return $target;
    }

    public function delete(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw new AdminAccountException('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($target->role === UserRole::Owner) {
            $this->ensureAnotherOwner($target);
        }

        $this->record->handle(SecurityEvent::AccountDeleted, email: $target->email, actor: $actor, description: $target->name.' ('.$target->role->label().')');

        $target->delete();
    }

    private function panelRole(mixed $role): UserRole
    {
        $role = $role instanceof UserRole ? $role : UserRole::tryFrom((string) $role);

        if ($role === null || ! in_array($role, UserRole::panelRoles(), true)) {
            throw new AdminAccountException('Peran harus Pemilik atau Staf.');
        }

        return $role;
    }

    /**
     * The last active owner cannot be demoted, switched off or deleted.
     */
    private function ensureAnotherOwner(User $target): void
    {
        $others = User::query()
            ->where('role', UserRole::Owner->value)
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->exists();

        if (! $others) {
            throw new AdminAccountException('Harus selalu ada minimal satu Pemilik yang aktif.');
        }
    }
}
