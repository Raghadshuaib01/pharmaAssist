<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PharmaAssistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardAuthController;

    // no need for Auth
    Route::post('user/Login',[DashboardAuthController::class, 'userLogin']);
    // Auth needed
    Route::group( ['prefix' => 'user','middleware' => ['auth:user-api','scopes:user'] ],function(
    ){  // just for owner
        Route::post('addTrainee', [PharmaAssistController::class, 'addTrainee']);
        Route::post('/traineeAccountEdit', [PharmaAssistController::class, 'traineeAccountEdit']);
        Route::get('getAllTrainees', [PharmaAssistController::class, 'getAllTrainees']);
        // for owner & trainee
        Route::post('Logout',[DashboardAuthController::class, 'userLogout']);
        Route::get('/getAllSuppliers', [DashboardController::class, 'getAllSuppliers',]);
        Route::get('/getAllCompanies', [DashboardController::class, 'getAllCompanies',]);
        Route::get('/getAllCategories', [DashboardController::class, 'getAllCategories']);
        Route::get('/getDrugsByCompany/{companyId}', [DashboardController::class, 'getDrugsByCompany']);
        //customerBill
        Route::post('addCustomerBill',[PharmaAssistController::class, 'addCustomerBill']);
        Route::get('showCustomerBill/{bill_id}',[PharmaAssistController::class, 'showCustomerBill']);
        Route::get('getAllCustomerBills',[PharmaAssistController::class, 'getAllCustomerBills']);
        //supplierBill
        Route::post('addSupplierBill',[PharmaAssistController::class, 'addSupplierBill']);
        Route::get('showSupplierBill/{bill_id}',[PharmaAssistController::class, 'showSupplierBill']);
        Route::get('getAllSupplierBills',[PharmaAssistController::class, 'getAllSupplierBills']);
        Route::get('getSuppliersByCompany/{companyId}',[DashboardController::class, 'getSuppliersByCompany']);

        //backBill
        Route::post('addBackBill',[PharmaAssistController::class, 'addBackBill']);
        Route::get('showBackBill/{bill_id}',[PharmaAssistController::class, 'showBackBill']);
        Route::get('getAllBackBills',[PharmaAssistController::class, 'getAllBackBills']);
        //pharmacy_drugs
        Route::get('showMyDrugs',[PharmaAssistController::class, 'getMyDrugs']);
        Route::get('showMyDrugsByCompany/{companyId}',[PharmaAssistController::class, 'getMyDrugsByCompany']);
        Route::get('showMyDrugsByCategory/{categoryId}',[PharmaAssistController::class, 'getMyDrugsByCategory']);
        Route::get('showWantingDrugs',[PharmaAssistController::class, 'showWantingDrugs']);
        Route::get('showDrug/{drugId}',[PharmaAssistController::class, 'showDrug']);
        Route::get('searchForDrug/{drugName}',[PharmaAssistController::class, 'searchForDrug']);
        //reports
        Route::get('getCustomerBillsByDate',[PharmaAssistController::class, 'getCustomerBillsByDate']);
        Route::get('calculateTotalMonthlyProfit',[PharmaAssistController::class, 'calculateTotalMonthlyProfit']);

    });


