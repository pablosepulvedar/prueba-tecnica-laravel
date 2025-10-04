<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Validator;
use App\Models\Transaccion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;

/**
 * @group Gestión de Transacciones
 *
 * APIs para gestión de transferencias entre usuarios.
 */
class TransaccionController extends Controller
{
    /**
     * Listar transacciones
     *
     * Devuelve todas las transacciones registradas.
     *
     * @response 200 [
     *   {
     *     "id": 1,
     *     "usuario_emisor_id": 1,
     *     "usuario_receptor_id": 2,
     *     "monto": 150.00,
     *     "created_at": "2025-10-03T00:00:00"
     *   }
     * ]
     */
    public function index()
    {
        return response()->json(Transaccion::all(), 200);
    }

    /**
     * Mostrar transacción
     *
     * Obtiene una transacción por su ID.
     *
     * @urlParam id int required ID de la transacción. Example: 1
     *
     * @response 200 {
     *   "id": 1,
     *   "usuario_emisor_id": 1,
     *   "usuario_receptor_id": 2,
     *   "monto": 150.00,
     *   "created_at": "2025-10-03T00:00:00"
     * }
     *
     * @response 404 {
     *   "error": "Transacción con ID {id} no encontrada"
     * }
     */
    public function show($id)
    {
        $transaccion = Transaccion::find($id);
        if (!$transaccion) {
            return response()->json(['error' => "Transacción con ID {$id} no encontrada"], 404);
        }
        return response()->json($transaccion, 200);
    }

    /**
     * Crear transacción
     *
     * Registra una transferencia entre usuarios.
     *
     * @bodyParam usuario_emisor_id int required ID del usuario emisor. Example: 1
     * @bodyParam usuario_receptor_id int required ID del usuario receptor. Example: 2
     * @bodyParam monto decimal required Monto de la transferencia. Example: 150.00
     *
     * @response 201 {
     *   "id": 1,
     *   "usuario_emisor_id": 1,
     *   "usuario_receptor_id": 2,
     *   "monto": 150.00,
     *   "created_at": "2025-10-03T00:00:00"
     * }
     *
     * @response 422 {
     *   "errores": {
     *     "monto": ["El monto debe ser un valor numérico."]
     *   }
     * }
     *
     * @response 400 {
     *   "error": "Saldo insuficiente"
     * }
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'usuario_emisor_id' => 'required|exists:usuarios,id',
            'usuario_receptor_id' => 'required|exists:usuarios,id|different:usuario_emisor_id',
            'monto' => 'required|numeric|min:0.01'
        ], [
            'usuario_emisor_id.required' => 'El campo usuario_emisor_id es obligatorio.',
            'usuario_emisor_id.exists' => 'El usuario emisor con ID :input no existe.',
            'usuario_receptor_id.required' => 'El campo usuario_receptor_id es obligatorio.',
            'usuario_receptor_id.exists' => 'El usuario receptor con ID :input no existe.',
            'usuario_receptor_id.different' => 'El usuario receptor debe ser diferente al emisor.',
            'monto.required' => 'El monto es obligatorio.',
            'monto.numeric' => 'El monto debe ser un valor numérico.',
            'monto.min' => 'El monto debe ser al menos 0.01.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errores' => $validator->errors()], 422);
        }

        $emisor = Usuario::find($request->usuario_emisor_id);
        $receptor = Usuario::find($request->usuario_receptor_id);

        if ($emisor->saldo < $request->monto) {
            return response()->json(['error' => 'Saldo insuficiente'], 400);
        }

        $totalHoy = Transaccion::where('usuario_emisor_id', $emisor->id)
            ->whereDate('created_at', Carbon::today())
            ->sum('monto');

        if (($totalHoy + $request->monto) > 5000) {
            return response()->json(['error' => 'Límite diario superado'], 400);
        }

        $duplicada = Transaccion::where('usuario_emisor_id', $emisor->id)
            ->where('usuario_receptor_id', $receptor->id)
            ->where('monto', $request->monto)
            ->where('created_at', '>=', Carbon::now()->subSeconds(30))
            ->exists();

        if ($duplicada) {
            return response()->json(['error' => 'Transacción duplicada detectada'], 400);
        }

        $transaccion = Transaccion::create([
            'usuario_emisor_id' => $emisor->id,
            'usuario_receptor_id' => $receptor->id,
            'monto' => $request->monto
        ]);

        $emisor->saldo -= $request->monto;
        $receptor->saldo += $request->monto;
        $emisor->save();
        $receptor->save();

        return response()->json($transaccion, 201);
    }

    /**
     * Actualizar transacción
     *
     * Modifica el monto de una transacción existente.
     *
     * @urlParam id int required ID de la transacción. Example: 1
     * @bodyParam monto decimal required Nuevo monto de la transacción. Example: 200.00
     *
     * @response 200 {
     *   "id": 1,
     *   "usuario_emisor_id": 1,
     *   "usuario_receptor_id": 2,
     *   "monto": 200.00,
     *   "created_at": "2025-10-03T00:00:00"
     * }
     *
     * @response 422 {
     *   "errores": {
     *     "monto": ["El monto debe ser un valor numérico."]
     *   }
     * }
     *
     * @response 404 {
     *   "error": "Transacción con ID {id} no encontrada"
     * }
     */
    public function update(Request $request, $id)
    {
        $transaccion = Transaccion::find($id);
        if (!$transaccion) {
            return response()->json(['error' => "Transacción con ID {$id} no encontrada"], 404);
        }

        $validator = Validator::make($request->all(), [
            'monto' => 'required|numeric|min:0.01'
        ]);

        if ($validator->fails()) {
            return response()->json(['errores' => $validator->errors()], 422);
        }

        $transaccion->monto = $request->monto;
        $transaccion->save();

        return response()->json($transaccion, 200);
    }

    /**
     * Eliminar transacción
     *
     * Elimina una transacción por ID.
     *
     * @urlParam id int required ID de la transacción. Example: 1
     *
     * @response 200 {
     *   "mensaje": "Transacción con ID {id} eliminada"
     * }
     *
     * @response 404 {
     *   "error": "Transacción con ID {id} no encontrada"
     * }
     */
    public function destroy($id)
    {
        $transaccion = Transaccion::find($id);
        if (!$transaccion) {
            return response()->json(['error' => "Transacción con ID {$id} no encontrada"], 404);
        }

        $transaccion->delete();

        return response()->json(['mensaje' => "Transacción con ID {$id} eliminada"], 200);
    }

    /**
     * Exportar transacciones a CSV
     *
     * Genera un archivo CSV con todas las transacciones.
     *
     * @response file CSV
     */
    public function exportarCSV()
    {
        $transacciones = Transaccion::all();
        $csvContent = "id;usuario_emisor_id;usuario_receptor_id;monto;created_at\n";

        foreach ($transacciones as $t) {
            $csvContent .= "{$t->id};{$t->usuario_emisor_id};{$t->usuario_receptor_id};{$t->monto};{$t->created_at}\n";
        }

        $filename = "transacciones_" . now()->format('Ymd_His') . ".csv";
        return Response::make($csvContent, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}"
        ]);
    }

    /**
     * Resumen de transacciones
     *
     * Retorna el total transferido y el promedio por usuario emisor.
     *
     * @response 200 {
     *   "totalPorUsuario": [{"usuario_emisor_id":1,"total":1500.00}],
     *   "promedioPorUsuario": [{"usuario_emisor_id":1,"promedio":300.00}]
     * }
     */
    public function resumen()
    {
        $totalPorUsuario = Transaccion::select('usuario_emisor_id')
            ->selectRaw('SUM(monto) as total')
            ->groupBy('usuario_emisor_id')
            ->get();

        $promedioPorUsuario = Transaccion::select('usuario_emisor_id')
            ->selectRaw('AVG(monto) as promedio')
            ->groupBy('usuario_emisor_id')
            ->get();

        return response()->json([
            'totalPorUsuario' => $totalPorUsuario,
            'promedioPorUsuario' => $promedioPorUsuario
        ], 200);
    }
}
