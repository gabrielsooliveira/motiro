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

// Rotas de exploração e Hub de hackathons pelo participante
Route::middleware(['auth', 'participant.context'])->prefix('participant')->name('participant.hackathon.')->group(function () {
    Route::get('/hackathons/explore', [HackathonController::class, 'index'])->name('index');
    Route::get('/meus-hackathons/{id}', [HackathonController::class, 'view'])->name('view');
    Route::get('/hackathons/{id}', [HackathonController::class, 'view']);
    Route::post('/hackathons/{id}/groups/{groupId}/request-join', [HackathonController::class, 'requestJoinGroup'])->name('group.request_join');
    Route::post('/hackathons/{id}/groups/join-requests/{requestId}/accept', [HackathonController::class, 'acceptJoinRequest'])->name('group.request_accept');
    Route::post('/hackathons/{id}/groups/join-requests/{requestId}/decline', [HackathonController::class, 'declineJoinRequest'])->name('group.request_decline');
    Route::post('/hackathons/{id}/groups/create', [HackathonController::class, 'createGroup'])->name('group.create');
    Route::post('/hackathons/{id}/groups/{groupId}/toggle-recruitment', [HackathonController::class, 'toggleGroupRecruitment'])->name('group.toggle_recruitment');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/meus-hackathons/{id}', [HackathonController::class, 'view']);
});
