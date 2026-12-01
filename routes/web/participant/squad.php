<?php

use App\Http\Controllers\Participant\SquadController;
use Illuminate\Support\Facades\Route;

// Rotas do participante para gerenciamento de seus Squads (Equipes/Grupos)
Route::middleware(['auth', 'participant.context'])->prefix('participant/squads')->name('participant.squads.')->group(function () {
    Route::get('/', [SquadController::class, 'index'])->name('index');
    Route::post('/', [SquadController::class, 'store'])->name('store');
    Route::get('/{id}', [SquadController::class, 'show'])->name('show');
    Route::put('/{id}', [SquadController::class, 'update'])->name('update');
    Route::post('/{id}/update', [SquadController::class, 'update'])->name('update.post');
    Route::delete('/{id}', [SquadController::class, 'destroy'])->name('destroy');
    Route::delete('/{id}/leave', [SquadController::class, 'leave'])->name('leave');

    // Membros e substituição de liderança (exclusivo do líder)
    Route::delete('/{id}/members/{userId}', [SquadController::class, 'removeMember'])->name('members.remove');
    Route::post('/{id}/transfer-leadership', [SquadController::class, 'transferLeadership'])->name('transferLeadership');

    // Convites de Squad (envio exclusivo do líder)
    Route::post('/{id}/invite', [SquadController::class, 'invite'])->name('invite');
    Route::post('/invitations/{id}/resend', [SquadController::class, 'resendInvite'])->name('invite.resend');
    Route::delete('/invitations/{id}/cancel', [SquadController::class, 'cancelInvite'])->name('invite.cancel');
    Route::post('/invitations/{id}/accept', [SquadController::class, 'acceptInvite'])->name('invite.accept');
    Route::post('/invitations/{id}/decline', [SquadController::class, 'declineInvite'])->name('invite.decline');
});
