<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminService
{
    public function changeRole(User $actor, User $target, string $role): User
    {
        return DB::transaction(function () use ($actor, $target, $role) {
            $admins = User::where('role', 'admin')->orderBy('id')->lockForUpdate()->get();
            abort_unless($admins->contains('id', $actor->id), 403);

            $locked = $admins->firstWhere('id', $target->id) ?? User::lockForUpdate()->findOrFail($target->id);
            if ($locked->role === $role) {
                return $locked;
            }
            if ($locked->role === 'admin' && $admins->count() === 1) {
                throw new BusinessException('LAST_ADMIN', 'Phải giữ ít nhất một tài khoản quản trị.');
            }

            $previous = $locked->role;
            $locked->role = $role;
            $locked->save();
            AuditLog::afterCommit('admin.user_role_changed', [
                'actor_id' => $actor->id,
                'user_id' => $locked->id,
                'previous_role' => $previous,
                'role' => $role,
            ]);

            return $locked;
        }, 3);
    }

    public function bootstrapAdmin(string $email): User
    {
        return DB::transaction(function () use ($email) {
            if (User::where('role', 'admin')->lockForUpdate()->first()) {
                throw new BusinessException('ADMIN_EXISTS', 'Đã có quản trị viên. Sử dụng khu vực quản trị để cấp quyền.');
            }
            $target = User::where('email', mb_strtolower(trim($email)))->lockForUpdate()->first();
            if (! $target) {
                throw new BusinessException('USER_NOT_FOUND', 'Không tìm thấy tài khoản đã đăng ký.', 404);
            }

            $previous = $target->role;
            $target->role = 'admin';
            $target->save();
            AuditLog::afterCommit('admin.bootstrapped', [
                'user_id' => $target->id,
                'previous_role' => $previous,
                'role' => 'admin',
            ]);

            return $target;
        }, 3);
    }
}
