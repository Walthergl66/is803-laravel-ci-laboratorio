<?php
namespace App\Http\Controllers;
use App\Events\ReservaRegistrada;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
final class ReservaController extends Controller
{
    public function crear(Request $request)
    {
        $validacion = Validator::make($request->all(), [
            'cliente' => ['required','string','max:120'],
            'fecha_reserva' => ['required','date'],
            'comensales' => ['required','integer','min:1','max:20'],
        ]);
        if ($validacion->fails()) return response()->json(['mensaje'=>'Datos inválidos','errores'=>$validacion->errors()], 422);
        $correlationId = (string) Str::uuid();
        $datos = $validacion->validated();
        $reserva = DB::transaction(fn () => Reserva::create($datos + ['correlation_id' => $correlationId]));
        event(new ReservaRegistrada($reserva->id, $reserva->created_at->toISOString(), $correlationId));
        return response()->json(['reserva_id'=>$reserva->id, 'cliente'=>$reserva->cliente, 'fecha_reserva'=>$reserva->fecha_reserva, 'comensales'=>$reserva->comensales, 'fecha_evento'=>$reserva->created_at->toISOString(), 'correlation_id'=>$correlationId], 201)->header('X-Correlation-ID', $correlationId);
    }
}
