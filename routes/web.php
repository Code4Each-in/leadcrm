<?php

use App\Http\Controllers\AgencyController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadStageController;
use App\Http\Controllers\LeadStageGroupController;
use App\Http\Controllers\LeadCsvController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompaniesHouseController;
use App\Http\Controllers\LeadActivityController;
use App\Http\Controllers\LeadPricingController;
use App\Http\Controllers\LeadContractController;
use App\Http\Controllers\LeadVoiceLogController;
use App\Http\Controllers\LeadQualificationController;
use App\Http\Controllers\LenderEligibilityController;
use App\Http\Controllers\LenderController;
use App\Http\Controllers\LeadNextReviewController;
use App\Http\Controllers\LeadApplicantController;
use App\Http\Controllers\LeadPricingCsvController;
use App\Http\Controllers\LoginLogController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ChatUnreadController;
use App\Http\Controllers\KnowledgeBaseController;

/*
|--------------------------------------------------------------------------
| Public / Authentication Routes
|--------------------------------------------------------------------------
|
| These routes are accessible without authentication.
|
*/

// Home - redirect/show login page
Route::get('/', [AuthController::class, 'showLogin']);

// Login
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

// Logout
Route::get('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| OTP Authentication Routes
|--------------------------------------------------------------------------
*/

Route::get('/login/otp', [AuthController::class, 'showOtpLogin'])
    ->name('otp.login');

Route::post('/login/otp/send', [AuthController::class, 'sendOtp'])
    ->name('otp.send');

Route::get('/login/otp/verify', [AuthController::class, 'showVerifyOtp'])
    ->name('otp.verify');

Route::post('/login/otp/verify', [AuthController::class, 'verifyOtp'])
    ->name('otp.verify.submit');

Route::post('/login/otp/resend', [AuthController::class, 'resendOtp'])
    ->name('otp.resend');


/*
|--------------------------------------------------------------------------
| Forgot Password Routes
|--------------------------------------------------------------------------
*/

Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
    ->name('password.request');

Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
    ->name('password.email');

/*
|--------------------------------------------------------------------------
| Reset Password Routes
|--------------------------------------------------------------------------
*/

Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])
    ->name('password.reset');

Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->name('password.update');

/*
|--------------------------------------------------------------------------
| Session Expired
|--------------------------------------------------------------------------
|
| This page should be accessible when a user's session has expired.
|
*/

Route::get('/session-expired', function () {
    return view('auth.session-expired');
})->name('session.expired');
Route::middleware(['auth', 'active','session.timeout'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/store', [UserController::class, 'store'])->name('users.store');
    Route::post('/users/update/{id}', [UserController::class, 'update'])->name('users.update');
    Route::get('/users/delete/{id}', [UserController::class, 'destroy'])->name('users.delete');
    Route::post('/users/toggle-otp/{id}', [UserController::class, 'toggleOtp'])->name('users.toggleOtp');
    Route::post('/users/toggle-mobile/{id}', [UserController::class, 'toggleMobile'])->name('users.toggleMobile');
    Route::post('/users/toggle-tablet/{id}', [UserController::class, 'toggleTablet'])->name('users.toggleTablet');
    Route::post('users/toggle-status/{id}', [UserController::class, 'toggleStatus'])->name('users.toggleStatus');
});
Route::middleware(['auth','active', 'session.timeout'])->group(function () {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles/store', [RoleController::class, 'store'])->name('roles.store');
    Route::post('/roles/update/{id}', [RoleController::class, 'update'])->name('roles.update');
    Route::get('/roles/delete/{id}', [RoleController::class, 'destroy'])->name('roles.delete');
});
Route::middleware(['auth','active','session.timeout'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
Route::middleware(['auth','active','session.timeout'])->group(function () {
    Route::get('/agencies', [AgencyController::class, 'index'])->name('agencies.index');
    Route::post('/agencies/store', [AgencyController::class, 'store'])->name('agencies.store');
    Route::post('/agencies/update/{id}', [AgencyController::class, 'update'])->name('agencies.update');
    Route::get('/agencies/delete/{id}', [AgencyController::class, 'destroy'])->name('agencies.delete');
    Route::get('/agencies/show', [AgencyController::class, 'showAgency'])->name('agency.show');
    Route::post('/agency/detailUpdate', [AgencyController::class, 'detailUpdate'])->name('agency.detailUpdate');
    Route::get('/knowledge-base', [KnowledgeBaseController::class, 'index'])
        ->name('knowledge-base.index');
    Route::get('/knowledge-base/view/{file}', [KnowledgeBaseController::class, 'view'])
        ->name('knowledge-base.view');
    Route::get('/knowledge-base/documents/{file}', [KnowledgeBaseController::class, 'document'])
        ->name('knowledge-base.document');
});

Route::middleware(['auth', 'active', 'session.timeout'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('profile.index');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Avatar camera button - saves the photo as soon as it is picked.
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])
        ->name('profile.photo');

    /*
    |--------------------------------------------------------------------------
    | Leads
    |--------------------------------------------------------------------------
    */

    // Lead listing
    Route::get('/leads', [LeadController::class, 'index'])
        ->name('leads.index');

    // Create lead form
    Route::get('/leads/create', [LeadController::class, 'create'])
        ->name('leads.create');

    // Store new lead
    Route::post('/leads', [LeadController::class, 'store'])
        ->name('leads.store');

    /*
    |--------------------------------------------------------------------------
    | Lead CSV Import
    |--------------------------------------------------------------------------
    |
    | Registered before the "/leads/{lead}" wildcard route below (same
    | reason "/leads/create" is above it) so these static-prefixed
    | paths aren't swallowed by the Lead route-model-binding route.
    */

    // Download a blank CSV template for a product
    Route::get('/leads/csv-template/{product}', [LeadCsvController::class, 'template'])
        ->name('leads.csv.template');

    // Show the CSV upload form for a product
    Route::get('/leads/import/{product}', [LeadCsvController::class, 'showImport'])
        ->name('leads.import.show');

    // Validate + create leads from an uploaded CSV
    Route::post('/leads/import/{product}', [LeadCsvController::class, 'import'])
        ->name('leads.import.store');


    /*
    |--------------------------------------------------------------------------
    | Pricing CSV Import (AU Savers only)
    |--------------------------------------------------------------------------
    |
    | Unlike Lead import, not scoped to a single Product/Lead chosen up
    | front - each CSV row carries its own Lead ID, so one file can
    | create pricing across many different leads at once. Registered
    | here (before "/leads/{lead}") for the same reason as the Lead CSV
    | routes above - static-prefixed paths under /leads/... must come
    | before the Lead route-model-binding wildcard.
    */

    // Download a blank Pricing CSV template
    Route::get('/leads/pricing/csv-template', [LeadPricingCsvController::class, 'template'])
        ->name('leads.pricing.csv.template');

    // Show the Pricing CSV upload form
    Route::get('/leads/pricing/import', [LeadPricingCsvController::class, 'showImport'])
        ->name('leads.pricing.import.show');

    // Validate + create pricing records from an uploaded CSV
    Route::post('/leads/pricing/import', [LeadPricingCsvController::class, 'import'])
        ->name('leads.pricing.import.store');

    // Multiple Site sites CSV template (Supply Address, MPAN, MPRN,
    // SPID - one row per site), used on Add Lead / Edit. Before the
    // "/leads/{lead}" wildcard for the same reason as the CSV routes above.
    Route::get('/leads/sites-csv-template', [LeadController::class, 'sitesTemplate'])
        ->name('leads.sites.template');

    // Add Lead: which of these MPANs other leads already hold - asked
    // before saving, so a duplicate can be confirmed. Before the
    // "/leads/{lead}" wildcard for the same reason.
    Route::post('/leads/mpan-matches', [LeadController::class, 'mpanMatches'])
        ->name('leads.mpanMatches');

    // View single lead
    Route::get('/leads/{lead}', [LeadController::class, 'show'])
        ->name('leads.show');

    // Edit lead form
    Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])
        ->name('leads.edit');

    // Update lead
    Route::put('/leads/{lead}', [LeadController::class, 'update'])
        ->name('leads.update');

    // Delete lead
    Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])
        ->name('leads.destroy');

    // Update lead status
    Route::patch('/leads/{lead}/status', [LeadController::class, 'updateStatus'])
        ->name('leads.updateStatus');


    /*
    |--------------------------------------------------------------------------
    | Lead Assignment (MIS / Admin / Super Admin -> Account Manager)
    |--------------------------------------------------------------------------
    */

    Route::post('/leads/{lead}/assign', [LeadController::class, 'assign'])
        ->name('leads.assign');

    /*
    |--------------------------------------------------------------------------
    | Lead Workflow (Account Manager: Hold / Lost / Close)
    |--------------------------------------------------------------------------
    |
    | Each action is authorised by its own LeadPolicy ability - see
    | LeadWorkflowService for the state rules.
    */

    // Hold / Lost / Close - one control, chosen with `status`.
    Route::post('/leads/{lead}/account-manager-status', [LeadController::class, 'setAccountManagerStatus'])
        ->name('leads.accountManagerStatus');

    // Contract documents (AU Savers, under Pricing): Admin / Super
    // Admin / MIS / the lead's Account Manager upload one or more.
    Route::post('/leads/{lead}/contracts', [LeadContractController::class, 'store'])
        ->name('leads.contracts.store');

    // View a contract document (inline only - no download).
    Route::get('/lead-contracts/{document}', [LeadContractController::class, 'show'])
        ->name('lead-contracts.show');

    // NFS qualification: MIS sends a lead that doesn't qualify back to
    // its Funding Specialist, who resubmits it once reworked.
    Route::post('/leads/{lead}/not-qualified', [LeadQualificationController::class, 'notQualified'])
        ->name('leads.notQualified');

    Route::post('/leads/{lead}/resubmit', [LeadQualificationController::class, 'resubmit'])
        ->name('leads.resubmit');

    // Applicant & Address Details (NFS): the Funding Manager (or Admin /
    // Super Admin) saves the applicant, other owners / directors and
    // their 3-year address history.
    Route::put('/leads/{lead}/applicants', [LeadApplicantController::class, 'update'])
        ->name('leads.applicants.update');

    // Voice Log (NFS): call recordings - Admin / Super Admin / MIS /
    // Account Manager upload and play them.
    Route::post('/leads/{lead}/voice-logs', [LeadVoiceLogController::class, 'store'])
        ->name('leads.voice-logs.store');

    // Stream a recording for the in-page player.
    Route::get('/lead-voice-logs/{voiceLog}', [LeadVoiceLogController::class, 'show'])
        ->name('lead-voice-logs.show');

    // Next Review Period (NFS): the date to look at the lead again - the
    // user who set it is reminded on that date (NextReviewReminderService).
    Route::post('/leads/{lead}/next-reviews', [LeadNextReviewController::class, 'store'])
        ->name('leads.next-reviews.store');

    // (LeadPolicy::deleteNextReview() checks the entry is the lead's.)
    Route::delete('/leads/{lead}/next-reviews/{review}', [LeadNextReviewController::class, 'destroy'])
        ->name('leads.next-reviews.destroy');

    // Lenders Qualifying Calculator (NFS): the lenders the customer
    // qualifies for, before the Funding Manager picks where to submit.
    Route::post('/leads/{lead}/eligible-lenders', [LenderEligibilityController::class, 'check'])
        ->name('leads.eligibleLenders');

    // Lead Staging (AU Savers): MIS / Admin / Super Admin / the
    // Account Manager holding the lead set the lead's stage.
    Route::post('/leads/{lead}/stage', [LeadController::class, 'setStage'])
        ->name('leads.stage');


    /*
    |--------------------------------------------------------------------------
    | Notifications (header bell + dashboard)
    |--------------------------------------------------------------------------
    */

    // Mark one notification read, then go to whatever it points at
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])
        ->name('notifications.open');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.readAll');


    /*
    |--------------------------------------------------------------------------
    | Lead Reminders
    |--------------------------------------------------------------------------
    */

    // Create reminder
    Route::post('/leads/{lead}/reminders', [LeadController::class, 'storeReminder'])
        ->name('leads.reminders.store');

    // Get reminders for a lead
    Route::get('/leads/{lead}/reminders', [LeadController::class, 'reminders'])
        ->name('leads.reminders');

    // Delete reminder
    Route::delete('/lead-reminders/{reminder}', [LeadController::class, 'destroyReminder'])
        ->name('leads.reminders.destroy');

    // Update reminder
    Route::put('/lead-reminders/{reminder}', [LeadController::class, 'updateReminder'])
        ->name('leads.reminders.update');


    /*
    |--------------------------------------------------------------------------
    | Lead Logs
    |--------------------------------------------------------------------------
    */

    Route::get('/leads/{lead}/logs', [LeadController::class, 'logs'])
        ->name('leads.logs');


    /*
    |--------------------------------------------------------------------------
    | Lead Activities
    |--------------------------------------------------------------------------
    */

    // List activities for a lead
    Route::get('/leads/{lead}/activities', [LeadActivityController::class, 'index'])
        ->name('leads.activities');

    // Create activity
    Route::post('/leads/{lead}/activities', [LeadActivityController::class, 'store'])
        ->name('leads.activities.store');

    // Update activity
    Route::put('/lead-activities/{activity}', [LeadActivityController::class, 'update'])
        ->name('lead-activities.update');

    // Delete activity
    Route::delete('/lead-activities/{activity}', [LeadActivityController::class, 'destroy'])
        ->name('lead-activities.destroy');


    /*
    |--------------------------------------------------------------------------
    | Lead Pricing (AU Savers only)
    |--------------------------------------------------------------------------
    */

    // List pricing history for a lead
    Route::get('/leads/{lead}/pricing', [LeadPricingController::class, 'index'])
        ->name('leads.pricing');

    // Create a new pricing record
    Route::post('/leads/{lead}/pricing', [LeadPricingController::class, 'store'])
        ->name('leads.pricing.store');

    // Update a draft pricing record
    Route::put('/lead-pricing/{pricing}', [LeadPricingController::class, 'update'])
        ->name('lead-pricing.update');

    // Delete a pricing record
    Route::delete('/lead-pricing/{pricing}', [LeadPricingController::class, 'destroy'])
        ->name('lead-pricing.destroy');


    /*
    |--------------------------------------------------------------------------
    | Companies House
    |--------------------------------------------------------------------------
    */

    // Search companies
    Route::get('/companies-house/search', [CompaniesHouseController::class, 'search'])
        ->name('companies.house.search');

    // Show company details
    Route::get('/companies-house/{companyNumber}', [CompaniesHouseController::class, 'show']);


    /*
    |--------------------------------------------------------------------------
    | Attendance
    |--------------------------------------------------------------------------
    |
    | Every user's attendance is recorded: Time In / Time Out follow login
    | and logout, and anyone can start / end a break from the header
    | widget (status + punch). The Attendance section itself - reports,
    | personal or all employees - is Admin / Super Admin only.
    |
    */

    // Current attendance status (header widget)
    Route::get('/attendance/status', [AttendanceController::class, 'status'])
        ->name('attendance.status');

    // Start / end a break
    Route::post('/attendance/punch', [AttendanceController::class, 'punch'])
        ->name('attendance.punch');

    // Activity ping from the layout while the user is working on a page
    // without navigating - the session.timeout middleware does the work.
    Route::get('/session/heartbeat', fn () => response()->noContent())
        ->name('session.heartbeat');

    Route::middleware('admin')->group(function () {

        // Attendance dashboard
        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->name('attendance.index');

        // Attendance report
        Route::get('/attendance/report', [AttendanceController::class, 'report'])
            ->name('attendance.report');

        // Admin attendance dashboard
        Route::get('/attendance/admin', [AttendanceController::class, 'adminIndex'])
            ->name('attendance.admin');

        // Admin attendance report
        Route::get('/attendance/admin/report', [AttendanceController::class, 'adminReport'])
            ->name('attendance.admin.report');
    });

});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| These routes require:
| - User to be authenticated
| - User account to be active
| - Session to be valid
| - User to have admin access
|
*/
// Leave a proxy login and return to the admin's own account. Only
// 'auth' - while proxying, the signed-in user is the (non-admin) target.
Route::middleware('auth')->post('/proxy-login/leave', [UserController::class, 'proxyLeave'])
    ->name('users.proxyLeave');

Route::get('/chat/unread-count', [ChatUnreadController::class, 'count'])->name('chat.unread.count');

Route::middleware(['auth', 'active', 'session.timeout', 'admin'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Stage Management (Lead Staging stages)
    |--------------------------------------------------------------------------
    */
    Route::get('/lead-stages', [LeadStageController::class, 'index'])
        ->name('lead-stages.index');

    Route::post('/lead-stages', [LeadStageController::class, 'store'])
        ->name('lead-stages.store');

    Route::put('/lead-stages/{leadStage}', [LeadStageController::class, 'update'])
        ->name('lead-stages.update');

    Route::delete('/lead-stages/{leadStage}', [LeadStageController::class, 'destroy'])
        ->name('lead-stages.destroy');

    Route::post('/lead-stage-groups', [LeadStageGroupController::class, 'store'])
        ->name('lead-stage-groups.store');

    Route::put('/lead-stage-groups/{leadStageGroup}', [LeadStageGroupController::class, 'update'])
        ->name('lead-stage-groups.update');

    Route::delete('/lead-stage-groups/{leadStageGroup}', [LeadStageGroupController::class, 'destroy'])
        ->name('lead-stage-groups.destroy');

    /*
    |--------------------------------------------------------------------------
    | Lender Management (NFS lenders + Lenders Qualifying Calculator criteria)
    |--------------------------------------------------------------------------
    */
    Route::get('/lenders', [LenderController::class, 'index'])
        ->name('lenders.index');

    Route::post('/lenders', [LenderController::class, 'store'])
        ->name('lenders.store');

    Route::put('/lenders/{lender}', [LenderController::class, 'update'])
        ->name('lenders.update');

    Route::delete('/lenders/{lender}', [LenderController::class, 'destroy'])
        ->name('lenders.destroy');

    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */

    // List users
    Route::get('/users', [UserController::class, 'index'])
        ->name('users.index');

    // Create user
    Route::post('/users/store', [UserController::class, 'store'])
        ->name('users.store');

    // Update user
    Route::post('/users/update/{id}', [UserController::class, 'update'])
        ->name('users.update');

    // Delete user
    Route::get('/users/delete/{id}', [UserController::class, 'destroy'])
        ->name('users.delete');

    // Enable / disable OTP
    Route::post('/users/toggle-otp/{id}', [UserController::class, 'toggleOtp'])
        ->name('users.toggleOtp');

    // Enable / disable mobile access
    Route::post('/users/toggle-mobile/{id}', [UserController::class, 'toggleMobile'])
        ->name('users.toggleMobile');

    // Enable / disable tablet access
    Route::post('/users/toggle-tablet/{id}', [UserController::class, 'toggleTablet'])
        ->name('users.toggleTablet');

    // Enable / disable user
    Route::post('/users/toggle-status/{id}', [UserController::class, 'toggleStatus'])
        ->name('users.toggleStatus');

    // Proxy login - sign in as another user (Admin / Super Admin only)
    Route::post('/users/proxy-login/{id}', [UserController::class, 'proxyLogin'])
        ->name('users.proxyLogin');


    /*
    |--------------------------------------------------------------------------
    | Role Management
    |--------------------------------------------------------------------------
    */

    // Attendance routes live in the authenticated group above (status /
    // punch: every role; the Attendance section: Admin/Super Admin).
    // Don't re-register them here - a duplicate in this admin-only
    // group silently overrides those and locks every non-admin out of
    // their own punch in/out and report.
    Route::middleware(['auth', 'chat.access'])->group(function () {

        Route::get('/chat', function () {
            return redirect('/chatify');
        })->name('chat.index');

    });

    // List roles
    // Route::get('/roles', [RoleController::class, 'index'])
    //     ->name('roles.index');

    // // Create role
    // Route::post('/roles/store', [RoleController::class, 'store'])
    //     ->name('roles.store');

    // // Update role
    // Route::post('/roles/update/{id}', [RoleController::class, 'update'])
    //     ->name('roles.update');

    // // Delete role
    // Route::get('/roles/delete/{id}', [RoleController::class, 'destroy'])
        // ->name('roles.delete');


    /*
    |--------------------------------------------------------------------------
    | Login Logs
    |--------------------------------------------------------------------------
    */

    Route::get('/login-logs', [LoginLogController::class, 'index'])
        ->name('login-logs.index');

});
