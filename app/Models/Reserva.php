<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class Reserva extends Model
{
    protected $table = 'reservas';
    protected $fillable = ['cliente', 'fecha_reserva', 'comensales', 'correlation_id'];
}
