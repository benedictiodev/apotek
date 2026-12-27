<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class UserService
{
    public function getUser(int|null $id, array|null $data): User|ModelNotFoundException
    {
        $user = User::query();

        if ($id) {
            return $user->findOrFail($id);
        }

        if (is_array($data)) {
            return $user->firstWhere($data['column'], '=', $data['value']);
        }

        return throw new ModelNotFoundException("Error Processing Request", 1);
    }
}
