<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/items');

Route::get('/items', [ItemController::class, 'index'])->name('items.index');

Route::middleware('auth')->group(function () {
    Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::patch('/items/{item}', [ItemController::class, 'update']);
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    Route::post('/items/{item}/claims', [ClaimController::class, 'store'])->name('claims.store');
    Route::patch('/claims/{claim}/status', [ClaimController::class, 'updateStatus'])->name('claims.update-status');

    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();
        $myItems = $user->items()->with('category')->latest()->limit(10)->get();
        $myClaims = $user->claims()->with('item')->latest()->limit(10)->get();
        $incomingClaims = Claim::query()
            ->whereHas('item', fn ($query) => $query->where('user_id', $user->id))
            ->with(['item', 'claimant'])
            ->latest()
            ->limit(10)
            ->get();
        $myItemsCount = $user->items()->count();
        $myClaimsCount = $user->claims()->count();
        $incomingClaimsCount = Claim::query()
            ->whereHas('item', fn ($query) => $query->where('user_id', $user->id))
            ->count();

        return view('dashboard', compact(
            'myItems',
            'myClaims',
            'incomingClaims',
            'myItemsCount',
            'myClaimsCount',
            'incomingClaimsCount',
        ));
    })->middleware('verified')->name('dashboard');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('can:admin')
        ->group(function (): void {
            Route::get('/', [AdminController::class, 'index'])->name('dashboard');
            Route::patch('/items/{item}/status', [AdminController::class, 'updateItemStatus'])->name('items.update-status');
            Route::delete('/items/{item}', [AdminController::class, 'destroyItem'])->name('items.destroy');
            Route::patch('/claims/{claim}/status', [AdminController::class, 'updateClaimStatus'])->name('claims.update-status');
        });
});

Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
