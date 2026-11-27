<?php

namespace App\Http\Requests;

use App\Core\Support\TenantContext;
use App\Modules\User\Models\Role;
use App\Modules\User\Services\AccessControlService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && AccessControlService::can(auth()->user(), 'users.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('tenant_id', $tenantId)],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('role_id')) {
                    return;
                }

                $role = Role::withoutGlobalScopes()->find($this->integer('role_id'));
                if (! $role) {
                    return;
                }

                if ($role->slug === 'super-admin') {
                    $validator->errors()->add('role_id', 'Peran Super Admin tidak dapat diberikan melalui form ini.');

                    return;
                }

                $privilegedSlugs = ['tenant-owner', 'tenant-admin', 'supervisor'];
                $actor = $this->user();
                $canAssignPrivileged = $actor && ($actor->is_super_admin || $actor->hasRole(['tenant-owner', 'tenant-admin', 'super-admin']));

                if (in_array($role->slug, $privilegedSlugs, true) && ! $canAssignPrivileged) {
                    $validator->errors()->add('role_id', 'Anda tidak memiliki wewenang untuk menetapkan peran pimpinan/supervisor.');
                }
            },
        ];
    }
}
