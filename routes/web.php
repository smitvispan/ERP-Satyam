<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FoundryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MachiningController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionPlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QualityController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReturnEntryController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TeamController;
use App\Models\User;
use App\Notifications\LeaveStatusNotification;
use App\Services\AuditLogger;
use App\Services\DispatchStock;
use App\Services\PlantScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

config(['app.timezone' => 'Asia/Kolkata']);
date_default_timezone_set('Asia/Kolkata');
Route::get('/access', fn () => redirect('/'));
Route::post('/access', function (Request $r) {
    $data = $r->validate(['email' => 'required|email', 'password' => 'required|string|min:10']);
    $key = 'access:'.hash('sha256', strtolower(trim($data['email'])));
    if (RateLimiter::tooManyAttempts($key, 8)) {
        return back()->withErrors('Too many attempts. Please try again in a few minutes.');
    }
    $setup = ! User::exists();
    if ($setup) {
        $r->validate(['name' => 'required|string|max:80']);
        DB::transaction(function () use ($data, $r) {
            abort_if(User::exists(), 409);
            DB::table('users')->insert([...$data, 'name' => $r->name, 'password' => Hash::make($data['password']), 'role' => 'Admin']);
        });
    }
    if (! Auth::attempt($data + ['is_active' => true])) {
        RateLimiter::hit($key, 300);
        AuditLogger::log('Authentication', null, 'LoginFailed');

        return back()->withErrors('Check email and password.');
    }
    RateLimiter::clear($key);
    $r->session()->regenerate();
    $r->user()->forceFill(['last_login_at' => now(), 'last_login_ip' => $r->ip()])->save();
    AuditLogger::log('Authentication', $r->user()->id, 'Login');

    return redirect('/')->with('ok', ($setup ? 'Welcome, ' : 'Welcome back, ').$r->user()->name.'!');
})->middleware('throttle:6,1');
Route::middleware('auth')->group(function () {
    Route::get('/workspace/lookup', [RegisterController::class, 'lookup'])->middleware('throttle:90,1')->name('workspace.lookup');
    Route::get('/profile', function (Request $request) {
        $u = $request->user();
        $menu = ['Overview', ...array_filter(array_keys(config('registers')), fn (string $name): bool => $u->permits($name))];
        if ($u->permits('Team')) {
            $menu[] = 'Team';
        }

        return view('plant', ['u' => $u, 'menu' => $menu, 'area' => 'Profile', 'mode' => 'profile', 'record' => null]);
    })->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:8,1,profile')->name('profile.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::post('/exit', function (Request $r) {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/')->with('status', 'You have signed out successfully.');
    });
    Route::post('/entry', [RegisterController::class, 'save']);
    Route::match(['put', 'delete'], '/entry/{id}', [RegisterController::class, 'save'])->whereNumber('id');
    Route::get('/entry/{id}/pdf', [RegisterController::class, 'downloadRecord'])->whereNumber('id')->name('entry.pdf');
    Route::get('/export', [RegisterController::class, 'export'])->name('export');
    Route::post('/state/{id}', function (Request $r, $id) {
        $u = Auth::user();
        $e = PlantScope::entries()->whereNull('deleted_at')->find($id);
        abort_unless($e, 404);
        abort_if(DispatchStock::generated($e), 403);
        $leave = $e->area === 'Leave';
        abort_unless($leave ? ($u->id != $e->owner && $u->role === 'Admin') : $u->permits($e->area, 'close'), 403);
        $r->validate(['decision_note' => 'nullable|string|max:255', 'action' => ['required', Rule::in($leave ? ['Approved', 'Rejected'] : ['Closed'])]]);

        return DB::transaction(function () use ($e, $r, $u) {
            $e = PlantScope::entries()->whereNull('deleted_at')->lockForUpdate()->find($e->id);
            abort_unless($e && in_array($e->status, ['Open', 'Pending'], true), 409);
            $changes = ['status' => $r->action, 'updated_at' => now()];
            if (in_array($e->area, ['Leave', 'Complaints'], true)) {
                $decision = ['decision_by' => $u->name, 'decision_at' => now()->toDateTimeString(), 'decision_note' => $r->input('decision_note')];
                $changes['details'] = json_encode(array_replace(json_decode($e->details ?? '{}', true), $decision), JSON_THROW_ON_ERROR);
            }
            DB::table('entries')->where('id', $e->id)->update($changes);
            AuditLogger::log($e->area, $e->id, $r->action, ['status' => $e->status], ['status' => $r->action]);
            DB::table('history')->insert(['entry_id' => $e->id, 'user_id' => $u->id, 'action' => $r->action, 'created_at' => now()]);

            if ($e->area === 'Leave') {
                try {
                    $ownerUser = User::query()->find($e->owner);
                    if ($ownerUser) {
                        $detailsArr = json_decode($e->details ?? '{}', true) ?: [];
                        $ownerUser->notify(new LeaveStatusNotification(
                            event: strtolower($r->action),
                            ref: (string) $e->ref,
                            employeeName: (string) $ownerUser->name,
                            leaveType: (string) $e->title,
                            fromDate: (string) $e->day,
                            toDate: (string) ($e->until ?? $e->day),
                            days: (int) $e->qty,
                            status: (string) $r->action,
                            actorName: (string) $u->name,
                            handoverTo: $detailsArr['handover_to'] ?? null,
                            notes: $e->notes,
                            entryId: (int) $e->id,
                        ));
                    }
                } catch (Throwable $ex) {
                    report($ex);
                }
            }

            if ($e->area === 'Leave') {
                try {
                    $ownerUser = User::query()->find($e->owner);
                    if ($ownerUser) {
                        $detailsArr = json_decode($e->details ?? '{}', true) ?: [];
                        $ownerUser->notify(new LeaveStatusNotification(
                            event: strtolower($r->action),
                            ref: (string) $e->ref,
                            employeeName: (string) $ownerUser->name,
                            leaveType: (string) $e->title,
                            fromDate: (string) $e->day,
                            toDate: (string) ($e->until ?? $e->day),
                            days: (int) $e->qty,
                            status: (string) $r->action,
                            actorName: (string) $u->name,
                            handoverTo: $detailsArr['handover_to'] ?? null,
                            notes: $e->notes,
                            entryId: (int) $e->id,
                        ));
                    }
                } catch (Throwable $ex) {
                    report($ex);
                }
            }

            return back()->with('ok', ($e->area === 'Leave' ? 'Leave request' : 'Entry').' '.strtolower($r->action).' - '.$e->ref);
        });
    });
});
Route::middleware('auth')->group(function (): void {
    foreach (glob(__DIR__.'/modules/*.php') as $file) {
        require $file;
    }
});

Route::get('/', function (Request $r) {
    $controllers = [
        'Team' => TeamController::class,
        'Customers' => CustomerController::class,
        'Products' => ProductController::class,
        'Suppliers' => SupplierController::class,
        'Orders' => OrderController::class,
        'Production Plans' => ProductionPlanController::class,
        'Invoices' => InvoiceController::class,
        'Purchases' => PurchaseController::class,
        'Receipts' => ReceiptController::class,
        'Stock In' => StockInController::class,
        'Stock Out' => StockOutController::class,
        'Foundry' => FoundryController::class,
        'Machining' => MachiningController::class,
        'Quality' => QualityController::class,
        'Dispatch' => DispatchController::class,
        'Returns' => ReturnEntryController::class,
        'Complaints' => ComplaintController::class,
        'Maintenance' => MaintenanceController::class,
        'Accounts' => AccountController::class,
        'Leave' => LeaveController::class,
    ];
    $controller = $controllers[$r->string('area')->toString()] ?? RegisterController::class;

    return app($controller)->screen($r);
})->name('login');

Route::controller(RecoveryController::class)->group(function () {
    Route::get('/forgot-password', 'forgot')->name('password.request');
    Route::post('/forgot-password', 'email')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', 'form')->middleware('throttle:30,1')->name('password.reset');
    Route::post('/reset-password', 'update')->middleware('throttle:8,1')->name('password.update');
    Route::post('/recovery-code', 'recover')->middleware('throttle:5,1');
    Route::post('/recovery/{member}', 'issue')->middleware(['auth', 'throttle:5,1']);
});

Route::controller(OtpController::class)->group(function () {
    Route::post('/otp/send', 'send')->middleware('throttle:6,1,otp-send');
    Route::get('/otp', 'show');
    Route::post('/otp/resend', 'send')->middleware('throttle:6,1,otp-send');
    Route::post('/otp/verify', 'verify')->middleware('throttle:10,1,otp-verify');
});

Route::get('/documents/{id}/pdf', [DocumentController::class, 'pdf'])->middleware(['auth', 'throttle:20,1'])->whereNumber('id')->name('documents.pdf');
