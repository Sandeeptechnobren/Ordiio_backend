<?php

namespace App\Services\Ordiio;

use Illuminate\Http\Request;
use App\Models\OrdiioUser;
use Illuminate\Support\Facades\Http;
use App\Models\WhitelistChannel;
use App\Models\OrdiioLicenseCategory;
use App\Models\TrackPlayCounts;
use App\Models\Ordiio_usage_events;

class OrdiioAdminService
{
protected $apiToken;
public function __construct()
    {
        $this->apiToken = env('SOURCEAUDIO_API_KEY');
    }
public function registeredUsers(Request $request, $data)
    {
        $registeredUsers = OrdiioUser::where('status', 1)
            ->get([
                'id',
                'first_name',
                'last_name',
                'email',
                'type',
                'is_subscriber',
                'company_type',
                'created_at',
                'updated_at',
                'status'
            ]);
        
        return $registeredUsers;
    }
public function userStatistics(Request $request, $data)
    {
        $activeUsers = OrdiioUser::where('status', 1)->count();
        $subscribedUsers = OrdiioUser::where('is_subscriber', 1)->count();
        $whiteListedchannels = WhitelistChannel::whereNull('deleted_at')->count();

        return [
            'activeUsers' => $activeUsers,
            'subscribedUsers' => $subscribedUsers,
            'whiteListedchannels' => $whiteListedchannels
        ];
    }

public function pricingDetails(Request $request)
{
    $pricingDetails=OrdiioLicenseCategory::get();
    return $pricingDetails;
}
public function store(array $data)
    {
        return OrdiioLicenseCategory::create($data);
    }

public function update($id, array $data)
{
    $category = OrdiioLicenseCategory::findOrFail($id);
    $category->fill($data);
    $category->save();
    return $category->fresh();
}
// public function TrackStats($searchQuery = '', $limit = 100, $offset = 0, $pg = 0, $fromDate = null, $toDate = null)
// {
//     $baseUrl = "https://ordiio.sourceaudio.com/api/tracks/search";
//     $response = Http::get($baseUrl, [
//         's'      => $searchQuery,
//         'limit'  => $limit,
//         'offset' => $offset,
//         'pg'     => $pg,
//         'token'  => $this->apiToken,
//         'onlyMasters' => 1,
//     ]);

//     if ($response->failed()) {
//         throw new \Exception($response->body());
//     }

//     $data = $response->json();
//     $tracks = collect($data['tracks'])->map(function ($track) {
//         $trackId = $track['SourceAudio ID'] ?? null;

//         return [
//             'id'              => $trackId,
//             'title'           => $track['Title'] ?? null,
//             'artist'          => $track['Artist'] ?? null,
//             'album_image' => isset($track['Album Image'])? "https://ordiio.sourceaudio.com/" . $track['Album Image']: null,
//             'play_count'      => TrackPlayCounts::where('track_id', $trackId)->value('play_count') ?? 0,
//             'download_count'  => Ordiio_usage_events::where('track_id', $trackId)->count() ?? 0,
//         ];
//     })->values()->toArray();

//     return $tracks;
// }
public function TrackStats(
    $searchQuery = '', 
    $limit = 100, 
    $offset = 0, 
    $pg = 0,
    $fromDate = null,
    $toDate = null
) {
    $baseUrl = "https://ordiio.sourceaudio.com/api/tracks/search";

    $params = [
        's'      => $searchQuery,
        'limit'  => $limit,
        'offset' => $offset,
        'pg'     => $pg,
        'token'  => $this->apiToken,
        'onlyMasters' => 1,
    ];
    
    $response = Http::get($baseUrl, $params);

    if ($response->failed()) {
        throw new \Exception($response->body());
    }

    $data = $response->json();

    $tracks = collect($data['tracks'])->map(function ($track) use ($fromDate, $toDate) {

        $trackId = $track['SourceAudio ID'] ?? null;
        $downloadQuery = Ordiio_usage_events::where('track_id', $trackId);
        if ($fromDate) {
            $downloadQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $downloadQuery->whereDate('created_at', '<=', $toDate);
        }

        return [
            'id'              => $trackId,
            'title'           => $track['Title'] ?? null,
            'artist'          => $track['Artist'] ?? null,
            'album_image'     => isset($track['Album Image']) 
                                    ? "https://ordiio.sourceaudio.com/" . $track['Album Image']
                                    : null,

            'play_count'      => TrackPlayCounts::where('track_id', $trackId)->value('play_count') ?? 0,

            // FINAL UPDATED LOGIC
            'download_count'  => $downloadQuery->count(),
        ];
    })->values()->toArray();

    return $tracks;
}


}
