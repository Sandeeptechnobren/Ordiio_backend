<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Models\ordiio_license_purchases;
use App\Models\ordiio_license_categories;
use App\Models\OrdiioSubscription;

class LicenseController extends Controller
{
    public function licenseData(Request $request){
        $user=Auth::user();
        $token = env('SOURCEAUDIO_API_KEY');
        $validated=$request->validate([
            "track_id"=>"required"
        ]);
        $baseUrl = "https://ordiio.sourceaudio.com/api/tracks/getById";
        $response = Http::get($baseUrl, [
            'track_id' => $validated['track_id'],
            'token'    => $token,
        ]);
        $data=$response->json();
        $track_name=$data['Title'];
        $track_artist=$data['Artist'];
        $license_data=ordiio_license_purchases::where('track_id',$validated['track_id'])->where('customer_id',$user->id)->get();
        if($user->is_subscriber){
            $license_type=OrdiioSubscription::where('customer_email',$user->email)->value('subscription_type');
        }else{
            $license_type=ordiio_license_categories::where('id',$license_data->license_category_id)->pluck('name')??null;
        }
        return response()->json([
            'status'=>'success',
            'message'=>'License data Fetched Successfully',
            'license_data'=>$license_data,
            'track_name'=>$track_name,
            'track_artist'=>$track_artist,
            'license_type'=>$license_type
        ]);
        
    }
}