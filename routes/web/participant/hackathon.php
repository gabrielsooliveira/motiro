<?php

use App\Http\Controllers\Participant\HackathonController;
use App\Http\Controllers\Participant\RegistrationController;
use Illuminate\Support\Facades\Route;

// Rotas de inscrição no Hackathon (individual e por equipe)
Route::middleware(['auth'])->group(function () {
    Route::post('/registration', [RegistrationController::class, 'store'])->name('registration.store');
    Route::delete('/registration/{id}', [RegistrationController::class, 'cancel'])->name('registration.cancel');
    Route::patch('/registration/{id}/status', [RegistrationController::class, 'updateStatus'])->name('registration.status.update');
    Route::get('/participant/meus-hackathons', [RegistrationController::class, 'myHackathons'])->name('participant.my_hackathons');
    Route::get('/meus-hackathons', [RegistrationController::class, 'myHackathons']);
});

// Rotas de exploração de hackathons pelo participante
Route::middleware(['auth', 'participant.context'])->prefix('participant')->name('participant.hackathon.')->group(function () {
    Route::get('/hackathons/explore', [HackathonController::class, 'index'])->name('index');
});
