<?php
namespace App\Listeners;
use App\Events\ReservaRegistrada;
use Illuminate\Support\Facades\Log;
final class RegistrarAuditoriaReserva
{
    public function handle(ReservaRegistrada $evento): void
    {
        Log::info('auditoria_reserva', ['reserva_id' => $evento->reservaId, 'fecha' => $evento->fecha, 'correlation_id' => $evento->correlationId]);
    }
}
