<?php

use Illuminate\Support\Facades\Route;
use Urgesta\Postcard\Http\PreviewController;

Route::get('postcard/preview', PreviewController::class)->name('postcard.preview');
