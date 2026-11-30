<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReglasNegocioController extends Controller
{
    // RN-01 a RN-04: Asignar cargo en Directiva validando no superposición y titular único
    public function asignarDirectiva(Request $request)
    {
        $request->validate([
            'id_mandato_consejero' => 'required|integer',
            'id_cargo' => 'required|integer',
            'id_gestion' => 'required|integer',
        ]);

        // RN-03: Un consejero no puede ejercer simultáneamente dos cargos de Directiva
        $tieneCargoActivo = DB::table('miembro_directiva')
            ->where('id_mandato_consejero', $request->id_mandato_consejero)
            ->where('id_gestion', $request->id_gestion)
            ->where('activo', true)
            ->exists();

        if ($tieneCargoActivo) {
            return response()->json(['mensaje' => 'Regla RN-03: El consejero ya ejerce un cargo activo en la Directiva.'], 422);
        }

        // RN-04: Cada cargo solo puede tener un titular activo a la vez
        $cargoOcupado = DB::table('miembro_directiva')
            ->where('id_cargo', $request->id_cargo)
            ->where('id_gestion', $request->id_gestion)
            ->where('activo', true)
            ->exists();

        if ($cargoOcupado) {
            return response()->json(['mensaje' => 'Regla RN-04: Ese cargo de Directiva ya tiene un titular activo.'], 422);
        }

        DB::table('miembro_directiva')->insert([
            'id_mandato_consejero' => $request->id_mandato_consejero,
            'id_cargo' => $request->id_cargo,
            'id_gestion' => $request->id_gestion,
            'fecha_inicio' => now()->toDateString(),
            'activo' => true,
        ]);

        return response()->json(['mensaje' => 'Cargo de Directiva asignado conforme a RN-01/RN-04.']);
    }

    // SES-12 / SES-13 / SES-14: Habilitar suplente verificando no duplicación de representación
    public function habilitarSuplente(Request $request)
    {
        $request->validate([
            'id_sesion' => 'required|integer',
            'id_mandato_titular' => 'required|integer',
            'id_mandato_suplente' => 'required|integer',
        ]);

        // SES-13: No duplicar representación ni habilitar suplente ya activo en la sesión
        $duplicado = DB::table('habilitacion_suplente')
            ->where('id_sesion', $request->id_sesion)
            ->where('activo', true)
            ->where(function ($q) use ($request) {
                $q->where('id_mandato_titular', $request->id_mandato_titular)
                  ->orWhere('id_mandato_suplente', $request->id_mandato_suplente);
            })->exists();

        if ($duplicado) {
            return response()->json(['mensaje' => 'Regla SES-13: Representación duplicada; el titular ya fue sustituido o el suplente ya está habilitado.'], 422);
        }

        // SES-14: No permitir suplencia si el titular ya marcó asistencia Presente
        $titularPresente = DB::table('asistencia')
            ->where('id_sesion', $request->id_sesion)
            ->where('id_mandato_consejero', $request->id_mandato_titular)
            ->where('estado', 'Presente')
            ->exists();

        if ($titularPresente) {
            return response()->json(['mensaje' => 'Regla SES-14: El titular está Presente en sala; no procede habilitar suplente.'], 422);
        }

        DB::table('habilitacion_suplente')->insert([
            'id_sesion' => $request->id_sesion,
            'id_excusa' => $request->id_excusa,
            'id_mandato_titular' => $request->id_mandato_titular,
            'id_mandato_suplente' => $request->id_mandato_suplente,
            'fecha_habilitacion' => now(),
            'activo' => true,
        ]);

        return response()->json(['mensaje' => 'Suplente habilitado en sesión conforme a SES-13 y SES-14.']);
    }

    // REV-07 y REV-08: Finalizar sesión (permite puntos Pendiente, bloquea si hay votaciones Abiertas)
    public function finalizarSesion(Request $request, $id)
    {
        $votacionesAbiertas = DB::table('votacion')
            ->join('punto_orden_dia', 'votacion.id_punto_orden_dia', '=', 'punto_orden_dia.id_punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->where('orden_del_dia.id_sesion', $id)
            ->where('votacion.estado', 'Abierta')
            ->exists();

        if ($votacionesAbiertas) {
            return response()->json(['mensaje' => 'Regla REV-08: No puede finalizarse la sesión mientras existan votaciones abiertas.'], 422);
        }

        DB::table('sesion')->where('id_sesion', $id)->update([
            'estado' => 'Finalizada',
            'fecha_hora_fin' => now(),
        ]);

        return response()->json(['mensaje' => 'Sesión finalizada correctamente (Reglas REV-07 y REV-08 cumplidas).']);
    }
    // HR-03.4 / HR-03.6 / RN-25.9: Crear HR derivada paralela con codificación jerárquica (1-2026-A, 1-2026-A.1)
    public function derivarParalela(Request $request, $idPadre)
    {
        $padre = DB::table('hoja_de_ruta')->where('id_hoja_de_ruta', $idPadre)->first();
        if (!$padre) return response()->json(['mensaje' => 'HR padre no encontrada.'], 404);

        if ($padre->estado === 'Consolidada' || $padre->estado === 'Concluida') {
            return response()->json(['mensaje' => 'Regla HR-03.2: Una HR consolidada o concluida no admite nuevas actuaciones sin revertir previamente.'], 422);
        }

        $hermanos = DB::table('hoja_de_ruta')->where('id_hr_padre', $idPadre)->count();
        $nivel = $padre->id_hr_padre ? (substr_count($padre->numero_hr, '.') + 2) : 1;
        $sufijo = ($nivel % 2 === 1) ? chr(65 + $hermanos) : (string)($hermanos + 1);
        $nuevoCodigo = $padre->numero_hr . ($nivel === 1 ? '-' : '.') . $sufijo;


        $idHija = DB::table('hoja_de_ruta')->insertGetId([
            'numero_hr' => $nuevoCodigo,
            'id_correspondencia' => $padre->id_correspondencia,
            'id_hr_padre' => $idPadre,
            'id_unidad_actual' => $request->id_unidad_destino ?? 3,
            'tipo_peticion' => $padre->tipo_peticion,
            'estado' => 'En tramite',
        ], 'id_hoja_de_ruta');

        return response()->json(['mensaje' => "HR derivada paralela {$nuevoCodigo} creada (Reglas HR-03.6 y RN-25.9).", 'id_hoja_de_ruta' => $idHija]);
    }

    // HR-03.1 / HR-03.7 / VU-04.28: Consolidar HR derivada validando ausencia de hijas activas u observaciones pendientes
    public function consolidarHr(Request $request, $id)
    {
        $hijasActivas = DB::table('hoja_de_ruta')
            ->where('id_hr_padre', $id)
            ->whereNotIn('estado', ['Consolidada', 'Cerrada administrativamente', 'Concluida'])
            ->exists();

        if ($hijasActivas) {
            return response()->json(['mensaje' => 'Regla HR-03.7: No se puede consolidar mientras tenga HR hijas activas.'], 422);
        }

        $obsPendientes = DB::table('observacion_hr')
            ->join('movimiento_hr', 'observacion_hr.id_movimiento_hr', '=', 'movimiento_hr.id_movimiento_hr')
            ->where('movimiento_hr.id_hoja_de_ruta', $id)
            ->exists();

        if ($obsPendientes && !$request->boolean('obs_subsanadas')) {
            return response()->json(['mensaje' => 'Regla VU-04.28: No se puede consolidar HR con observaciones pendientes de subsanar.'], 422);
        }

        DB::table('hoja_de_ruta')->where('id_hoja_de_ruta', $id)->update(['estado' => 'Consolidada']);

        DB::table('bitacora')->insert([
            'id_usuario' => $request->id_usuario ?? 3,
            'accion' => 'Consolidación de HR (HR-03.1)',
            'modulo' => 'CU4 - Hojas de Ruta',
            'detalle' => "HR ID {$id} consolidada manualmente sin cierre automático del padre.",
            'direccion_ip' => $request->ip(),
        ]);

        return response()->json(['mensaje' => 'HR consolidada manualmente conforme a HR-03.1.']);
    }

    // VU-04.1 / VU-04.2 / VU-04.6: Vincular HR como «Es respuesta de»
    public function vincularRespuesta(Request $request)
    {
        $request->validate([
            'id_hr_respuesta' => 'required|integer|different:id_hr_solicitud',
            'id_hr_solicitud' => 'required|integer',
        ]);

        // VU-04.2: Al vincular como respuesta, la HR de respuesta queda Concluida; la solicitante conserva su estado
        DB::table('hoja_de_ruta')->where('id_hoja_de_ruta', $request->id_hr_respuesta)->update(['estado' => 'Concluida']);

        DB::table('bitacora')->insert([
            'id_usuario' => $request->id_usuario ?? 3,
            'accion' => 'Vínculo «Es respuesta de» (VU-04.2)',
            'modulo' => 'CU4 - Ventanilla Única',
            'detalle' => "HR #{$request->id_hr_respuesta} vinculada como respuesta de HR #{$request->id_hr_solicitud}.",
            'direccion_ip' => $request->ip(),
        ]);

        return response()->json(['mensaje' => 'Vínculo «Es respuesta de» registrado: HR respuesta concluida y solicitante abierta (VU-04.2).']);
    }

    // REV-02: Iniciar preparación numerada de Instrumento (asigna correlativo definitivo antes de subir PDF)
    public function iniciarPreparacionInstrumento(Request $request)
    {
        $request->validate([
            'tipo' => 'required|in:Resolucion,Homenaje',
            'titulo' => 'required|string',
            'contenido' => 'required|string',
            'id_decision_origen' => 'required|integer',
        ]);

        $ultimo = DB::table('instrumento')->where('tipo', $request->tipo)->where('gestion_anio', 2026)->max('numero_anual') ?? 0;
        $nuevoNumero = $ultimo + 1;

        DB::table('instrumento')->insert([
            'tipo' => $request->tipo,
            'numero_anual' => $nuevoNumero,
            'gestion_anio' => 2026,
            'titulo' => $request->titulo,
            'contenido' => $request->contenido,
            'estado' => 'Pendiente de emision',
            'id_decision_origen' => $request->id_decision_origen,
            'publicado_gaceta' => false,
        ]);

        return response()->json([
            'mensaje' => "Regla REV-02: Correlativo definitivo {$request->tipo} N° {$nuevoNumero}/2026 reservado en estado 'Pendiente de emision'."
        ]);
    }
}
