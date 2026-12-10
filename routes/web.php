<?php

use App\Http\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/en'));

Route::prefix('{locale}')
    ->where(['locale' => 'en|ro|fr|ko|de|es|it|pt-BR|tr|nb|ru|uk|hu'])
    ->group(function () {
        Route::get('/', [VaultController::class, 'index'])->name('vault.index');
        Route::get('/dossier/{novelSlug}', [VaultController::class, 'showDossier'])->name('vault.dossier');
        Route::get('/dossier/{novelSlug}/chapter/{chapterNumber}', [VaultController::class, 'readChapter'])
            ->whereNumber('chapterNumber')
            ->name('vault.chapter');
    });
