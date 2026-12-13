<?php

use App\Http\Controllers\Web\AgreementEmailActionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('signed')->group(function () {
    Route::get('/agreements/{agreement}/email-action', [AgreementEmailActionController::class, 'show'])
        ->name('agreements.email-action.show');
    Route::post('/agreements/{agreement}/email-action', [AgreementEmailActionController::class, 'submit'])
        ->name('agreements.email-action.submit');
});
