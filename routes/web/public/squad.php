<?php

use App\Http\Controllers\Participant\SquadController as ParticipantSquadController;
use App\Http\Controllers\Public\SquadController;
use Illuminate\Support\Facades\Route;

Route::prefix('squads')->name('squad.')->group(function () {
    // Convites de Squad via token público
    Route::prefix('invitations')->name('invitations.')->group(function () {
        Route::get('/{token}', [ParticipantSquadController::class, 'showInvitation'])->name('show');
        Route::post('/{token}/accept', [ParticipantSquadController::class, 'acceptInvitationByToken'])->name('accept');
        Route::post('/{token}/decline', [ParticipantSquadController::class, 'declineInvitationByToken'])->name('decline');
    });

    // Perfil público do Squad (projetos e histórico de colocações)
    Route::get('/{squad}', [SquadController::class, 'show'])->where('squad', '^(?!invitations).*')->name('show');
});
