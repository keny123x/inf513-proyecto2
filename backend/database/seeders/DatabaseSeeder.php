<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $idUnidadDec = DB::table('unidad')->insertGetId(
            ['nombre' => 'Decanato FICCT', 'sigla' => 'DEC'], 'id_unidad'
        );
        $idUnidadSec = DB::table('unidad')->insertGetId(
            ['nombre' => 'Secretaría General', 'sigla' => 'SEC-CF'], 'id_unidad'
        );
        $idUnidadCom = DB::table('unidad')->insertGetId(
            ['nombre' => 'Comisión Académica', 'sigla' => 'COM-ACA'], 'id_unidad'
        );

        $idRolAdmin = DB::table('rol')->insertGetId(
            ['nombre' => 'Administrador', 'descripcion' => 'Gestión técnica'], 'id_rol'
        );
        $idRolPres = DB::table('rol')->insertGetId(
            ['nombre' => 'Presidente', 'descripcion' => 'Presidencia'], 'id_rol'
        );
        $idRolSec = DB::table('rol')->insertGetId(
            ['nombre' => 'Secretario', 'descripcion' => 'Secretaría operativa'], 'id_rol'
        );
        $idRolCons = DB::table('rol')->insertGetId(
            ['nombre' => 'Consejero', 'descripcion' => 'Miembro habilitado'], 'id_rol'
        );

        $clave = Hash::make('12345678');

        $pAdmin = DB::table('persona')->insertGetId(
            ['ci' => '1000001', 'nombre' => 'Carlos', 'apellido' => 'Mendoza', 'correo' => 'admin@ficct.edu.bo'], 'id_persona'
        );
        $pPres = DB::table('persona')->insertGetId(
            ['ci' => '2000002', 'nombre' => 'Ing. Roberto', 'apellido' => 'Vargas', 'correo' => 'presidente@ficct.edu.bo'], 'id_persona'
        );
        $pSec = DB::table('persona')->insertGetId(
            ['ci' => '3000003', 'nombre' => 'Lic. Laura', 'apellido' => 'Salazar', 'correo' => 'secretario@ficct.edu.bo'], 'id_persona'
        );
        $pCons1 = DB::table('persona')->insertGetId(
            ['ci' => '4000004', 'nombre' => 'Ing. Mario', 'apellido' => 'Céspedes', 'correo' => 'docente1@ficct.edu.bo'], 'id_persona'
        );
        $pCons2 = DB::table('persona')->insertGetId(
            ['ci' => '5000005', 'nombre' => 'Univ. Sofía', 'apellido' => 'Rojas', 'correo' => 'estudiante1@ficct.edu.bo'], 'id_persona'
        );
        $pCons3 = DB::table('persona')->insertGetId(
            ['ci' => '6000006', 'nombre' => 'Univ. Diego', 'apellido' => 'Paredes', 'correo' => 'estudiante2@ficct.edu.bo'], 'id_persona'
        );

        $uAdmin = DB::table('usuario')->insertGetId(
            ['id_persona' => $pAdmin, 'nombre_usuario' => 'admin', 'correo' => 'admin@ficct.edu.bo', 'contrasena' => $clave], 'id_usuario'
        );
        $uPres = DB::table('usuario')->insertGetId(
            ['id_persona' => $pPres, 'nombre_usuario' => 'presidente', 'correo' => 'presidente@ficct.edu.bo', 'contrasena' => $clave], 'id_usuario'
        );
        $uSec = DB::table('usuario')->insertGetId(
            ['id_persona' => $pSec, 'nombre_usuario' => 'secretario', 'correo' => 'secretario@ficct.edu.bo', 'contrasena' => $clave], 'id_usuario'
        );
        $uCons1 = DB::table('usuario')->insertGetId(
            ['id_persona' => $pCons1, 'nombre_usuario' => 'consejero1', 'correo' => 'docente1@ficct.edu.bo', 'contrasena' => $clave], 'id_usuario'
        );
        $uCons2 = DB::table('usuario')->insertGetId(
            ['id_persona' => $pCons2, 'nombre_usuario' => 'consejero2', 'correo' => 'estudiante1@ficct.edu.bo', 'contrasena' => $clave], 'id_usuario'
        );

        DB::table('asignacion_rol')->insert([
            ['id_usuario' => $uAdmin, 'id_rol' => $idRolAdmin, 'id_unidad' => null, 'fecha_inicio' => '2026-01-01'],
            ['id_usuario' => $uPres, 'id_rol' => $idRolPres, 'id_unidad' => $idUnidadDec, 'fecha_inicio' => '2026-01-01'],
            ['id_usuario' => $uSec, 'id_rol' => $idRolSec, 'id_unidad' => $idUnidadSec, 'fecha_inicio' => '2026-01-01'],
            ['id_usuario' => $uCons1, 'id_rol' => $idRolCons, 'id_unidad' => $idUnidadCom, 'fecha_inicio' => '2026-01-01'],
            ['id_usuario' => $uCons2, 'id_rol' => $idRolCons, 'id_unidad' => $idUnidadCom, 'fecha_inicio' => '2026-01-01'],
        ]);

        DB::table('permiso_menu')->insert([
            ['id_rol' => $idRolAdmin, 'titulo' => 'Usuarios y Roles (CU1)', 'ruta_vista' => '/usuarios', 'icono' => 'Users', 'grupo_cu' => 'CU1', 'orden' => 1],
            ['id_rol' => $idRolAdmin, 'titulo' => 'Bitácora Auditoría (CU7)', 'ruta_vista' => '/auditoria', 'icono' => 'ShieldAlert', 'grupo_cu' => 'CU7', 'orden' => 2],
            ['id_rol' => $idRolSec, 'titulo' => 'Miembros y Quórum (CU2)', 'ruta_vista' => '/miembros', 'icono' => 'UserCheck', 'grupo_cu' => 'CU2', 'orden' => 1],
            ['id_rol' => $idRolSec, 'titulo' => 'Convocatorias y Suplentes (CU3)', 'ruta_vista' => '/convocatorias', 'icono' => 'Calendar', 'grupo_cu' => 'CU3', 'orden' => 2],
            ['id_rol' => $idRolSec, 'titulo' => 'Correspondencia y HR (CU4)', 'ruta_vista' => '/correspondencia', 'icono' => 'FolderKanban', 'grupo_cu' => 'CU4', 'orden' => 3],
            ['id_rol' => $idRolSec, 'titulo' => 'Asistencia y Votaciones (CU5)', 'ruta_vista' => '/votaciones', 'icono' => 'Vote', 'grupo_cu' => 'CU5', 'orden' => 4],
            ['id_rol' => $idRolSec, 'titulo' => 'Resoluciones y Actas (CU6)', 'ruta_vista' => '/resoluciones', 'icono' => 'FileCheck', 'grupo_cu' => 'CU6', 'orden' => 5],
            ['id_rol' => $idRolSec, 'titulo' => 'Gaceta y Fiscalización (CU7)', 'ruta_vista' => '/gaceta', 'icono' => 'BookOpen', 'grupo_cu' => 'CU7', 'orden' => 6],
            ['id_rol' => $idRolSec, 'titulo' => 'Reportes y Estadísticas (CU8)', 'ruta_vista' => '/reportes', 'icono' => 'BarChart3', 'grupo_cu' => 'CU8', 'orden' => 7],
            ['id_rol' => $idRolPres, 'titulo' => 'Convocatorias (CU3)', 'ruta_vista' => '/convocatorias', 'icono' => 'Calendar', 'grupo_cu' => 'CU3', 'orden' => 1],
            ['id_rol' => $idRolPres, 'titulo' => 'Sala de Votaciones (CU5)', 'ruta_vista' => '/votaciones', 'icono' => 'Vote', 'grupo_cu' => 'CU5', 'orden' => 2],
            ['id_rol' => $idRolPres, 'titulo' => 'Resoluciones y Veto (CU6)', 'ruta_vista' => '/resoluciones', 'icono' => 'FileCheck', 'grupo_cu' => 'CU6', 'orden' => 3],
            ['id_rol' => $idRolPres, 'titulo' => 'Reportes y Estadísticas (CU8)', 'ruta_vista' => '/reportes', 'icono' => 'BarChart3', 'grupo_cu' => 'CU8', 'orden' => 4],
            ['id_rol' => $idRolCons, 'titulo' => 'Convocatorias y Excusas (CU3)', 'ruta_vista' => '/convocatorias', 'icono' => 'Calendar', 'grupo_cu' => 'CU3', 'orden' => 1],
            ['id_rol' => $idRolCons, 'titulo' => 'Orden del Día y Docs (CU4)', 'ruta_vista' => '/correspondencia', 'icono' => 'FolderKanban', 'grupo_cu' => 'CU4', 'orden' => 2],
            ['id_rol' => $idRolCons, 'titulo' => 'Asistencia y Votación (CU5)', 'ruta_vista' => '/votaciones', 'icono' => 'Vote', 'grupo_cu' => 'CU5', 'orden' => 3],
            ['id_rol' => $idRolCons, 'titulo' => 'Gaceta y Fiscalización (CU7)', 'ruta_vista' => '/gaceta', 'icono' => 'BookOpen', 'grupo_cu' => 'CU7', 'orden' => 4],
        ]);
            $idGestion = DB::table('gestion')->insertGetId(
            ['anio' => 2026, 'periodo' => '2026-2028', 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2028-12-31', 'activa' => true], 'id_gestion'
        );

        $mPres = DB::table('mandato_consejero')->insertGetId(
            ['id_persona' => $pPres, 'id_gestion' => $idGestion, 'condicion' => 'Titular', 'estamento' => 'Docente', 'estado' => 'Vigente'], 'id_mandato_consejero'
        );
        $mCons1 = DB::table('mandato_consejero')->insertGetId(
            ['id_persona' => $pCons1, 'id_gestion' => $idGestion, 'condicion' => 'Titular', 'estamento' => 'Docente', 'estado' => 'Vigente'], 'id_mandato_consejero'
        );
        $mCons2 = DB::table('mandato_consejero')->insertGetId(
            ['id_persona' => $pCons2, 'id_gestion' => $idGestion, 'condicion' => 'Titular', 'estamento' => 'Estudiante', 'estado' => 'Vigente'], 'id_mandato_consejero'
        );
        $mCons3 = DB::table('mandato_consejero')->insertGetId(
            ['id_persona' => $pCons3, 'id_gestion' => $idGestion, 'condicion' => 'Titular', 'estamento' => 'Estudiante', 'estado' => 'Vigente'], 'id_mandato_consejero'
        );

        $cPres = DB::table('cargo')->insertGetId(['nombre' => 'Presidente'], 'id_cargo');
        DB::table('miembro_directiva')->insert([
            'id_mandato_consejero' => $mPres, 'id_cargo' => $cPres, 'id_gestion' => $idGestion, 'fecha_inicio' => '2026-01-01', 'activo' => true
        ]);

        $idTipoSes = DB::table('tipo_sesion')->insertGetId(['nombre' => 'Ordinaria'], 'id_tipo_sesion');
        $idSesion = DB::table('sesion')->insertGetId([
            'numero_sesion' => 'SO-014/2026', 'id_gestion' => $idGestion, 'id_tipo_sesion' => $idTipoSes,
            'fecha_hora_inicio' => now()->subHour(), 'quorum_requerido' => 3, 'estado' => 'En curso'
        ], 'id_sesion');

        DB::table('convocatoria')->insert([
            'id_sesion' => $idSesion, 'codigo' => 'CONV-014-2026', 'fecha_emision' => now()->subDays(3)->toDateString(),
            'lugar' => 'Salón Auditorio FICCT', 'aprobada_presidente' => true, 'estado' => 'Publicada'
        ]);

        $idCorr = DB::table('correspondencia')->insertGetId([
            'codigo_registro' => 'ENT-2026-089', 'tipo' => 'Entrada', 'remitente' => 'Dirección Carrera Informática',
            'referencia' => 'Calendario de Defensas de Grado II-2026', 'detalle' => 'Solicitud de homologación.',
            'es_urgente' => true, 'cant_hojas' => 5, 'id_usuario' => $uSec, 'fecha_recepcion' => now()->subDays(4)
        ], 'id_correspondencia');

        $idHr = DB::table('hoja_de_ruta')->insertGetId([
            'numero_hr' => 'HR-2026-0089', 'id_correspondencia' => $idCorr, 'id_unidad_actual' => $idUnidadSec,
            'tipo_peticion' => 'Normal', 'estado' => 'Para plenaria'
        ], 'id_hoja_de_ruta');

        $idOrden = DB::table('orden_del_dia')->insertGetId([
            'id_sesion' => $idSesion, 'observaciones' => 'Sesión ordinaria mensual', 'publicado' => true
        ], 'id_orden_del_dia');

        $idPunto1 = DB::table('punto_orden_dia')->insertGetId([
            'id_orden_del_dia' => $idOrden, 'numero_punto' => 1, 'titulo' => 'Aprobación Calendario Defensas II-2026',
            'descripcion' => 'Tratamiento de HR-2026-0089.', 'estado' => 'En debate'
        ], 'id_punto_orden_dia');

        DB::table('punto_hr')->insert(['id_punto_orden_dia' => $idPunto1, 'id_hoja_de_ruta' => $idHr]);

        DB::table('asistencia')->insert([
            ['id_sesion' => $idSesion, 'id_mandato_consejero' => $mPres, 'marca_biometrica' => 'BIO-PRES-001', 'hora_registro' => now()->subMinutes(55), 'estado' => 'Presente'],
            ['id_sesion' => $idSesion, 'id_mandato_consejero' => $mCons1, 'marca_biometrica' => 'BIO-DOC-002', 'hora_registro' => now()->subMinutes(52), 'estado' => 'Presente'],
            ['id_sesion' => $idSesion, 'id_mandato_consejero' => $mCons2, 'marca_biometrica' => 'BIO-EST-003', 'hora_registro' => now()->subMinutes(50), 'estado' => 'Presente'],
        ]);

        $idTipoVotNom = DB::table('tipo_votacion')->insertGetId(['nombre' => 'Nominal'], 'id_tipo_votacion');
        DB::table('tipo_votacion')->insert(['nombre' => 'Secreta']);
        DB::table('tipo_votacion')->insert(['nombre' => 'Por signo']);

        $idVotoFavor = DB::table('tipo_voto')->insertGetId(['nombre' => 'A favor'], 'id_tipo_voto');
        DB::table('tipo_voto')->insert(['nombre' => 'En contra']);
        DB::table('tipo_voto')->insert(['nombre' => 'Abstencion']);
        DB::table('tipo_voto')->insert(['nombre' => 'Blanco']);

        $idVotacion = DB::table('votacion')->insertGetId([
            'id_punto_orden_dia' => $idPunto1, 'id_tipo_votacion' => $idTipoVotNom, 'estado' => 'Abierta', 'fecha_hora_inicio' => now()->subMinutes(10)
        ], 'id_votacion');

        DB::table('detalle_voto')->insert([
            ['id_votacion' => $idVotacion, 'id_tipo_voto' => $idVotoFavor, 'id_mandato_consejero' => $mPres, 'hora_voto' => now()->subMinutes(8)],
            ['id_votacion' => $idVotacion, 'id_tipo_voto' => $idVotoFavor, 'id_mandato_consejero' => $mCons1, 'hora_voto' => now()->subMinutes(6)],
        ]);

        $idDecision = DB::table('decision_plenaria')->insertGetId([
            'id_sesion' => $idSesion, 'id_punto_orden_dia' => $idPunto1,
            'resumen_acuerdo' => 'Se aprueba el Reglamento Interno de Auxiliatura de Docencia.',
            'resultado' => 'Aprobado', 'fecha_hora' => now()->subDays(15)
        ], 'id_decision_plenaria');

        $idDoc = DB::table('documento')->insertGetId([
            'titulo' => 'Resolución Facultativa N° 012/2026', 'tipo_documento' => 'Resolucion', 'es_publico' => true
        ], 'id_documento');

        DB::table('version_documento')->insert([
            'id_documento' => $idDoc, 'id_usuario' => $uSec, 'numero_version' => 1, 'ruta_archivo' => 'gaceta/resolucion_012_2026.pdf', 'fecha_subida' => now()->subDays(14)
        ]);

        DB::table('instrumento')->insert([
            'tipo' => 'Resolucion', 'numero_anual' => 12, 'gestion_anio' => 2026,
            'titulo' => 'Reglamento Interno de Auxiliatura de Docencia FICCT',
            'contenido' => 'EL HONORABLE CONSEJO FACULTATIVO DE LA FICCT RESUELVE: Artículo Primero.- Aprobar el Reglamento...',
            'estado' => 'Vigente', 'id_decision_origen' => $idDecision, 'id_documento_definitivo' => $idDoc,
            'publicado_gaceta' => true, 'fecha_publicacion' => now()->subDays(14)
        ]);

        DB::table('contador_visita')->insert([
            ['ruta' => '/', 'titulo_pagina' => 'Inicio / Gaceta Pública', 'visitas' => 45],
            ['ruta' => '/votaciones', 'titulo_pagina' => 'Asistencia y Votaciones (CU5)', 'visitas' => 32],
            ['ruta' => '/gaceta', 'titulo_pagina' => 'Gaceta Oficial y Fiscalización (CU7)', 'visitas' => 68],
            ['ruta' => '/reportes', 'titulo_pagina' => 'Reportes y Estadísticas (CU8)', 'visitas' => 21],
        ]);

        DB::table('bitacora')->insert([
            ['id_usuario' => $uSec, 'accion' => 'Inicio de sesión', 'modulo' => 'Autenticación', 'detalle' => 'Acceso exitoso', 'direccion_ip' => '127.0.0.1'],
            ['id_usuario' => $uSec, 'accion' => 'Publicación en Gaceta', 'modulo' => 'CU7 - Gaceta', 'detalle' => 'Resolución N° 012/2026', 'direccion_ip' => '127.0.0.1'],
        ]);
    }
}
