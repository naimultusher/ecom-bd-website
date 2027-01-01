<?php

use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Dynamic SEO Sitemap & robots.txt
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);

// Admin Invoice & Thermal Label Prints (authenticated web session)
Route::middleware('auth')->prefix('admin/invoices')->name('admin.invoices.')->group(function () {
    Route::get('/{order}/print', [InvoiceController::class, 'print'])->name('print');
    Route::get('/{order}/a4', [InvoiceController::class, 'a4'])->name('a4');
    Route::get('/{order}/thermal', [InvoiceController::class, 'thermal'])->name('thermal');
    Route::get('/bulk-labels', [InvoiceController::class, 'bulkLabels'])->name('bulk-labels');
});
