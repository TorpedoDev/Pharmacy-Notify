<?php
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\DrugPriceController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\MarketplaceOrderController;
use App\Http\Controllers\Admin\MedicationController;
use App\Http\Controllers\Admin\MessagePackController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\TenantMessagesController;
use App\Http\Controllers\Admin\SubscriptionPaymentController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;





// lang

Route::get("lang/{lang}" , function($lang){
    if(! in_array($lang , ['ar' , 'en'])){
        session(['locale' => 'en']);
    }

    session(['locale' => $lang]);
    return redirect()->back();

})->name("app.setlocale");


// Admin Auth

Route::prefix('admin')->middleware("locale")->group(function () {
    Route::get('login' , [AdminAuthController::class, 'login'])->name("admin.login");
    Route::post('login' , [AdminAuthController::class, 'signIn'])->name("admin.signin");
    Route::post('logout' , [AdminAuthController::class, 'logout'])->name("admin.logout");
});


Route::prefix('admin')->name('admin.')->middleware(["admin-auth" , "locale"])->group(function(){
    Route::get("dashboard" , [AdminDashboardController::class , "index"])->name("dashboard");
    Route::get("plans/toggle-status/{plan}" , [PlanController::class, "toggleStatus"])->name("plans.toggle-status");
    Route::resource("plans" , PlanController::class);
    Route::resource("tenants" , TenantController::class);
    Route::get("tenants/{tenant}/messages" , [TenantMessagesController::class, "show"])->name("tenants.messages");
    Route::post("tenants/{tenant}/messages" , [TenantMessagesController::class, "grant"])->name("tenants.messages.grant");
    Route::get("settings/payment" , [PaymentSettingsController::class, "edit"])->name("settings.payment");
    Route::put("settings/payment" , [PaymentSettingsController::class, "update"])->name("settings.payment.update");
    Route::resource("message-packs" , MessagePackController::class)->only(["index", "store", "update", "destroy"]);
    Route::resource("subscriptions" , SubscriptionController::class);

    Route::get("payments" , [SubscriptionPaymentController::class, "index"])->name("payments.index");
    Route::get("payments/{payment}/receipt" , [SubscriptionPaymentController::class, "receipt"])->name("payments.receipt");
    Route::patch("payments/{payment}/approve" , [SubscriptionPaymentController::class, "approve"])->name("payments.approve");
    Route::patch("payments/{payment}/reject" , [SubscriptionPaymentController::class, "reject"])->name("payments.reject");
    Route::resource("users" , UserController::class);

    Route::get("drug-prices" , [DrugPriceController::class, "index"])->name("drug-prices.index");
    Route::post("drug-prices" , [DrugPriceController::class, "store"])->name("drug-prices.store");

    // Medications shared with every pharmacy
    Route::get("medications" , [MedicationController::class, "index"])->name("medications.index");
    Route::get("medications/template" , [MedicationController::class, "template"])->name("medications.template");
    Route::post("medications" , [MedicationController::class, "store"])->name("medications.store");
    Route::delete("medications/{medication}" , [MedicationController::class, "destroy"])->name("medications.destroy");

    Route::get("marketplace-orders" , [MarketplaceOrderController::class, "index"])->name("marketplace-orders.index");
    Route::get("marketplace-orders/{order}" , [MarketplaceOrderController::class, "show"])->name("marketplace-orders.show");


    Route::get("profile" , [ProfileController::class, "index"])->name("profile.index");
    Route::put("profile/update" , [ProfileController::class, "updateInformation"])->name("profile.updateinfo");
    Route::put("password/update" , [ProfileController::class, "changePassword"])->name("profile.updatepass");
     
    Route::get("backups", [BackupController::class, "index"])->name("backups.index");
    Route::post("backups", [BackupController::class, "store"])->name("backups.store");
    Route::get("backups/{name}", [BackupController::class, "download"])->name("backups.download");
    Route::delete("backups/{name}", [BackupController::class, "destroy"])->name("backups.destroy");

    Route::get("xx" , function(){
        return view("admin.profile");
    });
});