<?php

use App\Http\Controllers\DashboardAuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::post('adminRegister',[DashboardAuthController::class,'adminRegister']);
Route::post('adminLogin',[DashboardAuthController::class, 'adminLogin']);
Route::group( ['prefix' => 'admin','middleware' => ['auth:admin-api','scopes:admin'] ],function(){
    // authenticated staff routes here
    Route::post('/adminAccountEdit/{id}',[DashboardAuthController::class,'adminAccountEdit']);
    Route::post('/ownerAccountEdit/{id}/{pharmacy_id
    }',[DashboardAuthController::class,'ownerAccountEdit']);
    Route::post('ownerRegister/{pharmacy_id}',[DashboardAuthController::class,'ownerRegister']);
    Route::post('adminLogout',[DashboardAuthController::class, 'adminLogout']);
    //supplier
    Route::post('/addSupplier/{companyId}', [DashboardController::class, 'addSupplier',]);
    Route::post('/editSupplier/{companyId}', [DashboardController::class, 'editSupplier',]);
    Route::get('/getAllSuppliers', [DashboardController::class, 'getAllSuppliers',]);
    Route::get('/getSuppliersByCompany/{companyId}', [DashboardController::class, 'getSuppliersByCompany',]);

    //pharmacy
    Route::post('/addPharmacy', [DashboardController::class, 'addPharmacy',]);
    Route::put('/editPharmacy/{id}', [DashboardController::class, 'editPharmacy',]);
    Route::get('/getAllPharmacies', [DashboardController::class, 'getAllPharmacies',]);
    Route::get('getPharmacyOwner/{pharmacyId}', [DashboardController::class, 'getPharmacyOwner',]);

    //company
    Route::post('/addCompany', [DashboardController::class, 'addCompany',]);
    Route::put('/editCompany/{id}', [DashboardController::class, 'editCompany',]);
    Route::get('/getAllCompanies', [DashboardController::class, 'getAllCompanies',]);
    Route::get('/getDrugsByCompany/{companyId}', [DashboardController::class, 'getDrugsByCompany']);
    //category
    Route::post('/addDrugCategory', [DashboardController::class, 'addDrugCategory']);
    Route::post('/editDrugCategory/{id}', [DashboardController::class, 'editDrugCategory']);
    Route::get('/getAllCategories', [DashboardController::class, 'getAllCategories']);
    Route::get('/getDrugsByCategory/{companyId}', [DashboardController::class, 'getDrugsByCategory']);
    //drug
    Route::post('/addDrug/{categoryId}/{companyId}', [DashboardController::class, 'addDrug']);
    Route::post('/editDrug/{categoryId}/{companyId}/{drugId}', [DashboardController::class, 'editDrug']);
    Route::get('/getAllDrugs', [DashboardController::class, 'getAllDrugs']);
    Route::get('searchForDrugDash/{drugName}',[DashboardController::class, 'searchForDrugDash']);

});

