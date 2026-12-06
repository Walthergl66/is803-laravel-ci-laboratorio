<?php
namespace App\Listeners;
use App\Events\ReservaRegistrada;
use Illuminate\Support\Facades\Log;
final class ConfirmarReservaSimulada
{
    public function handle(ReservaRegistrada $evento): void
    {
        Log::info('confirmacion_simulada', ['reserva_id' => $evento->reservaId, 'fecha' => $evento->fecha, 'correlation_id' => $evento->correlationId]);
    }
}
