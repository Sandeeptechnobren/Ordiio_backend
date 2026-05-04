<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WorkOSController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\SpaceController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\SourceAudioApiController;
use App\Http\Controllers\PayStackController;
use App\Http\Controllers\OrdiioController;
use App\Http\Controllers\OrdiioFavouritesController;
use App\Http\Controllers\Ordiio_settings_controller;
use App\Http\Controllers\OrdiioCartController;
use App\Http\Controllers\OrdiioPaymentsController;
use App\Http\Controllers\OrdiioPlaylistsController;
use App\Http\Controllers\BusinessCategoryController;
use App\Http\Controllers\OrdiioLicenseController;
use App\Http\Controllers\WhapiController;
use App\Http\Controllers\PersonalInfoController;
use App\Http\Controllers\OrdiioApiController\OrdiioFilterController;
use App\Http\Controllers\OrdiioApiController\OrdiioAdminController;
use App\Http\Controllers\paymentController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\DelaydogController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\GoogleAuthController;

    // Google OAuth (public — initiates and completes the OAuth dance)
    Route::get('/google/login',    [GoogleAuthController::class, 'redirectToGoogle']);
    Route::get('/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::get('/clients', [AuthController::class, 'index'])->name('index');
    Route::get('/getUserData',[OrdiioController::class,'getUserData']);
    Route::post('/send_otp', [AuthController::class, 'sendOtpEmail']);
    
    Route::post('/ordiio/forgot-password',[AuthController::class,'forgot_password_ordiio']);
    Route::post('/ordiio/reset-password',[AuthController::class,'reset_password_ordiio']);
    Route::post('/verify-reset-password', [AuthController::class, 'verifyOtpAndResetPassword']);
    Route::post('/find_account/{email}',[AuthController::class,'find_account']);
    Route::middleware('auth:sanctum')->group(function () 
    {
        Route::get('/user', [AuthController::class, 'userdata']);
        Route::post('/account_profile',[ClientsController::class,'account_profile']);
        Route::post('/update_password',[ClientsController::class,'update_password']);
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/ordiio_logout',[OrdiioController::class,'logout']);
        // Route::get('/get_license_category',[OrdiioController::class,'get_license_category']); //[OrdiioLicenseController::class,'listPurchases']
        Route::get('/get_license_category',[OrdiioLicenseController::class,'get_license_category']);
        // Route::post('/purchase_ordiio_license',[OrdiioController::class,'purchase_ordiio_license']);
        Route::post('/purchase_ordiio_license',[OrdiioLicenseController::class,'createCheckout']);
        Route::get('/ordiio/license/payment/verify', [OrdiioLicenseController::class, 'paymentSuccess']);
        // Route::post('/purchase_ordiio_subscription',[OrdiioController::class,'purchase_ordiio_subscription']);
        Route::post('/purchase_ordiio_subscription',[OrdiioPaymentsController::class,'createCheckout']);
        Route::get('/get-signed-url/{trackId}', [SourceAudioApiController::class, 'getSignedUrl']);
        Route::post('/add_to_favourites',[OrdiioFavouritesController::class,'addToFavourites']);
        Route::get('/deleteFavourites/{id}',[OrdiioFavouritesController::class,'deleteFavourites']);
        Route::post('/add_to_cart',[OrdiioCartController::class,'addToCart']);
        Route::post('/get_favourite_tracks',[OrdiioFavouritesController::class,'getFavourites']);
        Route::post('/get_cart_details',[OrdiioCartController::class,'getCartDetails']);
        Route::post('/create_playlist',[OrdiioPlaylistsController::class,'createPlaylist']);
        Route::post('/deletefromPlaylist',[OrdiioPlaylistsController::class,'deletefromPlaylist']);
        Route::get('/get_playlist',[OrdiioPlaylistsController::class,'getPlaylist']);
        Route::post('/add_to_playlist',[OrdiioPlaylistsController::class,'addToPlaylist']);
        Route::post('/get_playlist_tracks',[OrdiioPlaylistsController::class,'getPlaylisttracks']);
        // Route::post('/getTrackDetails/{trackId}',[OrdiioFavouritesController::class,'getTrackDetails']);
        Route::post('/isSubscriber',[OrdiioController::class,'isSubscriber']);
        Route::post('/isdownloadable',[OrdiioController::class,'isdownloadable']);
        Route::post('/reset_password',[OrdiioController::class,'reset_password']);
        Route::post('/update_company_type',[OrdiioController::class,'update_company_type']);
        Route::post('/make_as_subscriber',[OrdiioController::class,'make_as_subscriber']);
        Route::post('/download_track',[OrdiioController::class,'download_track']);
        Route::post('/licensed_tracks',[SourceAudioApiController::class,'licensed_tracks']);
        Route::post('/museAIsearch',[SourceAudioApiController::class,'museAIsearch']);
        Route::post('/youtube_allowlist',[Ordiio_settings_controller::class,'youtube_allowlist']);
        Route::post('/whitelist_data',[Ordiio_settings_controller::class,'whitelist_data']);
        Route::post('/whitelist_data_remove',[Ordiio_settings_controller::class,'whitelist_data_remove']);
        Route::post('/curated_playlist_tracks',[SourceAudioApiController::class,'curated_playlist_tracks']);
        Route::post('/link_search',[SourceAudioApiController::class,'link_search']);
        Route::post('/stems',[SourceAudioApiController::class,'stems']);
        Route::post('/licensedTracks',[OrdiioLicenseController::class,'licensedTracks']);
        Route::post('/purchasedTracks',[OrdiioLicenseController::class,'purchasedTracks']);
        Route::post('/subscriptionDetails',[OrdiioPaymentsController::class,'subscriptionDetails']);
        Route::get('/displayButton',[Ordiio_settings_controller::class,'displayButton']);
        // Route::post('/downloadTrack',[SourceAudioApiController::class,'downloadTrack']);
        Route::post('addPersonalInfo',[PersonalInfoController::class,'addPersonalInfo']);
        Route::post('reset_password',[PersonalInfoController::class,'resetPassword']);
        // Route::post('/reset_password',[AuthController::class,'reset_password_viasecurity']);
        Route::post('licenseData',[LicenseController::class,'licenseData']);
    });
    Route::prefix('ordiioAdmin')->middleware('auth:sanctum')->group(function () {
        Route::get('registeredUsers', [OrdiioAdminController::class, 'registeredUsers']);
        Route::get('userStatistics', [OrdiioAdminController::class, 'userStatistics']);
        Route::get('licensepricingDetails',[OrdiioAdminController::class,'pricingDetails']);
        Route::post('storeLicenseCategory',[OrdiioAdminController::class,'storeLicenseCategory']); 
        Route::put('updateLicenseCategory/{id}',[OrdiioAdminController::class,'updateLicenseCategory']);  
        Route::post('trackStats',[OrdiioAdminController::class,'TrackStats']) ;
        Route::get('stats/download', [OrdiioAdminController::class, 'downloadTrackStats']); 

    });

    // Route::get('/sso/login', [WorkOSController::class, 'getAuthorizationUrl']);
    // Route::get('/sso/callback', [WorkOSController::class, 'handleCallback']);
Route::group(['middleware' => ['web']], function () {
    Route::get('/sso/login', [WorkOSController::class, 'getAuthorizationUrl']);
    Route::get('/sso/callback', [WorkOSController::class, 'handleCallback']);
});

        Route::get('/ordiio/payment/success',[OrdiioLicenseController::class,'paymentSuccess']);
        Route::get('/ordiio/payment/cancel',[OrdiioLicenseController::class,'paymentCancel']);
        Route::post('/stripe/webhook',[OrdiioLicenseController::class,'webhook']);
        Route::get('/license/dropdown',[OrdiioLicenseController::class,'licenseDropdown']);
        Route::get('/tracks/list', [SourceAudioApiController::class, 'listTracks']);
        Route::post('/tracks/getTrackData',[SourceAudioApiController::class,'getTrackData']);
        Route::get('/tracks/list/filter', [SourceAudioApiController::class, 'listTracks_filter']); 
        Route::post('/sonic-search', [OrdiioController::class, 'sonicSearch']);
        Route::post('/similar_search', [SourceAudioApiController::class, 'similar_search']);
        Route::post('/playlists', [SourceAudioApiController::class, 'get_playlists']);
        Route::post('/get_playlists_thematic_albums', [SourceAudioApiController::class, 'get_playlists_thematic_albums']);
        Route::post('/get_playlists_album_track', [SourceAudioApiController::class, 'get_playlists_album_track']);
        Route::get('/customFilters',[OrdiioFilterController::class,'listTracksFilter']);  
        //verify token    
        Route::get('/manual-token-check', [ClientsController::class, 'verifyToken']);
        Route::get('/countries',[ClientsController::class,'countries']);
        Route::get('/available-slots/{space_phone}', [AppointmentController::class, 'getAvailableSlots']);
        // //Transaction Details 
        Route::post('/User_register',[OrdiioController::class,'registerUser']);
        Route::post('/User_login',[OrdiioController::class,'loginUser']);
        Route::get('/ordiio-token-check', [OrdiioController::class, 'verifyToken']);
        Route::post('/create_ordiio_license_category',[OrdiioController::class,'create_license_category']);
        Route::post('/ordiio_stripe/webhook', [OrdiioController::class, 'webhook']);
        Route::get('verify-account/{token}', [OrdiioController::class, 'verifyAccount']);
        Route::post('/about_artist',[SourceAudioApiController::class,'about_artist']);



       
