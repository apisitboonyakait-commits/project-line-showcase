<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BookingChargeController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BookingPaymentController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\LineBankAccountController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomUnitController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Liff\LiffBookingController;
use App\Http\Controllers\Line\WebhookController;
use App\Http\Controllers\SeoClickController;
use Illuminate\Support\Facades\Route;

// Language Switcher (TH / EN)
Route::get('/lang/{locale}', [LandingController::class, 'switchLocale'])->name('lang.switch');

// Public Landing & Sub-pages (SEO)
Route::controller(LandingController::class)->group(function () {
    Route::get('/', 'home')->name('landing.home');
    Route::get('/rooms', 'rooms')->name('landing.rooms');
    Route::get('/rooms/{slug}', 'roomShow')->name('landing.rooms.show');
    Route::get('/articles', 'articles')->name('landing.articles');
    Route::get('/articles/{slug}', 'articleShow')->name('landing.articles.show');
    Route::get('/gallery', 'gallery')->name('landing.gallery');
    Route::get('/contact', 'contact')->name('landing.contact');
    Route::get('/sitemap.xml', 'sitemap')->name('landing.sitemap');
});

Route::post('/track/line-click', [SeoClickController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('track.line-click');

// LINE Messaging API Webhook (ตรวจ X-Line-Signature ด้วย VerifyLineSignature)
Route::post('/webhook/line', [WebhookController::class, 'handle'])
    ->middleware('line.signature')
    ->name('line.webhook');

// LINE LIFF — จองห้องพัก & เช็กสถานะ / แนบสลิป (2 แท็บ)
Route::prefix('liff')->name('liff.')->controller(LiffBookingController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/api/availability', 'availability')->middleware('throttle:60,1')->name('api.availability');
    Route::post('/api/session', 'session')->middleware('throttle:30,1')->name('api.session');
    Route::post('/api/bookings', 'store')->middleware('throttle:15,1')->name('api.bookings.store');
    Route::post('/api/bookings/{booking}/slip', 'submitSlip')->middleware('throttle:15,1')->name('api.bookings.slip');
    Route::post('/api/bookings/{booking}/cancel', 'cancel')->middleware('throttle:15,1')->name('api.bookings.cancel');
    Route::post('/api/charges/{bookingCharge}/evidence', 'chargeEvidence')->middleware('throttle:30,1')->name('api.charges.evidence');
});

// Backoffice Dashboard & Modules (Admin)
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('admin/seo')->name('admin.seo.')->controller(SeoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/export', 'export')->name('export');
    });

    // ตั้งค่าหน้าบ้าน (Visual Editor & General SEO/Contact)
    Route::prefix('admin/settings')->name('admin.settings.')->controller(SettingController::class)->group(function () {
        Route::get('/visual', 'visual')->name('visual');
        Route::post('/visual', 'updateVisual')->name('visual.update');
        Route::get('/general', 'general')->name('general');
        Route::put('/general', 'updateGeneral')->name('general.update');
    });

    // จัดการเนื้อหา (DataTable สลับแท็บ: ห้องพัก | บทความ | แกลเลอรี)
    Route::get('/admin/content', [ContentController::class, 'index'])->name('admin.content.index');

    Route::prefix('admin/rooms')->name('admin.rooms.')->controller(RoomController::class)->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{room}/edit', 'edit')->name('edit');
        Route::put('/{room}', 'update')->name('update');
        Route::delete('/{room}', 'destroy')->name('destroy');
    });

    Route::prefix('admin/articles')->name('admin.articles.')->controller(ArticleController::class)->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{article}/edit', 'edit')->name('edit');
        Route::put('/{article}', 'update')->name('update');
        Route::delete('/{article}', 'destroy')->name('destroy');
    });

    Route::prefix('admin/gallery')->name('admin.gallery.')->controller(GalleryController::class)->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{galleryCategory}/edit', 'edit')->name('edit');
        Route::put('/{galleryCategory}', 'update')->name('update');
        Route::delete('/{galleryCategory}', 'destroy')->name('destroy');
        Route::delete('/images/{galleryImage}', 'destroyImage')->name('images.destroy');
    });

    // จัดการเลขห้องจริง (001, 002...)
    Route::prefix('admin/room-units')->name('admin.room-units.')->controller(RoomUnitController::class)->group(function () {
        Route::get('/{roomUnit}/calendar', 'calendar')->name('calendar');
        Route::post('/', 'store')->name('store');
        Route::patch('/{roomUnit}/toggle', 'toggleStatus')->name('toggle');
        Route::delete('/{roomUnit}', 'destroy')->name('destroy');
    });

    // ระบบการจองห้องพัก (Table / Calendar รายเลขห้อง + Transaction + ปิดซ่อม)
    Route::prefix('admin/bookings')->name('admin.bookings.')->controller(BookingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{booking}', 'show')->name('show');
        Route::patch('/{booking}/status', 'updateStatus')->name('status');
        Route::patch('/{booking}/move-unit', 'moveUnit')->name('move');
        Route::post('/blocks', 'storeBlock')->name('blocks.store');
        Route::delete('/blocks/{roomBlock}', 'destroyBlock')->name('blocks.destroy');
    });

    // ระบบชำระเงิน & สลิป (Private Storage + Python Pre-check + Admin Approve/Reject)
    Route::post('/admin/bookings/{booking}/payments/slip', [BookingPaymentController::class, 'storeSlip'])
        ->name('admin.bookings.payments.slip');
    Route::post('/admin/bookings/{booking}/payments/manual', [BookingPaymentController::class, 'storeManual'])
        ->name('admin.bookings.payments.manual');
    Route::prefix('admin/booking-payments')->name('admin.booking-payments.')->controller(BookingPaymentController::class)->group(function () {
        Route::post('/{bookingPayment}/approve', 'approve')->name('approve');
        Route::post('/{bookingPayment}/reject', 'reject')->name('reject');
        Route::get('/{bookingPayment}/slip', 'slipPreview')->name('slip');
    });

    // จัดการแค็ตตาล็อกบริการเสริม (Add-ons) และรายการค่าใช้จ่าย / ค่าเสียหาย (Damage) ของใบจอง
    Route::prefix('admin/addons')->name('admin.addons.')->controller(AddonController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{addon}', 'update')->name('update');
        Route::patch('/{addon}/toggle', 'toggle')->name('toggle');
        Route::patch('/{addon}/toggle-liff', 'toggleLiff')->name('toggle-liff');
        Route::delete('/{addon}', 'destroy')->name('destroy');
    });

    Route::post('/admin/bookings/{booking}/charges', [BookingChargeController::class, 'store'])
        ->name('admin.bookings.charges.store');
    Route::delete('/admin/bookings/{booking}/charges/{bookingCharge}', [BookingChargeController::class, 'destroy'])
        ->name('admin.bookings.charges.destroy');
    Route::get('/admin/booking-charges/{bookingCharge}/evidence', [BookingChargeController::class, 'evidencePreview'])
        ->name('admin.booking-charges.evidence');

    // แจ้งเตือนแอดมิน (Sidebar + Header กระดิ่ง + Auto-poll)
    Route::prefix('admin/notifications')->name('admin.notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/poll', 'poll')->name('poll');
        Route::get('/{notification}/open', 'open')->name('open');
        Route::post('/read-all', 'markAllRead')->name('read-all');
    });

    // จัดการบัญชีรับโอนสำหรับ LINE LIFF และตรวจปลายทางสลิป (สูงสุด 2 บัญชี)
    Route::prefix('admin/line')->name('admin.line.')->controller(LineBankAccountController::class)->group(function () {
        Route::get('/accounts', 'index')->name('accounts.index');
        Route::post('/accounts', 'store')->name('accounts.store');
        Route::put('/accounts/{bankAccount}', 'update')
            ->middleware('throttle:10,1')
            ->name('accounts.update');
        Route::patch('/accounts/{bankAccount}/toggle', 'toggle')
            ->middleware('throttle:10,1')
            ->name('accounts.toggle');
        Route::delete('/accounts/{bankAccount}', 'destroy')
            ->middleware('throttle:10,1')
            ->name('accounts.destroy');
    });
});

Route::redirect('/admin', '/dashboard');

require __DIR__.'/auth.php';
