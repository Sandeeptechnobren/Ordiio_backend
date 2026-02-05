<?php
namespace App\Helpers;
use Illuminate\Support\Facades\Http;
use App\Models\TrackPlayCounts;
class TrackHelper
{

public static function getSignedUrlInternal($trackId)
{
    try {
        $token = env('SOURCEAUDIO_API_KEY');
        $baseUrl = "https://ordiio.sourceaudio.com/api/tracks/downloadAuth";
        $response = Http::get($baseUrl, [
            'track_id' => $trackId,
            'format'   => 'wav',
            'duration' => 3600,
            'token'    => $token,
        ]);
        if ($response->failed()) {
            return null;
        }
        $data = $response->json();
        $trackPlay = TrackPlayCounts::where('track_id', $trackId)->first();
        if ($trackPlay) {
            $trackPlay->increment('play_count');
        } else {
            TrackPlayCounts::create([
                'track_id'   => $trackId,
                'play_count' => 1,
            ]);
        }
        return $data['fullPath'] ?? null;
    } catch (\Exception $e) {
        return null;
    }
}

public static function formatTrackDetails($track)
    {

        return [
            'track_id'    => $track['SourceAudio ID'] ?? null,
            'track_name'  => $track['Title'] ?? null,
            'artist'      => $track['Artist'] ?? null,
            'album'       => $track['Album'] ?? null,
            'duration'    => $track['Duration'] ?? null,
            'keywords'    => $track['Keywords'] ?? null,
            'master_id'   => $track['Master ID'] ?? null,
            'Album_Image' => isset($track['Album Image'])? "https://ordiio.sourceaudio.com/" . $track['Album Image']: null,
            // 'embed_code'  => self::getEmbedCode($track['SourceAudio ID']),

        ];
    }

public static function formatSingleTrackDetails($track)
{
    $writers = [];
    $i = 1;
    while (
        isset($track["Writer {$i} First Name"]) ||
        isset($track["Writer {$i} Last Name"])
    ) {
        $writers[] = [
            'first_name'          => $track["Writer {$i} First Name"] ?? null,
            'last_name'           => $track["Writer {$i} Last Name"] ?? null,
            'company'             => $track["Writer {$i} Company"] ?? null,
            'pro_affiliation'     => $track["Writer {$i} PRO Affiliation"] ?? null,
            'cae_ipi'             => $track["Writer {$i} CAE/IPI"] ?? null,
            'ownership_share'     => $track["Writer {$i} Ownership Share"] ?? null,
            'role'                => $track["Writer {$i} Role"] ?? null,
            'publishing_interest' => $track["Writer {$i} Publishing Interest"] ?? null,
        ];
        $i++;
    }
    return [
        'track_id'     => $track['SourceAudio ID'] ?? null,
        'track_name'   => $track['Title'] ?? null,
        'artist'       => $track['Artist'] ?? null,
        'album'        => $track['Album'] ?? null,
        'duration'     => $track['Duration'] ?? null,
        'keywords'     => $track['Keywords'] ?? null,
        'file_name'    => $track['Filename'] ?? null,
        'master_id'    => $track['Master ID'] ?? null,
        'description'  => $track['Description'] ?? null,
        'mood'         => $track['Mood'] ?? null,
        'genre'        => $track['Genre'] ?? null,
        'BPM'          => $track['BPM'] ?? null,
        'key'          => $track['Key'] ?? null,
        'release_date' => $track['Release Date'] ?? null,
        'perfect_for'  => $track['Custom: Perfect For'] ?? null,
        'region'       => $track['Custom: Region'] ?? null,
        'Album_Image' => isset($track['Album Image'])
            ? "https://ordiio.sourceaudio.com/" . $track['Album Image']
            : null,
        'writers' => $writers,
        'signedURL'   => self::getSignedUrlInternal($track['SourceAudio ID'] ?? null),
    ];
}
public static function getEmbedCode($trackId)
{
    try {
        if (!$trackId) {
            return null;
        }
        $response = Http::get(
            'https://ordiio.sourceaudio.com/api/tracks/getEmbedCode',
            [
                'track_id' => $trackId,
                'token'    => env('SOURCEAUDIO_API_KEY'),
            ]
        );
        if ($response->failed()) {
            return null;
        }
       $data = $response->json();

    return $data['code'];

        } catch (\Exception $e) {
            return null;
        }
}


}
