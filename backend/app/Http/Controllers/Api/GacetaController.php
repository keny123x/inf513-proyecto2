<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GacetaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));

        $instrumentosQuery = DB::table('instrumento')
            ->leftJoin('estado_emision', 'instrumento.id_estado_emision', '=', 'estado_emision.id_estado_emision')
            ->leftJoin('estado_vigencia', 'instrumento.id_estado_vigencia', '=', 'estado_vigencia.id_estado_vigencia')
            ->select(
                'instrumento.id_instrumento',
                'instrumento.tipo',
                DB::raw("CONCAT('RES-', LPAD(instrumento.numero::text, 3, '0'), '/', instrumento.anio) as codigo"),
                'instrumento.asunto as titulo',
                'instrumento.observaciones as contenido',
                'instrumento.fecha_emision',
                DB::raw("COALESCE(estado_emision.nombre, 'Emitida') as estado"),
                DB::raw("COALESCE(estado_vigencia.nombre, 'Vigente') as vigencia")
            )
            ->orderByDesc('instrumento.id_instrumento');

        if ($q !== '') {
            $instrumentosQuery->where(function ($sub) use ($q) {
                $sub->where('instrumento.asunto', 'ilike', "%{$q}%")
                    ->orWhere('instrumento.observaciones', 'ilike', "%{$q}%");
            });
        }

        $actas = DB::table('acta')
            ->join('sesion', 'acta.id_sesion', '=', 'sesion.id_sesion')
            ->leftJoin('estado_acta', 'acta.id_estado_acta', '=', 'estado_acta.id_estado_acta')
            ->where('estado_acta.nombre', 'Aprobada')
            ->select(
                'acta.id_acta',
                DB::raw("CONCAT('ACTA-', LPAD(acta.numero::text, 3, '0'), '/2026') as codigo"),
                DB::raw("COALESCE(NULLIF(sesion.observaciones, ''), CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026')) as numero_sesion"),
                'acta.observaciones as contenido',
                'acta.fecha_aprobacion',
                DB::raw("COALESCE(estado_acta.nombre, 'Aprobada') as estado")
            )
            ->orderByDesc('acta.id_acta')
            ->get();

        $fiscalizacion = DB::table('hoja_de_ruta')
            ->join('estado_hr', 'hoja_de_ruta.id_estado_hr', '=', 'estado_hr.id_estado_hr')
            ->leftJoin('unidad', 'hoja_de_ruta.id_unidad_actual', '=', 'unidad.id_unidad')
            ->leftJoin('correspondencia', 'hoja_de_ruta.id_hoja_ruta', '=', 'correspondencia.id_hoja_ruta')
            ->leftJoin('contacto', 'correspondencia.id_contacto_remitente', '=', 'contacto.id_contacto')
            ->select(
                'hoja_de_ruta.id_hoja_ruta',
                'hoja_de_ruta.codigo as numero_hr',
                'hoja_de_ruta.asunto as referencia',
                'estado_hr.nombre as estado',
                DB::raw("COALESCE(contacto.nombre, 'Solicitante') as remitente"),
                DB::raw("COALESCE(unidad.nombre, 'Ventanilla Única') as unidad_actual")
            )
            ->orderByDesc('hoja_de_ruta.id_hoja_ruta')
            ->limit(15)
            ->get();

        $bitacora = DB::table('bitacora')
            ->leftJoin('users', 'bitacora.user_id', '=', 'users.id')
            ->select(
                'bitacora.*',
                DB::raw("COALESCE(users.name, 'Sistema') as nombre_usuario")
            )
            ->orderByDesc('bitacora.id_bitacora')
            ->limit(30)
            ->get();

        return response()->json([
            'instrumentos' => $instrumentosQuery->get(),
            'actas' => $actas,
            'fiscalizacion' => $fiscalizacion,
            'bitacora' => $bitacora,
        ]);
    }
}
