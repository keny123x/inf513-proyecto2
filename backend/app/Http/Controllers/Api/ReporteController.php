<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReporteController extends Controller
{
    public function estadisticas()
    {
        $asistenciaPorEstamento = [];
        try {
            if (Schema::hasTable('mandato_consejero') && Schema::hasTable('asistencia')) {
                $asistenciaPorEstamento = DB::table('mandato_consejero')
                    ->leftJoin('asistencia', 'mandato_consejero.id_mandato_consejero', '=', 'asistencia.id_mandato_consejero')
                    ->groupBy('mandato_consejero.estamento')
                    ->select(
                        'mandato_consejero.estamento',
                        DB::raw("COUNT(CASE WHEN asistencia.estado = 'Presente' THEN 1 END) as presentes"),
                        DB::raw("COUNT(CASE WHEN asistencia.estado = 'Falta' THEN 1 END) as faltas")
                    )
                    ->get();
            }
        } catch (\Throwable $e) {
            $asistenciaPorEstamento = [];
        }

        $votosPorTipo = [];
        try {
            if (Schema::hasTable('tipo_voto') && Schema::hasTable('detalle_voto')) {
                $votosPorTipo = DB::table('tipo_voto')
                    ->leftJoin('detalle_voto', 'tipo_voto.id_tipo_voto', '=', 'detalle_voto.id_tipo_voto')
                    ->groupBy('tipo_voto.nombre')
                    ->select('tipo_voto.nombre', DB::raw('COUNT(detalle_voto.id_detalle_voto) as cantidad'))
                    ->get();
            }
        } catch (\Throwable $e) {
            $votosPorTipo = [];
        }

        $instrumentosPorEstado = [];
        $totalResoluciones = 0;
        try {
            if (Schema::hasTable('instrumento')) {
                $instrumentosPorEstado = DB::table('instrumento')
                    ->groupBy('estado')
                    ->select('estado', DB::raw('COUNT(*) as total'))
                    ->get();
                $totalResoluciones = DB::table('instrumento')->count();
            } elseif (Schema::hasTable('resolucion')) {
                $instrumentosPorEstado = DB::table('resolucion')
                    ->groupBy('estado')
                    ->select('estado', DB::raw('COUNT(*) as total'))
                    ->get();
                $totalResoluciones = DB::table('resolucion')->count();
            }
        } catch (\Throwable $e) {
            $instrumentosPorEstado = [];
        }

        $visitasPaginas = [];
        $totalVisitas = 0;
        try {
            if (Schema::hasTable('contador_visita')) {
                $visitasPaginas = DB::table('contador_visita')->orderByDesc('visitas')->get();
                $totalVisitas = DB::table('contador_visita')->sum('visitas');
            }
        } catch (\Throwable $e) {
            $visitasPaginas = [];
        }

        $totalSesiones = 0;
        try {
            if (Schema::hasTable('sesion')) {
                $totalSesiones = DB::table('sesion')->count();
            }
        } catch (\Throwable $e) {}

        $totalConsejeros = 0;
        try {
            if (Schema::hasTable('mandato_consejero')) {
                $totalConsejeros = DB::table('mandato_consejero')->where('estado', 'Vigente')->count();
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'resumen' => [
                'total_sesiones' => $totalSesiones,
                'total_consejeros' => $totalConsejeros,
                'total_resoluciones' => $totalResoluciones,
                'total_visitas' => $totalVisitas,
            ],
            'asistencia_estamento' => $asistenciaPorEstamento,
            'votos_tipo' => $votosPorTipo,
            'instrumentos_estado' => $instrumentosPorEstado,
            'visitas_paginas' => $visitasPaginas,
        ]);
    }

    public function registrarVisita(Request $request)
    {
        try {
            if (!Schema::hasTable('contador_visita')) {
                return response()->json(['ruta' => '/', 'visitas' => 1]);
            }
            $ruta = $request->input('ruta', '/');
            $titulo = $request->input('titulo', 'Página del Sistema');

            $registro = DB::table('contador_visita')->where('ruta', $ruta)->first();
            if ($registro) {
                DB::table('contador_visita')->where('ruta', $ruta)->increment('visitas');
                $total = $registro->visitas + 1;
            } else {
                DB::table('contador_visita')->insert(['ruta' => $ruta, 'titulo_pagina' => $titulo, 'visitas' => 1]);
                $total = 1;
            }

            return response()->json(['ruta' => $ruta, 'visitas' => $total]);
        } catch (\Throwable $e) {
            return response()->json(['ruta' => '/', 'visitas' => 1]);
        }
    }

    public function busquedaGlobal(Request $request)
    {
        $q = trim($request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['resultados' => []]);
        }

        $like = '%' . strtolower($q) . '%';
        $resultados = collect();

        try {
            if (Schema::hasTable('instrumento')) {
                $instrumentos = DB::table('instrumento')
                    ->whereRaw('LOWER(titulo) LIKE ? OR LOWER(contenido) LIKE ?', [$like, $like])
                    ->select('id_instrumento as id', 'titulo', 'tipo as categoria', DB::raw("'/gaceta' as ruta"))
                    ->limit(5)->get();
                $resultados = $resultados->concat($instrumentos);
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('correspondencia')) {
                $correspondencias = DB::table('correspondencia')
                    ->whereRaw('LOWER(referencia) LIKE ? OR LOWER(codigo_registro) LIKE ?', [$like, $like])
                    ->select('id_correspondencia as id', 'referencia as titulo', DB::raw("'Correspondencia' as categoria"), DB::raw("'/correspondencia' as ruta"))
                    ->limit(5)->get();
                $resultados = $resultados->concat($correspondencias);
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('sesion')) {
                $sesiones = DB::table('sesion')
                    ->whereRaw('LOWER(numero_sesion) LIKE ?', [$like])
                    ->select('id_sesion as id', 'numero_sesion as titulo', DB::raw("'Sesión' as categoria"), DB::raw("'/votaciones' as ruta"))
                    ->limit(5)->get();
                $resultados = $resultados->concat($sesiones);
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'resultados' => $resultados->values()
        ]);
    }
}
