<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends StoreUserRequest
{
    /**
     * Prevent admins from locking themselves or the whole system out.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var User $target */
                $target = $this->route('user');
                $losesAdmin = $this->input('role') !== 'admin' || $this->input('status') !== User::STATUS_ACTIVE;

                if ($target->is($this->user())) {
                    if ($this->input('role') !== $target->getRoleNames()->first()) {
                        $validator->errors()->add('role', 'You cannot change your own role.');
                    }
                    if ($this->input('status') !== $target->status) {
                        $validator->errors()->add('status', 'You cannot change your own account status.');
                    }
                }

                if ($losesAdmin && $target->isLastActiveAdmin()) {
                    $validator->errors()->add('role', 'This is the only active admin. Promote another admin first.');
                }
            },
        ];
    }
}
