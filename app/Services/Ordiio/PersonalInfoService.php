<?php

namespace App\Services\Ordiio;
use Illuminate\Support\Facades\Hash;

use App\Models\OrdiioUser;

class PersonalInfoService
{
    public function updatePersonalProfile(OrdiioUser $user, array $data)
    {
        $user->update($data);
        return $user;
    }
public function resetPassword(OrdiioUser $user, array $data)
{
    $validUser = $user;
    if (!$validUser) {
        return [
            'success' => false,
            'message' => 'User does not exist'
        ];
    }
    if (!Hash::check($data['current_password'], $user->password)) {
        return [
            'success' => false,
            'message' => 'Current password is incorrect'
        ];
    }
    $validUser->update([
        'password' => Hash::make($data['new_password'])
    ]);
    return [
        'success' => true,
        'message' => 'Password updated successfully'
    ];
}


}
