<?php
namespace App\Events;
final class ReservaRegistrada
{
    public function __construct(public int $reservaId, public string $fecha, public string $correlationId) {}
}
