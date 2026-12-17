<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Front;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/
Route::get('/', [Front\HomeController::class, 'index'])->name('home');
Route::get('/shop', [Front\ShopController::class, 'index'])->name('shop');
Route::get('/category/{category:slug}', [Front\ShopController::class, 'category'])->name('category.show');
Route::get('/vendors', [Front\ShopController::class, 'vendors'])->name('vendors.index');
Route::get('/vendor/{vendor:slug}', [Front\ShopController::class, 'vendor'])->name('vendor.show');
Route::get('/product/{product:slug}', [Front\ProductController::class, 'show'])->name('product.show');
Route::post('/product/{product:slug}/enquiry', [Front\EnquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('enquiry.store');
Route::get('/about-us', [Front\PageController::class, 'about'])->name('about');
Route::get('/contact-us', [Front\PageController::class, 'contact'])->name('contact');
Route::post('/contact-us', [Front\PageController::class, 'send'])
    ->middleware('throttle:5,1')
    ->name('contact.send');

/*
|--------------------------------------------------------------------------
| Admin / Vendor panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->middleware('throttle:6,1');
    });

    Route::middleware(['auth', 'panel'])->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');

        // Admin + vendor (vendors are scoped to their own records)
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::get('enquiries/export', [Admin\EnquiryController::class, 'export'])->name('enquiries.export');
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);

        // Admin only
        Route::middleware('admin')->group(function () {
            Route::resource('categories', Admin\CategoryController::class)->except('show');
            Route::resource('vendors', Admin\VendorController::class)->except('show');
            Route::resource('messages', Admin\ContactMessageController::class)->only(['index', 'show', 'destroy']);
        });
    });
});
