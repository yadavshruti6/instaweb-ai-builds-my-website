<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BusinessController::class, 'index'])->name('home');

Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
Route::get('/businesses/{business}', [BusinessController::class, 'show'])->name('businesses.show');
Route::post('/businesses/{business}/generate', [BusinessController::class, 'generate'])->name('businesses.generate');

Route::get('/sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit');
Route::patch('/sites/{site}/sections/{section}', [SiteController::class, 'updateSection'])->name('sites.sections.update');
Route::post('/sites/{site}/sections/{section}/regenerate', [SiteController::class, 'regenerateSection'])->name('sites.sections.regenerate');
Route::post('/sites/{site}/publish', [SiteController::class, 'publish'])->name('sites.publish');
Route::post('/sites/{site}/unpublish', [SiteController::class, 'unpublish'])->name('sites.unpublish');

// Public published site. Must stay last so it never shadows /sites/{id}/edit.
Route::get('/sites/{slug}', [SiteController::class, 'show'])->name('sites.public');
