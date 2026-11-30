<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsejoController extends Controller
{
    public function miembros()
    {
        $mandatos = DB::table('mandato_consejero')
            ->join('consejero', 'mandato_consejero.id_consejero', '=', 'consejero.id_consejero')
            ->join('persona', 'consejero.id_persona', '=', 'persona.id_persona')
            ->join('estado_mandato', 'mandato_consejero.id_estado_mandato', '=', 'estado_mandato.id_estado_mandato')
            ->select(
                'mandato_consejero.id_mandato as id_mandato_consejero',
                'persona.documento_identidad as ci',
                'persona.nombres as nombre',
                'persona.apellidos as apellido',
                'mandato_consejero.tipo_representacion as estamento',
                'mandato_consejero.tipo_mandato as condicion',
                'mandato_consejero.fecha_inicio',
                'estado_mandato.nombre as estado'
            )
            ->orderBy('mandato_consejero.id_mandato')
            ->get();

        $titularesVigentes = $mandatos->where('estado', 'Vigente')->where('condicion', 'Titular')->count();
        $quorumMinimo = (int) floor($titularesVigentes / 2) + 1;

        return response()->json([
            'mandatos' => $mandatos,
            'titulares_vigentes' => $titularesVigentes,
            'quorum_calculado' => $quorumMinimo,
        ]);
    }

    public function crearMandato(Request $request)
    {
        $request->validate([
            'ci' => 'nullable|string',
            'nombre' => 'required|string',
            'apellido' => 'required|string',
            'estamento' => 'required|string',
            'condicion' => 'required|string',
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
            ], 'id_persona');

        $consejero = DB::table('consejero')->where('id_persona', $idPersona)->first();
        $idConsejero = $consejero
            ? $consejero->id_consejero
            : DB::table('consejero')->insertGetId(['id_persona' => $idPersona], 'id_consejero');

        $idVigente = DB::table('estado_mandato')->where('nombre', 'Vigente')->value('id_estado_mandato') ?? 1;

        DB::table('mandato_consejero')->insert([
            'fecha_inicio' => now()->toDateString(),
            'tipo_representacion' => $request->estamento,
            'tipo_mandato' => $request->condicion,
            'id_consejero' => $idConsejero,
            'id_gestion' => 1,
            'id_estado_mandato' => $idVigente,
        ]);

        return response()->json(['mensaje' => 'Mandato de consejero registrado correctamente.']);
    }
  

    public function finalizarMandato($id)
    {
        $idConcluido = DB::table('estado_mandato')->where('nombre', 'Concluido')->value('id_estado_mandato') ?? 2;
        DB::table('mandato_consejero')->where('id_mandato', $id)->update([
            'id_estado_mandato' => $idConcluido,
            'fecha_fin' => now()->toDateString(),
        ]);

        return response()->json(['mensaje' => 'Mandato finalizado y quórum recalculado.']);
    }
     
   
    public function convocatorias()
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

        $convocatorias = DB::table('convocatoria')
            ->join('sesion', 'convocatoria.id_sesion', '=', 'sesion.id_sesion')
            ->select(
                'convocatoria.id_convocatoria',
                DB::raw("CONCAT('CONV-', LPAD(convocatoria.id_convocatoria::text, 3, '0'), '-2026') as codigo"),
                DB::raw("COALESCE(convocatoria.observaciones, 'Salón Auditorio FICCT') as lugar"),
                'convocatoria.fecha_emision',
                DB::raw("'Publicada' as estado"),
                DB::raw("COALESCE(NULLIF(sesion.observaciones, ''), CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026')) as numero_sesion"),
            )
            ->orderByDesc('convocatoria.id_convocatoria')
            ->get();

        $excusas = DB::table('excusa')
            ->join('mandato_consejero', 'excusa.id_mandato', '=', 'mandato_consejero.id_mandato')
            ->join('consejero', 'mandato_consejero.id_consejero', '=', 'consejero.id_consejero')
            ->join('persona', 'consejero.id_persona', '=', 'persona.id_persona')
            ->join('sesion', 'excusa.id_sesion', '=', 'sesion.id_sesion')
            ->select(
                'excusa.id_excusa',
                'excusa.motivo',
                DB::raw("COALESCE(excusa.observaciones, 'Pendiente') as estado"),
                'persona.nombres as nombre',
                'persona.apellidos as apellido',
                DB::raw("CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026') as numero_sesion")
            )
            ->orderByDesc('excusa.id_excusa')
            ->get();

        $mandatos = DB::table('mandato_consejero')
            ->join('consejero', 'mandato_consejero.id_consejero', '=', 'consejero.id_consejero')
            ->join('persona', 'consejero.id_persona', '=', 'persona.id_persona')
            ->join('estado_mandato', 'mandato_consejero.id_estado_mandato', '=', 'estado_mandato.id_estado_mandato')
            ->where('estado_mandato.nombre', 'Vigente')
            ->select(
                'mandato_consejero.id_mandato as id_mandato_consejero',
                'persona.nombres as nombre',
                'persona.apellidos as apellido',
                'mandato_consejero.tipo_mandato as condicion'
            )
            ->get();

        $puntos = DB::table('punto_orden_dia')
            ->join('orden_del_dia', 'punto_orden_dia.id_orden_del_dia', '=', 'orden_del_dia.id_orden_del_dia')
            ->join('sesion', 'orden_del_dia.id_sesion', '=', 'sesion.id_sesion')
            ->join('estado_punto', 'punto_orden_dia.id_estado_punto', '=', 'estado_punto.id_estado_punto')
            ->select(
                'punto_orden_dia.id_punto_orden_dia',
                'punto_orden_dia.numero as numero_punto',
                'punto_orden_dia.titulo',
                'punto_orden_dia.descripcion',
                'estado_punto.nombre as estado',
                DB::raw("CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026') as numero_sesion")
            )
            ->orderByDesc('sesion.id_sesion')
            ->orderBy('punto_orden_dia.numero')
            ->get();

        return response()->json([
            'convocatorias' => $convocatorias,
            'excusas' => $excusas,
            'sesiones' => $sesiones,
            'mandatos' => $mandatos,
            'puntos' => $puntos,
        ]);
    }

    public function crearSesion(Request $request)
    {
        $request->validate(['numero_sesion' => 'required|string', 'id_tipo_sesion' => 'required|integer']);
        $antesDeBarra = explode('/', $request->numero_sesion);
        $num = (int) preg_replace('/\D/', '', $antesDeBarra[0]) ?: ((DB::table('sesion')->max('numero') ?? 0) + 1);

        $idEnCurso = DB::table('estado_sesion')->where('nombre', 'En curso')->value('id_estado_sesion') ?? 2;

        $id = DB::table('sesion')->insertGetId([
            'numero' => $num,
            'fecha_programada' => now(),
            'fecha_inicio' => now(),
            'observaciones' => $request->numero_sesion,
            'id_gestion' => 1,
            'id_tipo_sesion' => $request->id_tipo_sesion,
            'id_estado_sesion' => $idEnCurso,
        ], 'id_sesion');

        return response()->json(['mensaje' => "Sesión {$request->numero_sesion} creada (ID #{$id}).", 'id_sesion' => $id]);
    }

    public function crearOrdenDia(Request $request)
    {
        $request->validate(['id_sesion' => 'required|integer', 'titulo_punto' => 'required|string']);
        $orden = DB::table('orden_del_dia')->where('id_sesion', $request->id_sesion)->first();
        $idOrden = $orden ? $orden->id_orden_del_dia : DB::table('orden_del_dia')->insertGetId([
            'fecha_creacion' => now(),
            'observaciones' => 'Orden del día oficial',
            'id_sesion' => $request->id_sesion,
        ], 'id_orden_del_dia');

        $num = (DB::table('punto_orden_dia')->where('id_orden_del_dia', $idOrden)->max('numero') ?? 0) + 1;
        DB::table('punto_orden_dia')->insert([
            'numero' => $num,
            'titulo' => $request->titulo_punto,
            'descripcion' => $request->input('descripcion') ?: 'Punto agendado en el Orden del Día.',
            'fecha_registro' => now(),
            'id_orden_del_dia' => $idOrden,
            'id_estado_punto' => 2,
        ]);

        return response()->json(['mensaje' => "Orden del Día actualizada con el Punto #{$num}."]);
    }

    public function crearConvocatoria(Request $request)
    {
        $request->validate(['id_sesion' => 'required|integer', 'lugar' => 'required|string']);
        DB::table('convocatoria')->insert(['fecha_emision' => now(), 'observaciones' => $request->lugar, 'id_sesion' => $request->id_sesion]);
        return response()->json(['mensaje' => 'Convocatoria emitida y publicada (Regla MC-15).']);
    }

    public function registrarExcusa(Request $request)
    {
        $request->validate(['id_sesion' => 'required|integer', 'id_mandato_consejero' => 'required|integer', 'motivo' => 'required|string']);
        DB::table('excusa')->insert([
'motivo' => $request->motivo,
'fecha_presentacion' => now(),
'observaciones' => 'Pendiente',
'id_sesion' => $request->id_sesion,
'id_mandato' => $request->id_mandato_consejero,
'user_id' => 3,
]);
return response()->json(['mensaje' => 'Excusa registrada (Regla SES-12).']);
}
public function aprobarExcusa($id)
{
DB::table('excusa')->where('id_excusa', $id)->update(['observaciones' => 'Aprobada']);
return response()->json(['mensaje' => 'Excusa aprobada en sala.']);
}
public function habilitarSuplente(Request $request)
{
$request->validate(['id_sesion' => 'required|integer', 'id_mandato_titular' => 'required|integer', 'id_mandato_suplente' => 'required|integer']);
DB::table('habilitacion_suplente')->insert([
'fecha_habilitacion' => now(),
'motivo' => 'Habilitación en sala conforme a reglamento',
'id_sesion' => $request->id_sesion,
'id_mandato_titular' => $request->id_mandato_titular,
'id_mandato_suplente' => $request->id_mandato_suplente,
'user_id' => 3,
]);
return response()->json(['mensaje' => 'Suplente habilitado con derecho a voz y voto (SES-13).']);
}


 public function crearMiembro(Request $request)
     {
      return $this->crearMandato($request);
    }

      public function correspondencia()
    {
        $hrs = DB::table('hoja_de_ruta')
            ->join('estado_hr', 'hoja_de_ruta.id_estado_hr', '=', 'estado_hr.id_estado_hr')
            ->leftJoin('unidad', 'hoja_de_ruta.id_unidad_actual', '=', 'unidad.id_unidad')
            ->leftJoin('correspondencia', 'hoja_de_ruta.id_hoja_ruta', '=', 'correspondencia.id_hoja_ruta')
            ->leftJoin('contacto', 'correspondencia.id_contacto_remitente', '=', 'contacto.id_contacto')
            ->leftJoin('doc_vinculados', 'hoja_de_ruta.id_hoja_ruta', '=', 'doc_vinculados.id_hoja_ruta')
            ->leftJoin('version_documento', 'doc_vinculados.id_version_documento', '=', 'version_documento.id_version_documento')
            ->leftJoin('documento', 'version_documento.id_documento', '=', 'documento.id_documento')
            ->select(
                'hoja_de_ruta.id_hoja_ruta as id_hoja_de_ruta',
                'hoja_de_ruta.codigo as numero_hr',
                'hoja_de_ruta.asunto as referencia',
                'hoja_de_ruta.fecha_registro',
                'estado_hr.nombre as estado',
                DB::raw("COALESCE(unidad.nombre, 'Ventanilla Única FICCT') as unidad_actual"),
                DB::raw("COALESCE(contacto.nombre, 'Solicitante Externo') as remitente"),
                DB::raw("COALESCE(correspondencia.referencia, 'Normal') as tipo_peticion"),
                'version_documento.ruta_archivo as archivo_url',
                'documento.nombre as nombre_archivo'
            )
            ->orderByDesc('hoja_de_ruta.id_hoja_ruta')
            ->get();

        $movimientos = DB::table('movimiento_hr')
            ->join('hoja_de_ruta', 'movimiento_hr.id_hoja_ruta', '=', 'hoja_de_ruta.id_hoja_ruta')
            ->leftJoin('unidad as u_orig', 'movimiento_hr.id_unidad_origen', '=', 'u_orig.id_unidad')
            ->leftJoin('unidad as u_dest', 'movimiento_hr.id_unidad_destino', '=', 'u_dest.id_unidad')
            ->select(
                'movimiento_hr.id_movimiento_hr',
                'hoja_de_ruta.codigo as numero_hr',
                'movimiento_hr.tipo_movimiento',
                'movimiento_hr.fecha_envio',
                DB::raw("COALESCE(u_orig.nombre, 'Ventanilla Única') as origen"),
                DB::raw("COALESCE(u_dest.nombre, 'Comisión / Plenaria') as destino")
            )
            ->orderByDesc('movimiento_hr.id_movimiento_hr')
            ->limit(20)
            ->get();

        return response()->json([
            'hojas_ruta' => $hrs,
            'movimientos' => $movimientos,
        ]);
    }
    public function vetarResolucion($id)
    {
        $idVetada = DB::table('estado_vigencia')->where('nombre', 'ilike', '%Vetad%')->value('id_estado_vigencia')
            ?? DB::table('estado_vigencia')->insertGetId(['nombre' => 'Vetada (REV-08)'], 'id_estado_vigencia');

        DB::table('instrumento')->where('id_instrumento', $id)->update(['id_estado_vigencia' => $idVetada]);
        return response()->json(['mensaje' => 'Resolución vetada por el Decano (Regla REV-08).']);
    }
    public function resoluciones()
    {
        $decisiones = DB::table('decision_plenaria')
            ->leftJoin('punto_orden_dia', 'decision_plenaria.id_punto_orden_dia', '=', 'punto_orden_dia.id_punto_orden_dia')
            ->select(
                'decision_plenaria.id_decision_plenaria',
                'decision_plenaria.tipo as resultado',
                DB::raw("COALESCE(punto_orden_dia.titulo, decision_plenaria.descripcion, 'Decisión Plenaria') as punto_titulo")
            )
            ->orderByDesc('decision_plenaria.id_decision_plenaria')
            ->get();

        $instrumentos = DB::table('instrumento')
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
            ->orderByDesc('instrumento.id_instrumento')
            ->get();

        $sesiones = DB::table('sesion')
            ->select(
                'id_sesion',
                DB::raw("COALESCE(NULLIF(observaciones, ''), CONCAT('SO-', LPAD(numero::text, 3, '0'), '/2026')) as numero_sesion")
            )
            ->orderByDesc('id_sesion')
            ->get();

        $actas = DB::table('acta')
            ->join('sesion', 'acta.id_sesion', '=', 'sesion.id_sesion')
            ->leftJoin('estado_acta', 'acta.id_estado_acta', '=', 'estado_acta.id_estado_acta')
            ->select(
                'acta.id_acta',
                DB::raw("CONCAT('ACTA-', LPAD(acta.numero::text, 3, '0'), '/2026') as codigo"),
                DB::raw("COALESCE(NULLIF(sesion.observaciones, ''), CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026')) as numero_sesion"),
                'acta.observaciones as contenido',
                'acta.fecha_elaboracion',
                DB::raw("COALESCE(estado_acta.nombre, 'Borrador') as estado")
            )
            ->orderByDesc('acta.id_acta')
            ->get();

        return response()->json([
            'decisiones' => $decisiones,
            'instrumentos' => $instrumentos,
            'sesiones' => $sesiones,
            'actas' => $actas,
        ]);
    }
    public function emitirResolucion(Request $request)
    {
        $asunto = $request->input('titulo') ?? $request->input('asunto') ?? 'Resolución del Consejo Facultativo';
        $texto = $request->input('contenido') ?? $request->input('observaciones') ?? '';
        $num = (DB::table('instrumento')->max('numero') ?? 0) + 1;
        $idEmitida = DB::table('estado_emision')->where('nombre', 'Emitida')->value('id_estado_emision') ?? 1;
        $idVigente = DB::table('estado_vigencia')->where('nombre', 'Vigente')->value('id_estado_vigencia') ?? 1;
        $idDecision = $request->input('id_decision_plenaria') ?: DB::table('decision_plenaria')->max('id_decision_plenaria');

        DB::table('instrumento')->insert([
            'tipo' => $request->input('tipo', 'Resolución HCF'),
            'numero' => $num,
            'anio' => 2026,
            'fecha_preparacion' => now()->toDateString(),
            'fecha_emision' => now()->toDateString(),
            'asunto' => $asunto,
            'observaciones' => $texto,
            'id_decision_plenaria' => $idDecision,
            'id_estado_emision' => $idEmitida,
            'id_estado_vigencia' => $idVigente,
        ]);

        $codigo = 'RES-' . str_pad($num, 3, '0', STR_PAD_LEFT) . '/2026';
        return response()->json(['mensaje' => "{$codigo} emitida y publicada en la Gaceta Oficial."]);
    }
    public function crearInstrumento(Request $request)
    {
        return $this->emitirResolucion($request);
    }


    public function crearCorrespondencia(Request $request)
{
    return $this->registrarCorrespondencia($request);
}
    public function actualizarHr(Request $request, $id)
    {
        $request->validate(['referencia' => 'required|string', 'tipo_peticion' => 'required|string']);
        DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->update(['asunto' => $request->referencia]);
        DB::table('correspondencia')->where('id_hoja_ruta', $id)->update([
            'asunto' => $request->referencia,
            'referencia' => $request->tipo_peticion,
        ]);
        return response()->json(['mensaje' => 'Hoja de Ruta actualizada correctamente.']);
    }

    public function eliminarHr($id)
    {
        $estado = DB::table('hoja_de_ruta')
            ->join('estado_hr', 'hoja_de_ruta.id_estado_hr', '=', 'estado_hr.id_estado_hr')
            ->where('hoja_de_ruta.id_hoja_ruta', $id)
            ->value('estado_hr.nombre');

        if ($estado !== 'Recibida') {
            return response()->json(['mensaje' => 'Auditoría: Solo se pueden eliminar Hojas de Ruta en estado Recibida (sin derivar ni agendar).'], 422);
        }

        DB::table('doc_vinculados')->where('id_hoja_ruta', $id)->delete();
        DB::table('correspondencia')->where('id_hoja_ruta', $id)->delete();
        DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->delete();

        return response()->json(['mensaje' => 'Hoja de Ruta eliminada por error de ingreso.']);
    }

    public function registrarCorrespondencia(Request $request)
    {
        $request->validate([
            'remitente' => 'required|string',
            'referencia' => 'required|string',
            'archivo' => 'nullable|file|max:10240',
        ]);

        $idContacto = DB::table('contacto')->insertGetId(['nombre' => $request->remitente, 'es_institucion' => false], 'id_contacto');

        $num = (DB::table('hoja_de_ruta')->max('numero') ?? 0) + 1;
        $codigo = 'HR-' . str_pad($num, 4, '0', STR_PAD_LEFT) . '-2026';
        $idRecibida = DB::table('estado_hr')->where('nombre', 'Recibida')->value('id_estado_hr') ?? 1;

        $idHr = DB::table('hoja_de_ruta')->insertGetId([
            'codigo' => $codigo,
            'fecha_registro' => now(),
            'asunto' => $request->referencia,
            'es_principal' => true,
            'numero' => $num,
            'anio' => 2026,
            'id_estado_hr' => $idRecibida,
            'id_unidad_actual' => 4,
        ], 'id_hoja_ruta');

        DB::table('correspondencia')->insert([
            'es_entrante' => true,
            'numero' => $codigo,
            'fecha_documento' => now()->toDateString(),
            'fecha_registro' => now(),
            'asunto' => $request->referencia,
            'referencia' => $request->input('tipo_peticion') ?: 'Normal',
            'id_contacto_remitente' => $idContacto,
            'id_hoja_ruta' => $idHr,
            'user_id' => 3,
        ]);

                if ($request->hasFile('archivo')) {
            $file = $request->file('archivo');
            $path = $file->store('documentos', 'public');
            $idTipoDoc = DB::table('tipo_documento')->value('id_tipo_documento')
                ?? DB::table('tipo_documento')->insertGetId(['nombre' => 'Solicitud / Correspondencia', 'descripcion' => 'Documento ingresado por Ventanilla Única'], 'id_tipo_documento');

            $idDoc = DB::table('documento')->insertGetId([
                'nombre' => $file->getClientOriginalName(),
                'descripcion' => $request->referencia,
                'fecha_registro' => now(),
                'id_tipo_documento' => $idTipoDoc,
                'user_id' => 3,
            ], 'id_documento');

            $idVersion = DB::table('version_documento')->insertGetId([
                'numero_version' => 1,
                'nombre_archivo' => $file->getClientOriginalName(),
                'ruta_archivo' => '/storage/' . $path,
                'tipo_mime' => $file->getClientMimeType(),
                'tamano_bytes' => $file->getSize(),
                'hash_sha256' => hash_file('sha256', $file->getRealPath()),
                'fecha_registro' => now(),
                'observaciones' => 'Versión inicial recibida en Ventanilla Única',
                'id_documento' => $idDoc,
                'user_id' => 3,
            ], 'id_version_documento');

            DB::table('doc_vinculados')->insert([
                'fecha_vinculacion' => now(),
                'observaciones' => 'Documento adjunto en Ventanilla Única',
                'id_version_documento' => $idVersion,
                'id_hoja_ruta' => $idHr,
                'user_id' => 3,
            ]);
        }


        return response()->json(['mensaje' => "Ingreso registrado. {$codigo} generada."]);
    }

    public function derivarHr(Request $request, $id)
    {
        $idDerivada = DB::table('estado_hr')->where('nombre', 'Derivada')->value('id_estado_hr') ?? 2;
        DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->update([
            'id_unidad_actual' => $request->id_unidad_destino,
            'id_estado_hr' => $idDerivada,
        ]);

        DB::table('movimiento_hr')->insert([
            'tipo_movimiento' => 'Derivacion',
            'fecha_envio' => now(),
            'estado_movimiento' => 'Enviado',
            'id_hoja_ruta' => $id,
            'id_unidad_origen' => 4,
            'id_unidad_destino' => $request->id_unidad_destino,
            'user_id' => 3,
        ]);

        return response()->json(['mensaje' => 'Hoja de Ruta derivada correctamente.']);
    }

    public function agendarHrEnPlenaria($id)
    {
        $hr = DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->first();
        $orden = DB::table('orden_del_dia')->orderByDesc('id_orden_del_dia')->first();
        if (!$hr || !$orden) {
            return response()->json(['mensaje' => 'No existe Orden del Día activo para agendar.'], 422);
        }

        $num = (DB::table('punto_orden_dia')->where('id_orden_del_dia', $orden->id_orden_del_dia)->max('numero') ?? 0) + 1;
        $idPunto = DB::table('punto_orden_dia')->insertGetId([
            'numero' => $num,
            'titulo' => "[{$hr->codigo}] {$hr->asunto}",
            'descripcion' => 'Trámite agendado desde Ventanilla Única',
            'fecha_registro' => now(),
            'id_orden_del_dia' => $orden->id_orden_del_dia,
            'id_estado_punto' => 2,
        ], 'id_punto_orden_dia');

        DB::table('punto_hr')->insert(['id_punto_orden_dia' => $idPunto, 'id_hoja_ruta' => $id]);

        $idAgendada = DB::table('estado_hr')->where('nombre', 'Agendada')->value('id_estado_hr') ?? 3;
        DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->update(['id_estado_hr' => $idAgendada]);

        return response()->json(['mensaje' => 'Hoja de Ruta agendada en el Orden del Día.']);
    }

    public function derivarHrParalela(Request $request, $id)
    {
        $hr = DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->first();
        $num = (DB::table('hoja_de_ruta')->max('numero') ?? 0) + 1;
        $codigo = $hr->codigo . '-P' . $num;

        DB::table('hoja_de_ruta')->insert([
            'codigo' => $codigo,
            'fecha_registro' => now(),
            'asunto' => "[Paralela] {$hr->asunto}",
            'es_principal' => false,
            'numero' => $num,
            'anio' => 2026,
            'id_hoja_ruta_padre' => $id,
            'id_estado_hr' => 2,
            'id_unidad_actual' => $request->id_unidad_destino ?? 3,
        ]);

        return response()->json(['mensaje' => "Derivación paralela {$codigo} generada (Regla HR-09)."]);
    }

    public function consolidarHr(Request $request, $id)
    {
        $idConcluida = DB::table('estado_hr')->where('nombre', 'Concluida')->value('id_estado_hr') ?? 4;
        DB::table('hoja_de_ruta')->where('id_hoja_ruta', $id)->update(['id_estado_hr' => $idConcluida]);
        return response()->json(['mensaje' => 'Hojas de ruta paralelas consolidadas (Regla HR-09).']);
    }

    public function instrumentosYActas()
    {
        $decisiones = DB::table('decision_plenaria')
            ->select('id_decision_plenaria', 'descripcion as resumen_acuerdo', 'tipo as resultado')
            ->orderByDesc('id_decision_plenaria')
            ->get();

        $instrumentos = DB::table('instrumento')
            ->join('estado_emision', 'instrumento.id_estado_emision', '=', 'estado_emision.id_estado_emision')
            ->leftJoin('estado_vigencia', 'instrumento.id_estado_vigencia', '=', 'estado_vigencia.id_estado_vigencia')
            ->select(
                'instrumento.id_instrumento',
                DB::raw("CONCAT(UPPER(SUBSTRING(instrumento.tipo, 1, 3)), '-', LPAD(instrumento.numero::text, 3, '0'), '-', instrumento.anio) as codigo"),
                'instrumento.tipo',
                'instrumento.asunto as titulo',
                DB::raw("COALESCE(instrumento.observaciones, instrumento.asunto) as contenido"),
                'estado_emision.nombre as estado',
                DB::raw("COALESCE(estado_vigencia.nombre, 'Vigente') as vigencia"),
                'instrumento.fecha_emision'
            )
            ->orderByDesc('instrumento.id_instrumento')
            ->get();

        $actas = DB::table('acta')
            ->join('sesion', 'acta.id_sesion', '=', 'sesion.id_sesion')
            ->join('estado_acta', 'acta.id_estado_acta', '=', 'estado_acta.id_estado_acta')
            ->select(
                'acta.id_acta',
                DB::raw("CONCAT('ACTA-', LPAD(COALESCE(acta.numero, acta.id_acta)::text, 3, '0'), '-2026') as codigo"),
                DB::raw("COALESCE(acta.observaciones, 'Acta de Sesión Plenaria') as contenido"),
                'estado_acta.nombre as estado',
                DB::raw("CONCAT('SO-', LPAD(sesion.numero::text, 3, '0'), '/2026') as numero_sesion")
            )
            ->orderByDesc('acta.id_acta')
            ->get();

        $sesiones = DB::table('sesion')
            ->select('id_sesion', DB::raw("CONCAT('SO-', LPAD(numero::text, 3, '0'), '/2026') as numero_sesion"))
            ->orderByDesc('id_sesion')
            ->get();

        return response()->json([
            'decisiones' => $decisiones,
            'instrumentos' => $instrumentos,
            'actas' => $actas,
            'sesiones' => $sesiones,
        ]);
    }

    public function emitirInstrumento(Request $request)
    {
        $request->validate(['tipo' => 'required|string', 'titulo' => 'required|string']);
        $decision = $request->id_decision_plenaria
            ? DB::table('decision_plenaria')->where('id_decision_plenaria', $request->id_decision_plenaria)->first()
            : DB::table('decision_plenaria')->orderByDesc('id_decision_plenaria')->first();

        if (!$decision) {
            return response()->json(['mensaje' => 'Debe cerrar al menos una votación para generar una Decisión Plenaria antes de emitir instrumento.'], 422);
        }

        $num = (DB::table('instrumento')->where('tipo', $request->tipo)->where('anio', 2026)->max('numero') ?? 0) + 1;
        $idEmitida = DB::table('estado_emision')->where('nombre', 'Emitida')->value('id_estado_emision') ?? 2;
        $idVigente = DB::table('estado_vigencia')->where('nombre', 'Vigente')->value('id_estado_vigencia') ?? 1;

        DB::table('instrumento')->insert([
            'tipo' => $request->tipo,
            'numero' => $num,
            'anio' => 2026,
            'fecha_preparacion' => now(),
            'fecha_emision' => now(),
            'asunto' => $request->titulo,
            'observaciones' => $request->input('contenido') ?: $request->titulo,
            'id_decision_plenaria' => $decision->id_decision_plenaria,
            'id_estado_emision' => $idEmitida,
            'id_estado_vigencia' => $idVigente,
        ]);

        return response()->json(['mensaje' => 'Instrumento emitido y publicado en Gaceta Oficial (AD-72 A).']);
    }

    public function dejarSinEfecto($id)
    {
        $idSinEfecto = DB::table('estado_vigencia')->where('nombre', 'Sin efecto')->value('id_estado_vigencia') ?? 2;
        DB::table('instrumento')->where('id_instrumento', $id)->update(['id_estado_vigencia' => $idSinEfecto]);
return response()->json(['mensaje' => 'Instrumento marcado Sin efecto (Regla INS-08).']);
}
    public function guardarActa(Request $request)
    {
        $idSesion = $request->input('id_sesion') ?? DB::table('sesion')->max('id_sesion');
        $texto = $request->input('contenido')
            ?? $request->input('resumen')
            ?? $request->input('sintesis')
            ?? $request->input('observaciones')
            ?? 'Acta de sesión plenaria registrada.';

        $num = (DB::table('acta')->max('numero') ?? 0) + 1;
        $idBorrador = DB::table('estado_acta')->where('nombre', 'Borrador')->value('id_estado_acta') ?? 1;

        DB::table('acta')->insert([
            'numero' => $num,
            'fecha_elaboracion' => now(),
            'observaciones' => $texto,
            'id_sesion' => $idSesion,
            'id_estado_acta' => $idBorrador,
        ]);

        return response()->json(['mensaje' => "Acta N° {$num}/2026 guardada en estado Borrador."]);
    }


public function aprobarActa($id)
    {
        $idAprobada = DB::table('estado_acta')->where('nombre', 'Aprobada')->value('id_estado_acta') ?? 2;
        DB::table('acta')->where('id_acta', $id)->update([
            'id_estado_acta' => $idAprobada,
            'fecha_aprobacion' => now(),
        ]);
        return response()->json(['mensaje' => 'Acta aprobada por el Consejo y publicada en Gaceta Oficial.']);
    }
public function crearActa(Request $request)
{
    return $this->guardarActa($request);
}
public function subirActa(Request $request)
{
    return $this->guardarActa($request);
}


public function vetarInstrumento($id)
{
    return $this->vetarResolucion($id);
}


public function finalizarSesion($id)
{
$idFinalizada = DB::table('estado_sesion')->where('nombre', 'Finalizada')->value('id_estado_sesion') ?? 3;
DB::table('sesion')->where('id_sesion', $id)->update([
'id_estado_sesion' => $idFinalizada,
'fecha_fin' => now(),
]);
return response()->json(['mensaje' => 'Sesión finalizada y cerrada (Regla REV-08).']);
}
public function reportesYBitacora()
{
return response()->json([
'kpis' => [
'sesiones_totales' => DB::table('sesion')->count(),
'instrumentos_emitidos' => DB::table('instrumento')->count(),
'actas_aprobadas' => DB::table('acta')->where('id_estado_acta', 2)->count(),
'hojas_ruta_activas' => DB::table('hoja_de_ruta')->count(),
'mandatos_vigentes' => DB::table('mandato_consejero')->where('id_estado_mandato', 1)->count(),
],
'votos_por_tipo' => DB::table('tipo_voto')
->leftJoin('detalle_voto', 'tipo_voto.id_tipo_voto', '=', 'detalle_voto.id_tipo_voto')
->groupBy('tipo_voto.id_tipo_voto', 'tipo_voto.nombre')
->select('tipo_voto.nombre', DB::raw('COUNT(detalle_voto.id_detalle_voto) as total'))
->get(),
'bitacora' => DB::table('bitacora')
->leftJoin('users', 'bitacora.user_id', '=', 'users.id')
->select(
'bitacora.id_bitacora',
'bitacora.accion',
'bitacora.entidad as tabla_afectada',
'bitacora.fecha_hora',
'users.name as nombre_usuario'
)
->orderByDesc('bitacora.id_bitacora')
->limit(30)
->get(),
]);
}

    public function gaceta(Request $request)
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

        return response()->json([
            'instrumentos' => $instrumentosQuery->get(),
            'actas' => $actas,
        ]);
    }
}