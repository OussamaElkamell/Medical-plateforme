<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;

use App\Http\Controllers\{
    DmeController,
    ConsultationController,
    ExamenController,
    HistoriqueDmeController,
    TypeExamenController,
    TypeAnalyseController,
    PatientController,
    AntecedentController,
    TraitementChroniqueController
};

// -------------------------------------------
// 🔐 AUTH PUBLIQUE
// -------------------------------------------

Route::post('login', [UserController::class, 'login']);


// -------------------------------------------
// 👤 AUTHENTIFIÉ (tous les rôles confondus)
// -------------------------------------------
Route::middleware(['auth:api'])->group(function () {

    // Infos utilisateur connecté
    Route::get('/me', function (Request $request) {
        return $request->user()->load('roles');
    });

    // -------------------------------------------
    // 🟡 ADMIN
    // -------------------------------------------
    Route::middleware(['role:admin'])->group(function () {

        // 🔸 Gestion des rôles
        Route::get('/roles', [RoleController::class, 'listRoles']);

        // 🔸 CRUD utilisateurs
        Route::post('/users', [UserController::class, 'createUser']);
        Route::get('/users', [UserController::class, 'listUsers']);
        Route::put('/users/{id}', [UserController::class, 'updateUser']);
        Route::delete('/users/{id}', [UserController::class, 'deleteUser']);

        // 🔸 Lister par rôle
        Route::get('/medecins', [UserController::class, 'listMedecins']);
        Route::get('/infirmiers', [UserController::class, 'listInfirmiers']);
        Route::get('/patients-list', [UserController::class, 'listPatients']); // 🔹 renommé pour éviter le conflit

        // 🔸 CRUD complet sur les patients
        Route::apiResource('patients', PatientController::class);

        // 🔸 Types d'examens / analyses
        Route::apiResource('type-examens', TypeExamenController::class);
        Route::apiResource('type-analyses', TypeAnalyseController::class);
    });

    // -------------------------------------------
    // 🩺 MÉDECIN
    // -------------------------------------------
    Route::middleware(['role:medecin'])->group(function () {

        // 👨‍⚕️ Patients visibles par le médecin
        Route::get('/mes-patients', [PatientController::class, 'index']);
        Route::get('/mes-patients/{patient}', [PatientController::class, 'show']);
        Route::get('/mes-patients/{patient}/historique', [HistoriqueDmeController::class, 'show']);

        // 📋 Consultations, examens, DME
        Route::apiResource('consultations', ConsultationController::class);
        Route::apiResource('examens', ExamenController::class);
        Route::apiResource('dmes', DmeController::class);

        // Antécédents / Traitements
        Route::apiResource('antecedents', AntecedentController::class);
        Route::apiResource('traitements', TraitementChroniqueController::class);
    });

    // -------------------------------------------
    // 🧍 PATIENT
    // -------------------------------------------
    Route::middleware(['role:patient'])->group(function () {

        // 🩺 Son DME et historique
        Route::get('/mon-dme', [DmeController::class, 'showMine']);
        Route::get('/mon-historique', [HistoriqueDmeController::class, 'showMine']);

        // 📋 Ses consultations & examens
        Route::get('/mes-consultations', [ConsultationController::class, 'listMine']);
        Route::get('/mes-examens', [ExamenController::class, 'listMine']);

        // 🧠 Ses antécédents / traitements
        Route::get('/mes-antecedents', [AntecedentController::class, 'listMine']);
        Route::get('/mes-traitements', [TraitementChroniqueController::class, 'listMine']);
    });

    // -------------------------------------------
    // 🧪 INFIRMIER
    // -------------------------------------------
    Route::middleware(['role:infirmier'])->group(function () {

        // 🔹 Lecture seule sur les patients
        Route::get('/patients-lecture', [PatientController::class, 'index']);
        Route::get('/patients-lecture/{patient}', [PatientController::class, 'show']);

        // 🔹 Peut ajouter antécédents ou traitements
        Route::post('/antecedents', [AntecedentController::class, 'store']);
        Route::post('/traitements', [TraitementChroniqueController::class, 'store']);
    });
});
