<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VotacionController extends Controller
{
        public function estadoSala(Request $request)
    {
        $sesiones = DB::table('sesion')
            ->join('estado_sesion', 'sesion.id_estado_sesion', '=', 'estado_sesion.id_estado_sesion')
            ->select(
                'sesion.id_sesion',
                DB::raw("CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026') as numero_sesion"),
                'estado_sesion.nombre as estado'
            )
            ->orderByDesc('sesion.id_sesion')
            ->get();

        $querySesion = DB::table('sesion')
            ->join('estado_sesion', 'sesion.id_estado_sesion', '=', 'estado_sesion.id_estado_sesion')
            ->select(
                'sesion.id_sesion',
                DB::raw("CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026') as numero_sesion"),
                'estado_sesion.nombre as estado',
                DB::raw('3 as quorum_requerido')
            );

        if ($request->filled('id_sesion')) {
            $sesion = $querySesion->where('sesion.id_sesion', $request->id_sesion)->first();
        } else {
            $sesion = (clone $querySesion)->where('estado_sesion.nombre', 'En curso')->orderByDesc('sesion.id_sesion')->first()
                ?? $querySesion->orderByDesc('sesion.id_sesion')->first();
        }

        if (!$sesion) {
            return response()->json(['mensaje' => 'No hay sesiones registradas en el sistema.'], 404);
        }

        $consejeros = DB::table('mandato_consejero')
            ->join('consejero', 'mandato_consejero.id_consejero', '=', 'consejero.id_consejero')
            ->join('persona', 'consejero.id_persona', '=', 'persona.id_persona')
            ->join('estado_mandato', 'mandato_consejero.id_estado_mandato', '=', 'estado_mandato.id_estado_mandato')
            ->leftJoin('asistencia', function ($join) use ($sesion) {
                $join->on('mandato_consejero.id_mandato', '=', 'asistencia.id_mandato')
                     ->where('asistencia.id_sesion', '=', $sesion->id_sesion);
            })
            ->where('estado_mandato.nombre', 'Vigente')
            ->select(
                'mandato_consejero.id_mandato as id_mandato_consejero',
                'persona.documento_identidad as ci',
                'persona.nombres as nombre',
                'persona.apellidos as apellido',
                'mandato_consejero.tipo_mandato as condicion',
                'mandato_consejero.tipo_representacion as estamento',
                DB::raw("CASE WHEN asistencia.id_asistencia IS NOT NULL THEN 'Presente' ELSE 'Ausente' END as asistencia_estado")
            )
            ->get();

        $presentes = $consejeros->where('asistencia_estado', 'Presente')->count();

        $puntos = DB::table('punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->join('estado_punto', 'punto_orden_dia.id_estado_punto', '=', 'estado_punto.id_estado_punto')
            ->where('orden_del_dia.id_sesion', $sesion->id_sesion)
            ->select(
                'punto_orden_dia.id_punto_orden_dia',
                'punto_orden_dia.numero as numero_punto',
                'punto_orden_dia.titulo',
                'estado_punto.nombre as estado'
            )
            ->orderBy('punto_orden_dia.numero')
            ->get();

        $votacionAbierta = DB::table('votacion')
            ->join('punto_orden_dia', 'votacion.id_punto_orden_dia', '=', 'punto_orden_dia.id_punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->join('tipo_votacion', 'votacion.id_tipo_votacion', '=', 'tipo_votacion.id_tipo_votacion')
            ->join('estado_votacion', 'votacion.id_estado_votacion', '=', 'estado_votacion.id_estado_votacion')
            ->where('orden_del_dia.id_sesion', $sesion->id_sesion)
            ->where('estado_votacion.nombre', 'Abierta')
            ->select('votacion.*', 'punto_orden_dia.titulo as punto_titulo', 'tipo_votacion.nombre as modalidad')
            ->first();

        $conteo = [];
        if ($votacionAbierta) {
            $conteo = DB::table('tipo_voto')
                ->leftJoin('detalle_voto', function ($join) use ($votacionAbierta) {
                    $join->on('tipo_voto.id_tipo_voto', '=', 'detalle_voto.id_tipo_voto')
                         ->where('detalle_voto.id_votacion', '=', $votacionAbierta->id_votacion);
                })
                ->groupBy('tipo_voto.id_tipo_voto', 'tipo_voto.nombre')
                ->select('tipo_voto.nombre', DB::raw('COUNT(detalle_voto.id_detalle_voto) as total'))
                ->get();
        }
                $votacionesCerradas = DB::table('votacion')
            ->join('punto_orden_dia', 'votacion.id_punto_orden_dia', '=', 'punto_orden_dia.id_punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->join('tipo_votacion', 'votacion.id_tipo_votacion', '=', 'tipo_votacion.id_tipo_votacion')
            ->join('estado_votacion', 'votacion.id_estado_votacion', '=', 'estado_votacion.id_estado_votacion')
            ->leftJoin('decision_plenaria', 'punto_orden_dia.id_punto_orden_dia', '=', 'decision_plenaria.id_punto_orden_dia')
            ->where('orden_del_dia.id_sesion', $sesion->id_sesion)
            ->where('estado_votacion.nombre', '!=', 'Abierta')
            ->select(
                'votacion.id_votacion',
                'punto_orden_dia.numero as numero_punto',
                'punto_orden_dia.titulo as punto_titulo',
                'tipo_votacion.nombre as modalidad',
                DB::raw("COALESCE(decision_plenaria.tipo, 'Cerrada') as resultado"),
                DB::raw("(SELECT COUNT(*) FROM detalle_voto dv WHERE dv.id_votacion = votacion.id_votacion AND dv.id_tipo_voto = 1) as afirmativos"),
                DB::raw("(SELECT COUNT(*) FROM detalle_voto dv WHERE dv.id_votacion = votacion.id_votacion AND dv.id_tipo_voto = 2) as negativos"),
                DB::raw("(SELECT COUNT(*) FROM detalle_voto dv WHERE dv.id_votacion = votacion.id_votacion AND dv.id_tipo_voto = 3) as blancos"),
                DB::raw("(SELECT COUNT(*) FROM detalle_voto dv WHERE dv.id_votacion = votacion.id_votacion AND dv.id_tipo_voto = 4) as nulos")
            )
            ->orderByDesc('votacion.id_votacion')
            ->get();

        return response()->json([
            'sesiones' => $sesiones,
            'sesion' => $sesion,
            'quorum' => [
                'presentes' => $presentes,
                'requerido' => $sesion->quorum_requerido,
                'cumple' => $presentes >= $sesion->quorum_requerido,
            ],
            'consejeros' => $consejeros,
            'puntos' => $puntos,
            'votacion_abierta' => $votacionAbierta,
            'conteo' => $conteo,
            'votaciones_cerradas' => $votacionesCerradas,
        ]);

    }


        

    public function marcarAsistencia(Request $request)
    {
        $request->validate([
            'id_sesion' => 'required|integer',
            'id_mandato_consejero' => 'required|integer',
        ]);

        $existe = DB::table('asistencia')
            ->where('id_sesion', $request->id_sesion)
            ->where('id_mandato', $request->id_mandato_consejero)
            ->first();

        if (!$existe) {
            $idAsist = DB::table('asistencia')->insertGetId([
                'fecha_registro' => now(),
                'condicion' => 'Presente',
                'id_sesion' => $request->id_sesion,
                'id_mandato' => $request->id_mandato_consejero,
            ], 'id_asistencia');

            DB::table('movimiento_asistencia')->insert([
                'tipo_movimiento' => 'Ingreso',
                'fecha_hora' => now(),
                'id_asistencia' => $idAsist,
                'user_id' => 3,
            ]);
        }

        return response()->json(['mensaje' => 'Asistencia biométrica registrada (Presente).']);
    }

    public function abrirVotacion(Request $request)
    {
        $request->validate([
            'id_punto_orden_dia' => 'required|integer',
            'id_tipo_votacion' => 'required|integer',
        ]);

        $punto = DB::table('punto_orden_dia')->where('id_punto_orden_dia', $request->id_punto_orden_dia)->first();
        $idEstadoAbierta = DB::table('estado_votacion')->where('nombre', 'Abierta')->value('id_estado_votacion') ?? 1;

        $id = DB::table('votacion')->insertGetId([
            'asunto' => $punto ? $punto->titulo : 'Votación Plenaria',
            'fecha_inicio' => now(),
            'id_punto_orden_dia' => $request->id_punto_orden_dia,
            'id_tipo_votacion' => $request->id_tipo_votacion,
            'id_estado_votacion' => $idEstadoAbierta,
        ], 'id_votacion');

        return response()->json(['mensaje' => 'Votación abierta en sala.', 'id_votacion' => $id]);
    }

    public function emitirVoto(Request $request)
    {
        $request->validate([
            'id_votacion' => 'required|integer',
            'id_tipo_voto' => 'required|integer',
            'id_mandato_consejero' => 'required|integer',
        ]);

        $votacion = DB::table('votacion')
            ->join('punto_orden_dia', 'votacion.id_punto_orden_dia', '=', 'punto_orden_dia.id_punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->join('estado_votacion', 'votacion.id_estado_votacion', '=', 'estado_votacion.id_estado_votacion')
            ->where('votacion.id_votacion', $request->id_votacion)
            ->select('votacion.*', 'orden_del_dia.id_sesion', 'estado_votacion.nombre as estado_nombre')
            ->first();

        if (!$votacion || $votacion->estado_nombre !== 'Abierta') {
            return response()->json(['mensaje' => 'La votación no se encuentra abierta.'], 422);
        }

        $asistio = DB::table('asistencia')
            ->where('id_sesion', $votacion->id_sesion)
            ->where('id_mandato', $request->id_mandato_consejero)
            ->exists();

        if (!$asistio) {
            return response()->json(['mensaje' => 'Regla SES-14: El consejero debe registrar asistencia Presente antes de votar.'], 422);
        }

        $yaVoto = DB::table('control_emision_voto')
            ->where('id_votacion', $request->id_votacion)
            ->where('id_mandato', $request->id_mandato_consejero)
            ->where('emitio', true)
            ->exists();

        if ($yaVoto) {
            return response()->json(['mensaje' => 'Regla SES-14: No se permite duplicar voto en la misma votación.'], 422);
        }

        $mandato = DB::table('mandato_consejero')->where('id_mandato', $request->id_mandato_consejero)->first();
        $esSecreta = DB::table('tipo_votacion')
            ->where('id_tipo_votacion', $votacion->id_tipo_votacion)
            ->where('nombre', 'Secreto')
            ->exists();

        $tipoVotoNombre = DB::table('tipo_voto')->where('id_tipo_voto', $request->id_tipo_voto)->value('nombre');

        DB::table('detalle_voto')->insert([
            'valor' => $tipoVotoNombre,
            'id_votacion' => $request->id_votacion,
            'id_tipo_voto' => $request->id_tipo_voto,
            'id_mandato' => $esSecreta ? null : $request->id_mandato_consejero,
        ]);

        DB::table('control_emision_voto')->insert([
            'id_representacion' => $mandato->tipo_representacion ?? 'Consejero',
            'emitio' => true,
            'id_votacion' => $request->id_votacion,
            'id_mandato' => $request->id_mandato_consejero,
        ]);

        return response()->json(['mensaje' => 'Voto registrado conforme a reglamento.']);
    }

    public function cerrarVotacion($id)
    {
        $votacion = DB::table('votacion')
            ->join('punto_orden_dia', 'votacion.id_punto_orden_dia', '=', 'punto_orden_dia.id_punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->where('votacion.id_votacion', $id)
            ->select('votacion.*', 'punto_orden_dia.titulo as punto_titulo', 'orden_del_dia.id_sesion')
            ->first();

        if (!$votacion) {
return response()->json(['mensaje' => 'Votación no encontrada.'], 404);
}
$presentes = DB::table('asistencia')->where('id_sesion', $votacion->id_sesion)->count();
$votosEmitidos = DB::table('detalle_voto')->where('id_votacion', $id)->count();
$faltantes = max(0, $presentes - $votosEmitidos);
$idBlanco = DB::table('tipo_voto')->where('nombre', 'En blanco')->value('id_tipo_voto') ?? 3;
for ($i = 0; $i < $faltantes; $i++) {
DB::table('detalle_voto')->insert([
'valor' => 'En blanco',
'id_votacion' => $id,
'id_tipo_voto' => $idBlanco,
'id_mandato' => null,
]);
}
$idAfirmativo = DB::table('tipo_voto')->where('nombre', 'Afirmativo')->value('id_tipo_voto') ?? 1;
$idNegativo = DB::table('tipo_voto')->where('nombre', 'Negativo')->value('id_tipo_voto') ?? 2;
$aFavor = DB::table('detalle_voto')->where('id_votacion', $id)->where('id_tipo_voto', $idAfirmativo)->count();
$enContra = DB::table('detalle_voto')->where('id_votacion', $id)->where('id_tipo_voto', $idNegativo)->count();
$resultado = ($aFavor > $enContra) ? 'Aprobado' : 'Rechazado';
$idDecision = DB::table('decision_plenaria')->insertGetId([
'tipo' => $resultado,
'descripcion' => "Resuelto ({$aFavor} Afirmativos, {$enContra} Negativos, {$faltantes} En blanco auto-asignados por RN-38.13): {$votacion->punto_titulo}",
'fecha_registro' => now(),
'id_punto_orden_dia' => $votacion->id_punto_orden_dia,
'id_votacion' => $id,
], 'id_decision_plenaria');
$idCerrada = DB::table('estado_votacion')->where('nombre', 'Cerrada')->value('id_estado_votacion') ?? 2;
DB::table('votacion')->where('id_votacion', $id)->update([
'id_estado_votacion' => $idCerrada,
'fecha_cierre' => now(),
'resultado' => json_encode(['afirmativo' => $aFavor, 'negativo' => $enContra, 'blanco' => $faltantes, 'estado' => $resultado]),
]);
$idTratado = DB::table('estado_punto')->where('nombre', 'Tratado')->value('id_estado_punto') ?? 3;
DB::table('punto_orden_dia')->where('id_punto_orden_dia', $votacion->id_punto_orden_dia)->update([
'id_estado_punto' => $idTratado,
]);
return response()->json([
'mensaje' => "Votación cerrada ({$resultado}). Se registraron {$faltantes} votos En blanco por ausencia de emisión (RN-38.13). Decisión #{$idDecision} generada."
]);
}
}

