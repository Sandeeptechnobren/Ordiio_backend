<?php

namespace App\Http\Controllers\OrdiioApiController;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Ordiio\OrdiioAdminService;
use Illuminate\Support\Facades\Auth;
use App\Exports\TrackStatsExport;
// use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Facades\Excel;  // IMPORTANT


class OrdiioAdminController extends Controller
{
    protected $trackService;

public function __construct(OrdiioAdminService $trackService)
    {
        if (!auth()->check() || auth()->user()->type !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $this->trackService = $trackService;
    }
public function registeredUsers(Request $request)
    {
        if (auth()->user()->type !== 'admin') {
            abort(403, 'Unauthorized');
        }
        $data = $request->all();
        $registeredUsers = $this->trackService->registeredUsers($request, $data);
        return response()->json([
            'status' => 200,
            'message' => 'Registered User list fetched successfully',
            'data' => $registeredUsers,
        ]);
    }
public function userStatistics(Request $request)
    {
        $data = $request->all();
        $stats = $this->trackService->userStatistics($request, $data);
        return response()->json([
            'status' => 200,
            'message' => 'User statistics fetched successfully',
            'activeUsers' => $stats['activeUsers'],
            'subscribedUsers' => $stats['subscribedUsers'],
            'whiteListedchannels'=>$stats['whiteListedchannels'],
        ]);
    }
public function pricingDetails(Request $request)
    {
        $licenseCategories=$this->trackService->pricingDetails($request);
        return response()->json([
                'status' => 200,
                'message' => 'User statistics fetched successfully',
                'data'=>$licenseCategories
            ]);
    }
public function storeLicenseCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'region' => 'required|string',
            'stripe_price_id' => 'nullable|string',
            'license_cost' => 'required|numeric',
            'currency' => 'required|string',
            'duration' => 'required|integer'
        ]);
        $category = $this->trackService->store($validated);
        return response()->json([
                'status' => 200,
                'message' => 'License Category add successfully!',
                'data'=>$category
            ]);
    }
public function updateLicenseCategory(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string',
            'region' => 'sometimes|string',
            'stripe_price_id' => 'nullable|string',
            'license_cost' => 'sometimes|numeric',
            'currency' => 'sometimes|string',
            'duration' => 'sometimes|integer'
        ]);
        $category = $this->trackService->update($id, $validated);
        if (!$category) {return $this->fail('License category not found', 404);}
        return response()->json([
                'status' => 200,
                'message' => 'License category updated Successfully!',
                'data'=>$category
            ]);
    }
public function TrackStats(Request $request)
{
    try {
        $searchQuery = $request->query('s', '');
        $limit       = (int) $request->query('limit', 100);
        $offset      = (int) $request->query('offset', 0);
        $pg          = (int) $request->query('pg', 0);

        $fromDate    = $request->query('from_date');
        $toDate      = $request->query('to_date');

        $trackStats = $this->trackService->TrackStats(
            $searchQuery, 
            $limit, 
            $offset, 
            $pg,
            $fromDate,
            $toDate
        );
        return response()->json([
            'success' => true,
            'message' => 'Track stats fetched successfully',
            'data'    => $trackStats,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch track stats',
            'error' => $e->getMessage(),
        ], 500);
    }
}

// public function downloadTrackStats(Request $request)
// {
//     $searchQuery = $request->query('s', '');
//     $limit       = (int) $request->query('limit', 5000);
//     $offset      = (int) $request->query('offset', 0);
//     $pg          = (int) $request->query('pg', 0);
//     $fromDate    = $request->query('from_date');
//     $toDate      = $request->query('to_date');

//     $trackStats = $this->trackService->TrackStats(
//         $searchQuery,
//         $limit,
//         $offset,
//         $pg,
//         $fromDate,
//         $toDate
//     );

//     if (empty($trackStats)) {
//         return response()->json(['message' => 'No data found'], 404);
//     }

//     $fileName = 'track_stats_' . date('YmdHis') . '.xlsx';

//     $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
//     $sheet = $spreadsheet->getActiveSheet();

//     $sheet->fromArray(array_keys($trackStats[0]), null, 'A1');
//     $sheet->fromArray($trackStats, null, 'A2');

//     $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

//     return response()->streamDownload(function () use ($writer) {
//         $writer->save('php://output');
//     }, $fileName);
// }

public function downloadTrackStats(Request $request)
{
    $searchQuery = $request->query('s', '');
    $limit       = (int) $request->query('limit', 5000);
    $offset      = (int) $request->query('offset', 0);
    $pg          = (int) $request->query('pg', 0);
    $fromDate    = $request->query('from_date');
    $toDate      = $request->query('to_date');
    $trackStats = $this->trackService->TrackStats(
        $searchQuery,
        $limit,
        $offset,
        $pg,
        $fromDate,
        $toDate
    );
    if (empty($trackStats)) {
        return response()->json(['message' => 'No data found'], 404);
    }
    $fileName = 'track_stats_' . date('YmdHis') . '.xlsx';
    // https://api.joincroose.com/ordiio/storage/app/public/exports/track_stats_20251210113013.xlsx
    $filePath = storage_path('app/public/exports/' . $fileName);
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(array_keys($trackStats[0]), null, 'A1');
    $sheet->fromArray($trackStats, null, 'A2');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save($filePath);
    $publicUrl = url('storage/app/public/exports/' . $fileName);
    return response()->json([
        'success' => true,
        'file_url' => $publicUrl
    ]);
}

}
