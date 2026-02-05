<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Ordiio\PersonalInfoService;
class PersonalInfoController extends Controller
{
    public function __construct(PersonalInfoService $profileService){
        $this->profileService=$profileService;
    }

    public function addPersonalInfo(Request $request){
        $user = Auth::user();
        $validated = $request->validate([
            'first_name'  => 'required|string',
            'last_name'   => 'required|string',
            'address'     => 'required|string',
            'city'        => 'required|string',
            'state'       => 'required|string',
            'postal_code' => 'required|string',
            'country'     => 'required|string',
        ]);
        $updatedUser=$this->profileService->updatePersonalProfile($user,$validated);
        return response()->json([
            'success' => true,
            'message' => 'Personal info updated successfully',
            'data'    => $updatedUser
        ]);
    }


public function resetPassword(Request $request)
{
    $user = Auth::user();

    $validated = $request->validate([
        'current_password' => 'required|string',
        'new_password'     => 'required|string|min:6'
    ]);

    // if ($validated['email'] !== $user->email) {
    //     return response()->json([
    //         'success' => false,
    //         'message' => 'The provided email does not match the logged-in user.'
    //     ], 400);
    // }

    $response = $this->profileService->resetPassword($user, $validated);

    return response()->json($response, $response['success'] ? 200 : 400);
}


}