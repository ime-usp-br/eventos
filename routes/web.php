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

/*
|--------------------------------------------------------------------------
| Gestão de usuários — autenticação e política declarativa
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/users/loginas', [UserController::class, 'loginas'])
        ->name("users.loginas")
        ->middleware('can:impersonate,App\Models\User');

    Route::get('/users', [UserController::class, 'index'])
        ->name('users.index')
        ->middleware('can:viewAny,App\Models\User');
    Route::get('/users/create', [UserController::class, 'create'])
        ->name('users.create')
        ->middleware('can:viewAny,App\Models\User');
    Route::post('/users', [UserController::class, 'store'])
        ->name('users.store')
        ->middleware('can:viewAny,App\Models\User');
    Route::get('/users/{user}', [UserController::class, 'show'])
        ->name('users.show')
        ->middleware('can:view,user');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->name('users.edit')
        ->middleware('can:update,user');
    Route::patch('/users/{user}', [UserController::class, 'update'])
        ->name('users.update')
        ->middleware('can:update,user');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware('can:update,user');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->name('users.destroy')
        ->middleware('can:delete,user');

    Route::get('/roles/assignments', [UserController::class, 'roleAssignments'])
        ->name('role-assignments.index');
    Route::post('/roles/assignments/{assignment}/contest', [UserController::class, 'contestRoleAssignment'])
        ->name('role-assignments.contest');
});

/*
|--------------------------------------------------------------------------
| Eventos e moderação — autenticação e política declarativa
|--------------------------------------------------------------------------
*/
Route::put("/events/validate/{event}", [EventController::class, "aprovar"])
    ->name("events.validate")
    ->middleware('can:moderate,event');
Route::put("/events/invalidate/{event}", [EventController::class, "desaprovar"])
    ->name("events.invalidate")
    ->middleware('can:moderate,event');

Route::middleware('auth')->group(function () {
    Route::get('/events', [EventController::class, 'index'])
        ->name('events.index')
        ->middleware('can:viewAny,App\Models\Event');
    Route::get('/events/create', [EventController::class, 'create'])
        ->name('events.create')
        ->middleware('can:create,App\Models\Event');
    Route::post('/events', [EventController::class, 'store'])
        ->name('events.store')
        ->middleware('can:create,App\Models\Event');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])
        ->name('events.edit')
        ->middleware('can:update,event');
    Route::patch('/events/{event}', [EventController::class, 'update'])
        ->name('events.update')
        ->middleware('can:update,event');
    Route::put('/events/{event}', [EventController::class, 'update'])
        ->middleware('can:update,event');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])
        ->name('events.destroy')
        ->middleware('can:delete,event');
});

// Acesso público por link assinado ou sessão de moderação é validado no controlador.
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

Route::get("/attachment/download/{attachment}",[AttachmentController::class, "download"])->name("attachments.download");
Route::delete("/attachment/{attachment}",[AttachmentController::class, "destroy"])
    ->name("attachments.destroy")
    ->middleware(['auth', 'can:delete,attachment']);

Route::get("/api/eventos", [ApiController::class, "getAllEvents"]);
Route::get("/api/defesas", [ApiController::class, "getAllDefenses"]);

/*
|--------------------------------------------------------------------------
| Defesas — autenticação e política declarativa
|--------------------------------------------------------------------------
*/
Route::post("/defenses/import", [DefenseController::class, "importFromReplicado"])
    ->name("defenses.import")
    ->middleware(['auth', 'can:import,App\Models\Defense']);

Route::get("/defenses/import", [DefenseController::class, "rejectImportGet"]);

Route::middleware('auth')->group(function () {
    Route::get('/defenses', [DefenseController::class, 'index'])
        ->name('defenses.index')
        ->middleware('can:viewAny,App\Models\Defense');
    Route::get('/defenses/create', [DefenseController::class, 'create'])
        ->name('defenses.create')
        ->middleware('can:viewAny,App\Models\Defense');
    Route::post('/defenses', [DefenseController::class, 'store'])
        ->name('defenses.store')
        ->middleware('can:viewAny,App\Models\Defense');
    Route::get('/defenses/{defense}', [DefenseController::class, 'show'])
        ->name('defenses.show')
        ->whereNumber('defense')
        ->middleware('can:view,defense');
    Route::get('/defenses/{defense}/edit', [DefenseController::class, 'edit'])
        ->name('defenses.edit')
        ->whereNumber('defense')
        ->middleware('can:update,defense');
    Route::patch('/defenses/{defense}', [DefenseController::class, 'update'])
        ->name('defenses.update')
        ->whereNumber('defense')
        ->middleware('can:update,defense');
    Route::put('/defenses/{defense}', [DefenseController::class, 'update'])
        ->name('defenses.update')
        ->whereNumber('defense')
        ->middleware('can:update,defense');
    Route::delete('/defenses/{defense}', [DefenseController::class, 'destroy'])
        ->name('defenses.destroy')
        ->whereNumber('defense')
        ->middleware('can:delete,defense');
});

/*
|--------------------------------------------------------------------------
| Inscrições — fluxo público e gestão declarativa
|--------------------------------------------------------------------------
*/
Route::get("/inscricao/{slug}", [RegistrationController::class, "create"])->name("registration.create");
Route::post("/inscricao/{slug}", [RegistrationController::class, "store"])
    ->name("registration.store")
    ->middleware("throttle:registration");

Route::middleware('auth')->group(function () {
    Route::get("/events/{event}/subscriptions", [RegistrationController::class, "index"])
        ->name("registration.index")
        ->middleware('can:viewRegistrations,event');
    Route::get("/subscription/{registration}", [RegistrationController::class, "show"])
        ->name("registration.show")
        ->middleware('can:view,registration');
    Route::delete("/subscription/{registration}", [RegistrationController::class, "destroy"])
        ->name("registration.destroy")
        ->middleware('can:delete,registration');
});

Route::get("/tv/defesas", [TVController::class, "defesas"]);

Route::get("/tv/defesas-imagens", [TVController::class, "defesasEImagens"]);
