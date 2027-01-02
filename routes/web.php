<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CustomerRegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OperatorRegisterController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Driver;
use App\Http\Controllers\Operator;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\BookingTrackController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\DemoController;
use App\Http\Controllers\Public\HelpController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\MarketplaceController;
use App\Http\Controllers\Public\MicrositeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\SuggestController;
use App\Http\Controllers\Webhooks\RazorpayWebhookController;
use App\Http\Middleware\ResolveMicrositeTenant;
use Illuminate\Support\Facades\Route;

// ---------- Public website ----------
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/services', 'services')->name('services');
    Route::get('/become-a-partner', 'partner')->name('partner');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/download-app', 'app')->name('app.download');
    Route::get('/open', 'open')->name('app.open'); // start URL of the Android app
    Route::get('/taxi-booking-software', 'solution')->defaults('page', 'taxi')->name('solutions.taxi');
    Route::get('/fleet-management-software', 'solution')->defaults('page', 'fleet')->name('solutions.fleet');
    Route::get('/vehicle-contract-billing-software', 'solution')->defaults('page', 'contract')->name('solutions.contract');
    Route::get('/taxi-billing-software', 'solution')->defaults('page', 'billing')->name('solutions.billing');
    Route::get('/taxi-driver-management', 'solution')->defaults('page', 'drivers')->name('solutions.drivers');
    Route::get('/vehicle-expense-management', 'solution')->defaults('page', 'expense')->name('solutions.expense');
    Route::get('/truck-fleet-management', 'solution')->defaults('page', 'truck')->name('solutions.truck');
    Route::get('/jcb-fleet-management', 'solution')->defaults('page', 'jcb')->name('solutions.jcb');
    Route::get('/taxi-driver-app', 'solution')->defaults('page', 'driver')->name('solutions.driver');
    Route::get('/privacy-policy', 'legal')->defaults('page', 'privacy')->name('legal.privacy');
    Route::get('/terms-and-conditions', 'legal')->defaults('page', 'terms')->name('legal.terms');
    Route::get('/cancellation-refund-policy', 'legal')->defaults('page', 'refund')->name('legal.refund');
    Route::get('/shipping-delivery-policy', 'legal')->defaults('page', 'shipping')->name('legal.shipping');
});
Route::redirect('/pricing', '/become-a-partner#pricing');
Route::get('/demo', [DemoController::class, 'show'])->name('demo');
Route::post('/demo/{role}', [DemoController::class, 'start'])->whereIn('role', ['owner', 'driver'])->middleware('throttle:demo')->name('demo.start');
Route::get('/help', [HelpController::class, 'index'])->name('help');
Route::get('/help/{topic}', [HelpController::class, 'show'])->where('topic', '[a-z-]+')->name('help.show');
Route::get('/blog', [ArticleController::class, 'index'])->name('articles');
Route::get('/blog/{slug}', [ArticleController::class, 'show'])->where('slug', '[a-z-]+')->name('articles.show');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:forms')->name('contact.store');
Route::post('/enquiry', [ContactController::class, 'enquiry'])->middleware('throttle:forms')->name('enquiry.store');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/locale/{locale}', LocaleController::class)->name('locale');
// ---------- Operator booking page & customer booking tracking ----------
Route::prefix('o/{slug}')->name('microsite.')->middleware(ResolveMicrositeTenant::class)->where(['slug' => '[a-z0-9-]+'])->group(function () {
    Route::get('/', [MicrositeController::class, 'show'])->name('show');
    Route::post('/fare', [MicrositeController::class, 'preview'])->middleware('throttle:fare-preview')->name('preview');
    Route::post('/otp', [MicrositeController::class, 'sendOtp'])->middleware('throttle:otp-send')->name('otp.send');
    Route::post('/otp/verify', [MicrositeController::class, 'verifyOtp'])->middleware('throttle:otp-verify')->name('otp.verify');
    Route::post('/book', [MicrositeController::class, 'store'])->middleware('throttle:public-booking')->name('store');
});
Route::prefix('b/{token}')->name('booking.track')->where(['token' => '[A-Za-z0-9]{40}'])->controller(BookingTrackController::class)->group(function () {
    Route::get('/', 'show')->name('');
    Route::post('/cancel', 'cancel')->middleware('throttle:track-actions')->name('.cancel');
    Route::post('/review', 'review')->middleware('throttle:track-actions')->name('.review');
    Route::post('/paid', 'claim')->middleware('throttle:track-actions')->name('.claim');
    Route::get('/invoice', 'invoice')->middleware('throttle:track-actions')->name('.invoice');
});
// ---------- Marketplace (Taxi module operators) ----------
Route::prefix('cabs')->name('marketplace.')->controller(MarketplaceController::class)->group(function () {
    Route::get('/', 'search')->middleware('throttle:marketplace-search')->name('search');
    Route::get('/go/{slug}', 'go')->where('slug', '[a-z0-9-]+')->name('go');
    Route::post('/otp', 'sendOtp')->middleware('throttle:otp-send')->name('otp.send');
    Route::post('/otp/verify', 'verifyOtp')->middleware('throttle:otp-verify')->name('otp.verify');
    Route::post('/quotes', 'quote')->middleware('throttle:public-booking')->name('quote');
    Route::get('/requests/{lead}', 'lead')->where('lead', '[A-Za-z0-9]{40}')->name('lead');
    Route::get('/{city}', 'city')->where('city', '[a-z0-9-]+')->name('city');
});
// ---------- Autosuggest (pickup/drop, cities) ----------
Route::middleware('throttle:suggest')->controller(SuggestController::class)->group(function () {
    Route::get('/suggest/places', 'places')->name('suggest.places');
    Route::get('/suggest/cities', 'cities')->name('suggest.cities');
});

Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.razorpay');

// ---------- Authentication ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('/register/operator', [OperatorRegisterController::class, 'create'])->name('register.operator');
    Route::post('/register/operator', [OperatorRegisterController::class, 'store'])->middleware('throttle:register')->name('register.operator.store');
    Route::get('/register', [CustomerRegisterController::class, 'create'])->name('register.customer');
    Route::post('/register', [CustomerRegisterController::class, 'store'])->middleware('throttle:register')->name('register.customer.store');

    Route::post('/login/otp', [OtpLoginController::class, 'send'])->middleware('throttle:otp-send')->name('login.otp.send');
    Route::post('/login/otp/verify', [OtpLoginController::class, 'verify'])->middleware('throttle:otp-verify')->name('login.otp.verify');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:forms')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:forms')->name('password.update');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---------- Super Admin / platform staff ----------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'type:super_admin,platform_staff', 'platform'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->middleware('permission:admin.dashboard.view')->name('dashboard');

    Route::middleware('permission:admin.tenants.view')->group(function () {
        Route::get('/operators', [Admin\TenantController::class, 'index'])->name('tenants.index');
        Route::get('/operators/{tenant}', [Admin\TenantController::class, 'show'])->name('tenants.show');
        Route::get('/kyc/{document}/file', [Admin\KycController::class, 'download'])->name('kyc.download');
    });
    Route::middleware('permission:admin.tenants.manage')->group(function () {
        Route::controller(Admin\TenantController::class)->group(function () {
            Route::post('/operators/{tenant}/approve', 'approve')->name('tenants.approve');
            Route::post('/operators/{tenant}/reject', 'reject')->name('tenants.reject');
            Route::post('/operators/{tenant}/suspend', 'suspend')->name('tenants.suspend');
            Route::post('/operators/{tenant}/reactivate', 'reactivate')->name('tenants.reactivate');
            Route::post('/operators/{tenant}/kyc', 'kyc')->name('tenants.kyc');
            Route::post('/operators/{tenant}/business-type', 'businessType')->name('tenants.business-type');
        });
        Route::post('/kyc/{document}/review', [Admin\KycController::class, 'review'])->name('kyc.review');
    });

    Route::middleware('permission:admin.subscriptions.manage')->controller(Admin\SubscriptionController::class)->group(function () {
        Route::get('/subscriptions', 'index')->name('subscriptions.index');
        Route::post('/operators/{tenant}/subscriptions', 'activate')->name('subscriptions.activate');
        Route::post('/subscriptions/{subscription}/change-plan', 'changePlan')->name('subscriptions.change-plan');
        Route::post('/subscriptions/{subscription}/extend', 'extend')->name('subscriptions.extend');
        Route::post('/subscriptions/{subscription}/cancel', 'cancel')->name('subscriptions.cancel');
        Route::post('/subscriptions/{subscription}/payments', 'recordPayment')->name('subscriptions.payments.store');
        Route::get('/invoices/{payment}', 'invoice')->name('invoices.show');
    });

    Route::middleware('permission:admin.plans.manage')->group(function () {
        Route::resource('plans', Admin\PlanController::class)->except(['show', 'destroy']);
    });

    Route::middleware('permission:admin.support.manage')->group(function () {
        Route::get('/enquiries', [Admin\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}', [Admin\EnquiryController::class, 'update'])->name('enquiries.update');
        Route::get('/support', [Admin\SupportTicketController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [Admin\SupportTicketController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [Admin\SupportTicketController::class, 'reply'])->name('support.reply');
        Route::patch('/support/{ticket}', [Admin\SupportTicketController::class, 'update'])->name('support.update');
    });

    Route::middleware('permission:admin.users.manage')->group(function () {
        Route::get('/staff', [Admin\StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [Admin\StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [Admin\StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{member}/edit', [Admin\StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{member}', [Admin\StaffController::class, 'update'])->name('staff.update');
    });

    Route::middleware('permission:admin.settings.manage')->group(function () {
        Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test/{integration}', [Admin\SettingsController::class, 'test'])->middleware('throttle:forms')->name('settings.test');
        Route::get('/message-log', [Admin\MessageLogController::class, 'index'])->name('messages.index');
    });
    Route::middleware('permission:admin.reports.view')->group(function () {
        Route::get('/finance/settlements', [Admin\FinanceController::class, 'settlements'])->name('finance.settlements');
        Route::get('/finance/reports', [Admin\FinanceController::class, 'reports'])->name('finance.reports');
    });
    Route::post('/finance/settlements/{tenant}', [Admin\FinanceController::class, 'settle'])->middleware('permission:admin.subscriptions.manage')->name('finance.settle');
    Route::get('/audit-log', [Admin\AuditLogController::class, 'index'])->middleware('permission:admin.audit.view')->name('audit.index');
});

// ---------- Operator panel ----------
Route::prefix('app')->name('operator.')->middleware(['auth', 'type:operator,vendor', 'tenant'])->group(function () {
    Route::get('/status', Operator\AccountStatusController::class)->name('status');

    // Available even while pending/suspended/expired: profile, KYC, subscription, support.
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/profile', [Operator\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Operator\ProfileController::class, 'update'])->name('profile.update');
        Route::get('/kyc', [Operator\KycController::class, 'index'])->name('kyc.index');
        Route::post('/kyc', [Operator\KycController::class, 'store'])->middleware('throttle:forms')->name('kyc.store');
        Route::delete('/kyc/{document}', [Operator\KycController::class, 'destroy'])->name('kyc.destroy');
        Route::get('/kyc/{document}/file', [Operator\KycController::class, 'download'])->name('kyc.download');
    });
    Route::middleware('permission:subscription.manage')->group(function () {
        Route::get('/subscription', [Operator\SubscriptionController::class, 'show'])->name('subscription');
        Route::post('/subscription/checkout', [Operator\CheckoutController::class, 'store'])->middleware('throttle:forms')->name('checkout.store');
        Route::post('/subscription/checkout/verify', [Operator\CheckoutController::class, 'verify'])->name('checkout.verify');
        Route::get('/subscription/invoices/{payment}', [Operator\SubscriptionController::class, 'invoice'])->name('subscription.invoices.show');
    });
    Route::controller(Operator\SupportTicketController::class)->group(function () {
        Route::get('/support', 'index')->name('support.index');
        Route::get('/support/new', 'create')->name('support.create');
        Route::post('/support', 'store')->middleware('throttle:forms')->name('support.store');
        Route::get('/support/{ticket}', 'show')->name('support.show');
        Route::post('/support/{ticket}/reply', 'reply')->middleware('throttle:forms')->name('support.reply');
        Route::post('/support/{ticket}/close', 'close')->name('support.close');
    });

    Route::middleware(['tenant.active', 'subscription'])->group(function () {
        Route::get('/', Operator\DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

        // Organisation
        Route::resource('branches', Operator\BranchController::class)->except('show')->middleware('permission:branches.manage');
        Route::middleware('permission:staff.manage')->group(function () {
            Route::get('/staff', [Operator\StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/create', [Operator\StaffController::class, 'create'])->name('staff.create');
            Route::post('/staff', [Operator\StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{member}/edit', [Operator\StaffController::class, 'edit'])->name('staff.edit');
            Route::put('/staff/{member}', [Operator\StaffController::class, 'update'])->name('staff.update');
        });
        Route::resource('roles', Operator\RoleController::class)->except('show')->middleware('permission:roles.manage');

        // Vehicles
        Route::middleware('permission:vehicles.manage')->group(function () {
            Route::get('/vehicles/create', [Operator\VehicleController::class, 'create'])->name('vehicles.create');
            Route::post('/vehicles', [Operator\VehicleController::class, 'store'])->name('vehicles.store');
            Route::get('/vehicles/{vehicle}/edit', [Operator\VehicleController::class, 'edit'])->name('vehicles.edit');
            Route::put('/vehicles/{vehicle}', [Operator\VehicleController::class, 'update'])->name('vehicles.update');
            Route::delete('/vehicles/{vehicle}', [Operator\VehicleController::class, 'destroy'])->name('vehicles.destroy');
            Route::post('/vehicles/{vehicle}/availability', [Operator\VehicleController::class, 'toggleAvailability'])->name('vehicles.availability');
            Route::post('/vehicles/{vehicle}/documents', [Operator\FleetRecordController::class, 'storeVehicleDocument'])->name('vehicles.documents.store');
            Route::post('/vehicles/{vehicle}/maintenance', [Operator\FleetRecordController::class, 'storeMaintenance'])->name('vehicles.maintenance.store');
            Route::delete('/maintenance/{maintenance}', [Operator\FleetRecordController::class, 'destroyMaintenance'])->name('maintenance.destroy');
            Route::post('/inspections/{inspection}/resolve', [Operator\InspectionController::class, 'resolve'])->name('inspections.resolve');
            Route::post('/parts', [Operator\PartController::class, 'store'])->name('parts.store');
            Route::post('/parts/{part}/fit', [Operator\PartController::class, 'fit'])->name('parts.fit');
            Route::post('/parts/{part}/remove', [Operator\PartController::class, 'remove'])->name('parts.remove');
            Route::post('/incidents', [Operator\IncidentController::class, 'store'])->name('incidents.store');
            Route::post('/incidents/{incident}/claim', [Operator\IncidentController::class, 'claim'])->name('incidents.claim');
            Route::post('/incidents/{incident}/pay', [Operator\IncidentController::class, 'pay'])->name('incidents.pay');
            Route::post('/incidents/{incident}/close', [Operator\IncidentController::class, 'close'])->name('incidents.close');
            Route::post('/vehicles/{vehicle}/loans', [Operator\VehicleLoanController::class, 'store'])->name('loans.store');
            Route::post('/loans/{loan}/pay', [Operator\VehicleLoanController::class, 'pay'])->name('loans.pay');
            Route::post('/loans/{loan}/close', [Operator\VehicleLoanController::class, 'close'])->name('loans.close');
            Route::post('/vehicle-categories', [Operator\VehicleCategoryController::class, 'store'])->name('vehicle-categories.store');
        });
        Route::middleware('permission:expenses.manage,vehicles.manage')->group(function () {
            Route::post('/vehicles/{vehicle}/expenses', [Operator\FleetRecordController::class, 'storeExpense'])->name('vehicles.expenses.store');
            // Own URI: /expenses/{expense} belongs to general (non-vehicle) expenses below.
            Route::delete('/vehicle-expenses/{expense}', [Operator\FleetRecordController::class, 'destroyExpense'])->name('vehicle-expenses.destroy');
        });
        Route::middleware('permission:vehicles.view,vehicles.manage')->group(function () {
            Route::get('/vehicles', [Operator\VehicleController::class, 'index'])->name('vehicles.index');
            Route::get('/vehicles/{vehicle}', [Operator\VehicleController::class, 'show'])->name('vehicles.show');
            Route::get('/inspections/{inspection}/photo', [Operator\InspectionController::class, 'photo'])->name('inspections.photo');
            Route::get('/parts', [Operator\PartController::class, 'index'])->name('parts.index');
            Route::get('/incidents', [Operator\IncidentController::class, 'index'])->name('incidents.index');
            Route::get('/incidents/{incident}/photo', [Operator\IncidentController::class, 'photo'])->name('incidents.photo');
        });

        // Drivers
        Route::middleware('permission:drivers.manage')->group(function () {
            Route::get('/drivers/create', [Operator\DriverController::class, 'create'])->name('drivers.create');
            Route::post('/drivers', [Operator\DriverController::class, 'store'])->name('drivers.store');
            Route::get('/drivers/{driver}/edit', [Operator\DriverController::class, 'edit'])->name('drivers.edit');
            Route::put('/drivers/{driver}', [Operator\DriverController::class, 'update'])->name('drivers.update');
            Route::delete('/drivers/{driver}', [Operator\DriverController::class, 'destroy'])->name('drivers.destroy');
            Route::post('/drivers/{driver}/app-access', [Operator\DriverController::class, 'appAccess'])->name('drivers.app-access');
            Route::post('/drivers/{driver}/availability', [Operator\DriverController::class, 'toggleAvailability'])->name('drivers.availability');
            Route::post('/drivers/{driver}/documents', [Operator\FleetRecordController::class, 'storeDriverDocument'])->name('drivers.documents.store');
        });
        Route::middleware('permission:drivers.view,drivers.manage')->group(function () {
            Route::get('/drivers', [Operator\DriverController::class, 'index'])->name('drivers.index');
            Route::get('/drivers/{driver}', [Operator\DriverController::class, 'show'])->name('drivers.show');
        });

        // Bookings
        Route::middleware('permission:bookings.create')->group(function () {
            Route::get('/bookings/create', [Operator\BookingController::class, 'create'])->name('bookings.create');
            Route::post('/bookings', [Operator\BookingController::class, 'store'])->name('bookings.store');
            Route::post('/bookings/preview', [Operator\BookingController::class, 'preview'])->middleware('throttle:operator-preview')->name('bookings.preview');
            Route::post('/bookings/distance', [Operator\BookingController::class, 'distance'])->middleware('throttle:operator-distance')->name('bookings.distance');
        });
        Route::middleware('permission:bookings.view')->group(function () {
            Route::get('/bookings', [Operator\BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking}', [Operator\BookingController::class, 'show'])->name('bookings.show');
        });
        Route::middleware('permission:bookings.manage')->group(function () {
            Route::get('/marketplace-requests', [Operator\LeadController::class, 'index'])->name('leads.index');
            Route::post('/marketplace-requests/{offer}/accept', [Operator\LeadController::class, 'accept'])->name('leads.accept');
            Route::post('/marketplace-requests/{offer}/decline', [Operator\LeadController::class, 'decline'])->name('leads.decline');
            Route::post('/bookings/{booking}/quote', [Operator\BookingController::class, 'requote'])->name('bookings.quote');
            Route::post('/bookings/{booking}/confirm', [Operator\BookingController::class, 'confirm'])->name('bookings.confirm');
            Route::post('/bookings/{booking}/cancel', [Operator\BookingController::class, 'cancel'])->name('bookings.cancel');
        });
        Route::middleware('permission:bookings.assign')->group(function () {
            Route::post('/bookings/{booking}/assign', [Operator\BookingController::class, 'assign'])->name('bookings.assign');
            Route::post('/bookings/{booking}/start', [Operator\BookingController::class, 'start'])->name('bookings.start');
            Route::post('/bookings/{booking}/complete', [Operator\BookingController::class, 'complete'])->name('bookings.complete');
        });
        Route::middleware('permission:payments.manage')->group(function () {
            Route::post('/bookings/{booking}/payments', [Operator\BookingController::class, 'payment'])->name('bookings.payments.store');
            Route::post('/bookings/{booking}/payments/received', [Operator\BookingController::class, 'received'])->name('bookings.payments.received');
            Route::post('/bookings/{booking}/payments/claim', [Operator\BookingController::class, 'claim'])->name('bookings.payments.claim');
            Route::post('/bookings/{booking}/payments/{payment}/undo', [Operator\BookingController::class, 'undoPayment'])->name('bookings.payments.undo');
        });
        Route::middleware('permission:fares.manage')->group(function () {
            Route::get('/fare-rules', [Operator\FareRuleController::class, 'index'])->name('fares.index');
            Route::get('/fare-rules/{fareRule}/edit', [Operator\FareRuleController::class, 'edit'])->name('fares.edit');
            Route::put('/fare-rules/{fareRule}', [Operator\FareRuleController::class, 'update'])->name('fares.update');
        });

        // Fleet operations (Fleet module)
        Route::middleware('permission:fleet_trips.manage')->controller(Operator\FleetTripController::class)->group(function () {
            Route::get('/fleet-trips/create', 'create')->name('fleet-trips.create');
            Route::post('/fleet-trips', 'store')->name('fleet-trips.store');
            Route::get('/fleet-trips/availability', 'availability')->middleware('throttle:operator-preview')->name('fleet-trips.availability');
            Route::get('/fleet-trips/{trip}/edit', 'edit')->name('fleet-trips.edit');
            Route::put('/fleet-trips/{trip}', 'update')->name('fleet-trips.update');
            Route::post('/fleet-trips/{trip}/start', 'start')->name('fleet-trips.start');
            Route::post('/fleet-trips/{trip}/complete', 'complete')->name('fleet-trips.complete');
            Route::post('/fleet-trips/{trip}/cancel', 'cancel')->name('fleet-trips.cancel');
        });
        Route::middleware('permission:fleet_trips.view,fleet_trips.manage')->controller(Operator\FleetTripController::class)->group(function () {
            Route::get('/fleet-trips', 'index')->name('fleet-trips.index');
            Route::get('/fleet-trips/{trip}', 'show')->name('fleet-trips.show');
        });
        Route::middleware('permission:departments.manage')->group(function () {
            Route::get('/departments', [Operator\DepartmentController::class, 'index'])->name('departments.index');
            Route::post('/departments', [Operator\DepartmentController::class, 'store'])->name('departments.store');
            Route::put('/departments/{department}', [Operator\DepartmentController::class, 'update'])->name('departments.update');
        });
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/fleet-report', [Operator\FleetReportController::class, 'index'])->name('fleet-report.index');
            Route::get('/fleet-report/export', [Operator\FleetReportController::class, 'export'])->name('fleet-report.export');
        });

        // Company contracts
        Route::middleware('permission:contracts.manage')->group(function () {
            Route::controller(Operator\ContractController::class)->group(function () {
                Route::get('/contracts/create', 'create')->name('contracts.create');
                Route::post('/contracts', 'store')->name('contracts.store');
                Route::get('/contracts/{contract}/edit', 'edit')->name('contracts.edit');
                Route::put('/contracts/{contract}', 'update')->name('contracts.update');
                Route::post('/contracts/{contract}/close', 'close')->name('contracts.close');
                Route::post('/contracts/{contract}/vehicles', 'storeVehicle')->name('contracts.vehicles.store');
                Route::put('/contract-vehicles/{row}', 'updateVehicle')->name('contracts.vehicles.update');
                Route::delete('/contract-vehicles/{row}', 'destroyVehicle')->name('contracts.vehicles.destroy');
                Route::post('/contract-bank', 'bank')->middleware('permission:settings.manage')->name('contracts.bank');
            });
            Route::controller(Operator\ContractBillController::class)->group(function () {
                Route::get('/contracts/{contract}/bill', 'create')->name('contracts.bills.create');
                Route::post('/contracts/{contract}/bill', 'store')->name('contracts.bills.store');
                Route::post('/contract-bills/{invoice}/cancel', 'cancel')->name('contracts.bills.cancel');
                Route::post('/contract-bills/{invoice}/payments', 'pay')->name('contracts.bills.pay');
                Route::post('/contract-payments/{payment}/undo', 'undo')->name('contracts.payments.undo');
            });
            Route::get('/attendance', [Operator\AttendanceController::class, 'index'])->name('attendance.index');
            Route::post('/attendance', [Operator\AttendanceController::class, 'store'])->name('attendance.store');
        });
        Route::middleware('permission:contracts.view,contracts.manage')->group(function () {
            Route::get('/contracts', [Operator\ContractController::class, 'index'])->name('contracts.index');
            Route::get('/contracts/{contract}', [Operator\ContractController::class, 'show'])->name('contracts.show');
            Route::get('/contracts/{contract}/log-sheet', [Operator\ContractBillController::class, 'logSheet'])->name('contracts.log-sheet');
            Route::get('/contract-bills/{invoice}', [Operator\ContractBillController::class, 'show'])->name('contracts.bills.show');
            Route::get('/contract-bills/{invoice}/pdf', [Operator\ContractBillController::class, 'pdf'])->name('contracts.bills.pdf');
            Route::get('/attendance/{log}/photo', [Operator\AttendanceController::class, 'photo'])->name('attendance.photo');
        });

        // Finance
        Route::middleware('permission:invoices.view,invoices.manage')->group(function () {
            Route::get('/invoices', [Operator\InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [Operator\InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('/invoices/{invoice}/pdf', [Operator\InvoiceController::class, 'pdf'])->name('invoices.pdf');
        });
        Route::middleware('permission:invoices.manage')->group(function () {
            Route::post('/bookings/{booking}/invoice', [Operator\InvoiceController::class, 'store'])->name('invoices.store');
            Route::post('/invoices/{invoice}/credit-note', [Operator\InvoiceController::class, 'creditNote'])->name('invoices.credit-note');
        });
        Route::middleware('permission:expenses.manage')->group(function () {
            Route::get('/expenses', [Operator\ExpenseController::class, 'index'])->name('expenses.index');
            Route::post('/expenses', [Operator\ExpenseController::class, 'store'])->name('expenses.store');
            Route::delete('/expenses/{expense}', [Operator\ExpenseController::class, 'destroy'])->name('expenses.destroy');
        });
        Route::middleware('permission:settlements.manage')->group(function () {
            Route::get('/driver-payouts', [Operator\DriverPayoutController::class, 'index'])->name('payouts.index');
            Route::get('/driver-payouts/{driver}', [Operator\DriverPayoutController::class, 'show'])->name('payouts.show');
            Route::post('/driver-payouts/{driver}', [Operator\DriverPayoutController::class, 'store'])->name('payouts.store');
            Route::post('/driver-payouts/{driver}/cash', [Operator\DriverPayoutController::class, 'deposit'])->name('payouts.cash');
            Route::get('/owner-payouts', [Operator\OwnerPayoutController::class, 'index'])->name('owner-payouts.index');
            Route::get('/owner-payouts/{vehicle}', [Operator\OwnerPayoutController::class, 'show'])->name('owner-payouts.show');
            Route::post('/owner-payouts/{vehicle}', [Operator\OwnerPayoutController::class, 'store'])->name('owner-payouts.store');
        });
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/reports', [Operator\ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [Operator\ReportController::class, 'export'])->name('reports.export');
        });

        // Documents (permission checked per owner type in controller)
        Route::get('/fleet-documents/{document}', [Operator\FleetRecordController::class, 'downloadDocument'])->name('fleet-documents.show');
        Route::delete('/fleet-documents/{document}', [Operator\FleetRecordController::class, 'destroyDocument'])->name('fleet-documents.destroy');
    });
});

// ---------- Driver PWA ----------
Route::get('/driver/manifest.webmanifest', [Driver\PwaController::class, 'manifest'])->name('driver.manifest');
Route::get('/driver/sw.js', [Driver\PwaController::class, 'serviceWorker'])->name('driver.sw');
Route::get('/driver/offline', [Driver\PwaController::class, 'offline'])->name('driver.offline');
Route::prefix('driver')->name('driver.')->middleware(['auth', 'type:driver', 'tenant', 'tenant.active', 'subscription'])->group(function () {
    Route::get('/check', [Driver\InspectionController::class, 'create'])->name('check');
    Route::post('/check', [Driver\InspectionController::class, 'store'])->middleware('throttle:driver-check')->name('check.store');
    Route::post('/day/{row}', [Driver\DayLogController::class, 'store'])->whereNumber('row')->middleware('throttle:driver-check')->name('day.store');
});
Route::prefix('driver')->name('driver.')->middleware(['auth', 'type:driver', 'tenant', 'tenant.active', 'subscription'])->controller(Driver\AppController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/history', 'history')->name('history');
    Route::get('/earnings', 'earnings')->name('earnings');
    Route::get('/profile', 'profile')->name('profile');
    Route::get('/poll', 'poll')->middleware('throttle:driver-poll')->name('poll');
    Route::post('/availability', 'availability')->name('availability');
    Route::post('/push-token', 'pushToken')->name('push-token');
    Route::get('/trips/{trip}', 'show')->name('trips.show');
    Route::post('/trips/{trip}/start', 'start')->middleware('throttle:otp-verify')->name('trips.start');
    Route::post('/trips/{trip}/complete', 'complete')->name('trips.complete');
    Route::post('/trips/{trip}/collect', 'collect')->name('trips.collect');
    Route::post('/trips/{trip}/collect/undo', 'undoCollect')->name('trips.collect.undo');
    Route::post('/trips/{trip}/location', 'location')->middleware('throttle:driver-location')->name('trips.location');
});

// ---------- Customer account ----------
Route::prefix('account')->name('account.')->middleware(['auth', 'type:customer'])->group(function () {
    Route::get('/', Customer\DashboardController::class)->name('dashboard');
    Route::put('/profile', [Customer\DashboardController::class, 'updateProfile'])->name('profile.update');
});
