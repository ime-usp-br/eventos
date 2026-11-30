<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\DefenseController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\TVController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the bootstrap/app.php routing configuration within a
| group which contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('home');
})->name("home");

Route::get('/proximas-defesas', function () {
    return view('propagation.defenses');
})->name("proximas-defesas");

Route::get('/proximos-eventos', function () {
    return view('propagation.events');
})->name("proximos-eventos");

Route::get('/users/loginas', [UserController::class, 'loginas'])->name("users.loginas");
Route::resource("users", UserController::class);

Route::middleware('auth')->group(function () {
    Route::get('/roles/assignments', [UserController::class, 'roleAssignments'])
        ->name('role-assignments.index');
    Route::post('/roles/assignments/{assignment}/contest', [UserController::class, 'contestRoleAssignment'])
        ->name('role-assignments.contest');
});

Route::put("/events/validate/{event}", [EventController::class, "aprovar"])->name("events.validate");
Route::put("/events/invalidate/{event}", [EventController::class, "desaprovar"])->name("events.invalidate");
Route::resource("events", EventController::class);

Route::get("/attachment/download/{attachment}",[AttachmentController::class, "download"])->name("attachments.download");
Route::delete("/attachment/{attachment}",[AttachmentController::class, "destroy"])->name("attachments.destroy");

Route::get("/api/eventos", [ApiController::class, "getAllEvents"]);
Route::get("/api/defesas", [ApiController::class, "getAllDefenses"]);

Route::get("/defenses/import",[DefenseController::class, "importFromReplicado"])->name("defenses.import");
Route::resource("defenses", DefenseController::class);

Route::get("/inscricao/{slug}", [RegistrationController::class, "create"])->name("registration.create");
Route::post("/inscricao/{slug}", [RegistrationController::class, "store"])->name("registration.store");
Route::get("/events/{event}/subscriptions", [RegistrationController::class, "index"])->name("registration.index");
Route::get("/subscription/{registration}", [RegistrationController::class, "show"])->name("registration.show");
Route::delete("/subscription/{registration}", [RegistrationController::class, "destroy"])->name("registration.destroy");

Route::get("/tv/defesas", [TVController::class, "defesas"]);

Route::get("/tv/defesas-imagens", [TVController::class, "defesasEImagens"]);