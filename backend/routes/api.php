<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\DeliveryZoneController;
use App\Http\Controllers\Api\EmiController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\IncompleteOrderController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\OrderTrackingController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SitemapController;
use App\Http\Controllers\Api\StoreConfigController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

// Public Cached Store Config (no credentials ever exposed)
Route::get('/store-config', StoreConfigController::class);

// SEO Sitemap & Robots.txt
Route::get('/seo/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/seo/robots.txt', [SitemapController::class, 'robots']);

// Homepage & Catalog
Route::get('/home', HomeController::class);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/emi-banks', [EmiController::class, 'index']);
Route::post('/products/{slug}/questions', [ProductController::class, 'storeQuestion'])->middleware('throttle:15,1');
Route::post('/products/{slug}/reviews', [ProductController::class, 'storeReview'])->middleware('throttle:10,1');
Route::get('/search/suggest', [SearchController::class, 'suggest']);

// Delivery Zones & Coupons
Route::get('/districts', [DeliveryZoneController::class, 'districts']);
Route::get('/districts/{districtId}/thanas', [DeliveryZoneController::class, 'thanas']);
Route::post('/delivery-charge', [DeliveryZoneController::class, 'calculate']);
Route::post('/coupons/validate', [CouponController::class, 'validateCoupon'])->middleware('throttle:30,1');

// 4-Digit Phone OTP Verification (via active BD SMS gateway)
Route::prefix('otp')->group(function () {
    Route::post('/send', [OtpController::class, 'send'])->middleware('throttle:6,1');
    Route::post('/verify', [OtpController::class, 'verify'])->middleware('throttle:15,1');
});

// Checkout, Incomplete Orders & Phone-Only Tracking (rate-limited)
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:15,1');
Route::post('/incomplete-orders', [IncompleteOrderController::class, 'store'])->middleware('throttle:40,1');
Route::post('/orders/track', [OrderTrackingController::class, 'track'])->middleware('throttle:20,1');

// Blog & Dynamic CMS Pages
Route::get('/blog', [BlogController::class, 'index']);
Route::get('/blog/{slug}', [BlogController::class, 'show']);
Route::get('/pages/{slug}', [PageController::class, 'show']);

// Wishlist Lead Tracking (syncs logged-in & guest wishlist items to Admin)
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->middleware('throttle:60,1');
Route::post('/wishlist/contact', [WishlistController::class, 'updateContact'])->middleware('throttle:20,1');

// Customer Inquiries (Contact Us / Complaint / Corporate)
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:10,1');

// AI Shopping Assistant Chatbot
Route::post('/chatbot', [ChatbotController::class, 'message'])->middleware('throttle:20,1');

// Payment Gateway Callbacks (SSLCommerz)
Route::prefix('payments/sslcommerz')->group(function () {
    Route::post('/success', [PaymentController::class, 'sslSuccess']);
    Route::post('/fail', [PaymentController::class, 'sslFail']);
    Route::post('/cancel', [PaymentController::class, 'sslCancel']);
    Route::post('/ipn', [PaymentController::class, 'sslIpn']);
});

// Webhooks (Couriers & AI Voice Call)
Route::post('/webhooks/courier/{provider}', [WebhookController::class, 'courier']);
Route::post('/webhooks/voice-call', [WebhookController::class, 'voiceCall']);

// Optional Customer Auth (Sanctum)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/password', [AuthController::class, 'updatePassword']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
