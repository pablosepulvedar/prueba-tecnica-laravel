<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * @group Gestión de Usuarios
 *
 * APIs para gestión de usuarios: crear, listar, actualizar y eliminar.
 */
class UsuarioController extends Controller
{
    /**
     * Listar usuarios
     *
     * Retorna todos los usuarios registrados.
     *
     * @response 200 [
     *   {
     *      "id": 1,
     *      "nombre": "Juan Pérez",
     *      "email": "juan@example.com",
     *      "saldo": 1000.00
     *   }
     * ]
     */
    public function index()
    {
        return response()->json(Usuario::all(), 200);
    }

    /**
     * Mostrar usuario
     *
     * Obtiene un usuario por su ID.
     *
     * @urlParam id int required ID del usuario. Example: 1
     *
     * @response 200 {
     *   "id": 1,
     *   "nombre": "Juan Pérez",
     *   "email": "juan@example.com",
     *   "saldo": 1000.00
     * }
     *
     * @response 404 {
     *   "error": "Usuario con ID {id} no encontrado"
     * }
     */
    public function show($id)
    {
        $usuario = Usuario::find($id);
        if (!$usuario) {
            return response()->json(['error' => "Usuario con ID {$id} no encontrado"], 404);
        }
        return response()->json($usuario, 200);
    }

    /**
     * Crear usuario
     *
     * Crea un nuevo usuario con nombre, email y saldo inicial.
     *
     * @bodyParam nombre string required Nombre del usuario. Example: Juan Pérez
     * @bodyParam email string required Email del usuario. Example: juan@example.com
     * @bodyParam saldo decimal required Saldo inicial del usuario. Example: 1000.00
     *
     * @response 201 {
     *   "id": 1,
     *   "nombre": "Juan Pérez",
     *   "email": "juan@example.com",
     *   "saldo": 1000.00
     * }
     *
     * @response 422 {
     *   "errores": {
     *     "email": ["El email ya existe."]
     *   }
     * }
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|unique:usuarios,email',
            'saldo' => 'required|numeric|min:0'
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'email.required' => 'El email es obligatorio.',
            'email.email' => 'El email debe ser válido.',
            'email.unique' => 'El email ya existe.',
            'saldo.required' => 'El saldo es obligatorio.',
            'saldo.numeric' => 'El saldo debe ser un número.',
            'saldo.min' => 'El saldo debe ser al menos 0.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errores' => $validator->errors()], 422);
        }

        $usuario = Usuario::create($request->only(['nombre', 'email', 'saldo']));

        return response()->json($usuario, 201);
    }

    /**
     * Actualizar usuario
     *
     * Actualiza los datos de un usuario existente.
     *
     * @urlParam id int required ID del usuario. Example: 1
     * @bodyParam nombre string Nombre del usuario. Example: Juan Pérez
     * @bodyParam email string Email del usuario. Example: juan@example.com
     * @bodyParam saldo decimal Saldo del usuario. Example: 1200.00
     *
     * @response 200 {
     *   "id": 1,
     *   "nombre": "Juan Pérez",
     *   "email": "juan@example.com",
     *   "saldo": 1200.00
     * }
     *
     * @response 404 {
     *   "error": "Usuario con ID {id} no encontrado"
     * }
     *
     * @response 422 {
     *   "errores": {
     *     "email": ["El email ya existe."]
     *   }
     * }
     */
    public function update(Request $request, $id)
    {
        $usuario = Usuario::find($id);
        if (!$usuario) {
            return response()->json(['error' => "Usuario con ID {$id} no encontrado"], 404);
        }

        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:255',
            'email' => "sometimes|required|email|unique:usuarios,email,{$id}",
            'saldo' => 'sometimes|required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json(['errores' => $validator->errors()], 422);
        }

        $usuario->update($request->only(['nombre', 'email', 'saldo']));

        return response()->json($usuario, 200);
    }

    /**
     * Eliminar usuario
     *
     * Elimina un usuario por ID.
     *
     * @urlParam id int required ID del usuario. Example: 1
     *
     * @response 200 {
     *   "mensaje": "Usuario con ID {id} eliminado"
     * }
     *
     * @response 404 {
     *   "error": "Usuario con ID {id} no encontrado"
     * }
     */
    public function destroy($id)
    {
        $usuario = Usuario::find($id);
        if (!$usuario) {
            return response()->json(['error' => "Usuario con ID {$id} no encontrado"], 404);
        }

        $usuario->delete();

        return response()->json(['mensaje' => "Usuario con ID {$id} eliminado"], 200);
    }
}
