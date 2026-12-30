<?php

use App\Http\Controllers\User\BillingController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\DrugPriceController;
use App\Http\Controllers\User\ExpiringListingController;
use App\Http\Controllers\User\IndexController;
use App\Http\Controllers\User\MarketplaceController;
use App\Http\Controllers\User\MarketplaceOrderController;
use App\Http\Controllers\User\MedicationController;
use App\Http\Controllers\User\MissingMedicationController;
use App\Http\Controllers\User\PatientController;
use App\Http\Controllers\User\PatientTreatmentController;
use App\Http\Controllers\User\PharmacyRegistrationController;
use App\Http\Controllers\User\PrescriptionController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\UsersController;
use App\Http\Controllers\User\WhatsAppConnectionController;
use Illuminate\Support\Facades\Route;




Route::middleware("locale")->group(function(){

   Route::get('/', [IndexController::class, "index"] )->name("index");
   Route::get('pharmacy/register', [IndexController::class, "index"] )->name("pharmacy.register");

// Public signup: pharmacy + first user + free trial, then straight to the dashboard
Route::post('/register-pharmacy', [PharmacyRegistrationController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('pharmacy.store');

// Old Meta embedded signup, not part of the signup anymore (WhatsApp is handled later)
Route::get('/whatsapp/connect', [IndexController::class, 'showWhatsappEmbedded'])
    ->name('whatsapp.connect');

Route::post('/whatsapp/embedded-signup', [IndexController::class, 'handleWhatsappEmbedded'])
    ->name('whatsapp.handle');



Route::view("/privacy-policy" , "privacy-policy")->name('privacy-policy');
Route::view("/terms" , "terms")->name('terms');
Route::view("/data-deletion" , "data-deletion")->name('data-deletion');


    Route::get('/oauth/whatsapp', function () {
    return response('OK', 200);
});

});

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth' , 'locale'])->group(function () {

    // Always reachable, even when the subscription has ended
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get("billing", [BillingController::class, "index"])->name("billing.index");
    Route::post("billing/payments", [BillingController::class, "storePayment"])->name("billing.payments.store");

    Route::get("profile" , [ProfileController::class, "index"])->name("profile.index");
    Route::put("profile/update" , [ProfileController::class, "updateInformation"])->name("profile.updateinfo");
    Route::put("password/update" , [ProfileController::class, "changePassword"])->name("profile.updatepass");
    Route::put("profile/reminders" , [ProfileController::class, "updateReminders"])->name("profile.reminders");

    // The app itself: only while the pharmacy has a free trial or a paid subscription
    Route::middleware('subscribed')->group(function () {

        Route::get("/dashboard" , [DashboardController::class , "index"])->name("dashboard");

        Route::get("patients/toggle-status/{patient}" , [PatientController::class, "toggleStatus"])->name("patients.toggle-status");
        Route::resource("/patients" , PatientController::class);
        Route::resource("/medications" , MedicationController::class);
        Route::resource("/missingmedications" , MissingMedicationController::class);

        // Near-expiry medications marketplace
        Route::get("listings/import", [ExpiringListingController::class, "importForm"])->name("listings.import");
        Route::post("listings/import", [ExpiringListingController::class, "import"])->name("listings.import.store");
        Route::get("listings/template", [ExpiringListingController::class, "template"])->name("listings.template");
        Route::resource("listings", ExpiringListingController::class)->except(['show']);
        Route::get("marketplace", [MarketplaceController::class, "index"])->name("marketplace.index");
        Route::get("marketplace/{listing}", [MarketplaceController::class, "show"])->name("marketplace.show");
        Route::post("marketplace/{listing}/order", [MarketplaceController::class, "order"])->name("marketplace.order");
        Route::get("marketplace-orders", [MarketplaceOrderController::class, "index"])->name("marketplace-orders.index");
        Route::patch("marketplace-orders/{order}/status", [MarketplaceOrderController::class, "updateStatus"])->name("marketplace-orders.status");

        Route::get("drug-prices", [DrugPriceController::class, "index"])->name("drug-prices.index");

        Route::resource("prescriptions", PrescriptionController::class);


        Route::post("treatments/{treatment}/renew", [PatientTreatmentController::class, "renew"])->name("treatments.renew");

        Route::resource("users" , UsersController::class);

        // The pharmacy's own WhatsApp number (QR link) and the messages sent from it
        Route::get("whatsapp", [WhatsAppConnectionController::class, "index"])->name("whatsapp-session.index");
        Route::get("whatsapp/status", [WhatsAppConnectionController::class, "status"])->name("whatsapp-session.status");
        Route::post("whatsapp/start", [WhatsAppConnectionController::class, "start"])->name("whatsapp-session.start");
        Route::delete("whatsapp", [WhatsAppConnectionController::class, "disconnect"])->name("whatsapp-session.disconnect");
        Route::post("whatsapp-messages/{message}/resend", [WhatsAppConnectionController::class, "resend"])->name("whatsapp-messages.resend");

    });

});

require __DIR__.'/auth.php';
