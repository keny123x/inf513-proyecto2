<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'nombre_usuario' => 'required|string',
            'contrasena' => 'required|string',
        ]);

        $usuario = DB::table('users')
            ->join('persona', 'users.id_persona', '=', 'persona.id_persona')
            ->where(function ($q) use ($request) {
                $q->where('users.name', $request->nombre_usuario)
                  ->orWhere('users.email', $request->nombre_usuario);
            })
            ->select(
                'users.id as id_usuario',
                'users.name as nombre_usuario',
                'users.email as correo',
                'users.password as contrasena_hash',
                'users.activo',
                'persona.id_persona',
                'persona.nombres as nombre',
                'persona.apellidos as apellido',
                'persona.documento_identidad as ci'
            )
            ->first();

        if (!$usuario || !Hash::check($request->contrasena, $usuario->contrasena_hash)) {
            return response()->json(['mensaje' => 'Credenciales incorrectas.'], 401);
        }

        if (!$usuario->activo) {
            return response()->json(['mensaje' => 'Usuario inactivo. Contacte a Administración.'], 403);
        }

        $rol = DB::table('asignacion_rol')
            ->join('rol', 'asignacion_rol.id_rol', '=', 'rol.id_rol')
            ->where('asignacion_rol.user_id', $usuario->id_usuario)
            ->whereNull('asignacion_rol.fecha_fin')
            ->select('rol.id_rol', 'rol.nombre as rol_nombre')
            ->first();

        $menus = $rol
            ? DB::table('permiso_menu')->where('id_rol', $rol->id_rol)->orderBy('orden')->get()
            : [];

        DB::table('bitacora')->insert([
            'modulo' => 'Seguridad',
            'entidad' => 'users',
            'id_registro' => $usuario->id_usuario,
            'accion' => 'LOGIN_EXITOSO',
            'motivo' => 'Inicio de sesión institucional',
            'user_id' => $usuario->id_usuario,
            'id_unidad' => 1,
        ]);

        unset($usuario->contrasena_hash);
         $mandato = DB::table('consejero')
            ->join('mandato_consejero', 'consejero.id_consejero', '=', 'mandato_consejero.id_consejero')
            ->join('estado_mandato', 'mandato_consejero.id_estado_mandato', '=', 'estado_mandato.id_estado_mandato')
            ->where('consejero.id_persona', $usuario->id_persona)
            ->where('estado_mandato.nombre', 'Vigente')
            ->select(
                'mandato_consejero.id_mandato as id_mandato_consejero',
                'mandato_consejero.tipo_representacion as estamento',
                'mandato_consejero.tipo_mandato as condicion'
            )
            ->first();

        return response()->json([
            'usuario' => $usuario,
            'rol' => $rol,
            'mandato' => $mandato,
            'menus' => $menus,
        ]);

        return response()->json([
            'usuario' => $usuario,
            'rol' => $rol,
            'menus' => $menus,
        ]);
    }

    public function listarUsuarios()
    {
        $usuarios = DB::table('users')
            ->join('persona', 'users.id_persona', '=', 'persona.id_persona')
            ->leftJoin('asignacion_rol', function ($join) {
                $join->on('users.id', '=', 'asignacion_rol.user_id')
                     ->whereNull('asignacion_rol.fecha_fin');
            })
            ->leftJoin('rol', 'asignacion_rol.id_rol', '=', 'rol.id_rol')
            ->select(
                'users.id as id_usuario',
                'users.name as nombre_usuario',
                'users.email as correo',
                'users.activo',
                'persona.documento_identidad as ci',
                'persona.nombres as nombre',
                'persona.apellidos as apellido',
                'rol.nombre as rol'
            )
            ->orderBy('users.id')
            ->get();

        $roles = DB::table('rol')->select('id_rol', 'nombre as rol_nombre')->get();

        return response()->json([
            'usuarios' => $usuarios,
            'roles' => $roles,
        ]);
    }

    public function crearUsuario(Request $request)
    {
        $request->validate([
            'ci' => 'nullable|string',
            'nombre' => 'required|string',
            'apellido' => 'required|string',
            'nombre_usuario' => 'required|string|unique:users,name',
            'correo' => 'required|email|unique:users,email',
            'id_rol' => 'required|integer',
        ]);

        $persona = $request->filled('ci')
            ? DB::table('persona')->where('documento_identidad', $request->ci)->first()
            : null;

        $idPersona = $persona
            ? $persona->id_persona
            : DB::table('persona')->insertGetId([
                'documento_identidad' => $request->ci,
                'nombres' => $request->nombre,
                'apellidos' => $request->apellido,
                'correo' => $request->correo,
            ], 'id_persona');

        $idUsuario = DB::table('users')->insertGetId([
            'name' => $request->nombre_usuario,
            'email' => $request->correo,
            'password' => Hash::make($request->contrasena ?: '12345678'),
            'id_persona' => $idPersona,
            'activo' => true,
            'created_at' => now(),
        ], 'id');

        DB::table('asignacion_rol')->insert([
            'fecha_inicio' => now(),
            'user_id' => $idUsuario,
            'id_rol' => $request->id_rol,
            'id_unidad' => 1,
        ]);

        return response()->json(['mensaje' => 'Usuario creado y rol asignado correctamente.'], 201);
    }

    public function cambiarEstadoUsuario($id)
    {
        $u = DB::table('users')->where('id', $id)->first();
        if (!$u) return response()->json(['mensaje' => 'Usuario no encontrado.'], 404);

        DB::table('users')->where('id', $id)->update(['activo' => !$u->activo]);
        return response()->json(['mensaje' => 'Estado de usuario actualizado.']);
    }
}
