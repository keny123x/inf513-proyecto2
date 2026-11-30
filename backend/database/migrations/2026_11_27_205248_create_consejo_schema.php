<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persona', function (Blueprint $table) {
            $table->id('id_persona');
            $table->string('ci', 20)->unique();
            $table->string('nombre', 100);
            $table->string('apellido', 100);
            $table->string('correo', 120)->nullable();
            $table->string('telefono', 25)->nullable();
            $table->timestamp('fecha_creacion')->useCurrent();
            $table->timestamp('fecha_actualizacion')->useCurrent();
        });

        Schema::create('unidad', function (Blueprint $table) {
            $table->id('id_unidad');
            $table->string('nombre', 120);
            $table->string('sigla', 20)->unique();
            $table->string('estado', 20)->default('Activa');
            $table->timestamp('fecha_creacion')->useCurrent();
        });

        Schema::create('rol', function (Blueprint $table) {
            $table->id('id_rol');
            $table->string('nombre', 50)->unique();
            $table->string('descripcion', 200)->nullable();
            $table->timestamp('fecha_creacion')->useCurrent();
        });

        Schema::create('usuario', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->foreignId('id_persona')->constrained('persona', 'id_persona')->onDelete('cascade');
            $table->string('nombre_usuario', 60)->unique();
            $table->string('correo', 120)->unique();
            $table->string('contrasena');
            $table->string('tema_preferido', 20)->default('adultos');
            $table->boolean('modo_oscuro')->default(false);
            $table->string('estado', 20)->default('Activo');
            $table->string('token_recordar', 100)->nullable();
            $table->timestamp('fecha_creacion')->useCurrent();
            $table->timestamp('fecha_actualizacion')->useCurrent();
        });

        Schema::create('asignacion_rol', function (Blueprint $table) {
            $table->id('id_asignacion_rol');
            $table->foreignId('id_usuario')->constrained('usuario', 'id_usuario')->onDelete('cascade');
            $table->foreignId('id_rol')->constrained('rol', 'id_rol')->onDelete('cascade');
            $table->foreignId('id_unidad')->nullable()->constrained('unidad', 'id_unidad')->nullOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamp('fecha_creacion')->useCurrent();
        });

        Schema::create('permiso_menu', function (Blueprint $table) {
            $table->id('id_permiso_menu');
            $table->foreignId('id_rol')->constrained('rol', 'id_rol')->onDelete('cascade');
            $table->string('titulo', 100);
            $table->string('ruta_vista', 100);
            $table->string('icono', 50)->default('Panel');
            $table->string('grupo_cu', 20);
            $table->integer('orden')->default(1);
        });

        Schema::create('gestion', function (Blueprint $table) {
            $table->id('id_gestion');
            $table->integer('anio');
            $table->string('periodo', 30);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('activa')->default(true);
        });

        Schema::create('mandato_consejero', function (Blueprint $table) {
            $table->id('id_mandato_consejero');
            $table->foreignId('id_persona')->constrained('persona', 'id_persona')->onDelete('cascade');
            $table->foreignId('id_gestion')->constrained('gestion', 'id_gestion')->onDelete('cascade');
            $table->string('condicion', 20);
            $table->string('estamento', 20);
            $table->integer('contador_faltas')->default(0);
            $table->string('estado', 20)->default('Vigente');
        });

        Schema::create('cargo', function (Blueprint $table) {
            $table->id('id_cargo');
            $table->string('nombre', 60);
        });

        Schema::create('miembro_directiva', function (Blueprint $table) {
            $table->id('id_miembro_directiva');
            $table->foreignId('id_mandato_consejero')->constrained('mandato_consejero', 'id_mandato_consejero')->onDelete('cascade');
            $table->foreignId('id_cargo')->constrained('cargo', 'id_cargo')->onDelete('cascade');
            $table->foreignId('id_gestion')->constrained('gestion', 'id_gestion')->onDelete('cascade');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('comision', function (Blueprint $table) {
            $table->id('id_comision');
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->foreignId('id_unidad')->nullable()->constrained('unidad', 'id_unidad')->nullOnDelete();
        });

        Schema::create('miembro_comision', function (Blueprint $table) {
            $table->id('id_miembro_comision');
            $table->foreignId('id_comision')->constrained('comision', 'id_comision')->onDelete('cascade');
            $table->foreignId('id_mandato_consejero')->constrained('mandato_consejero', 'id_mandato_consejero')->onDelete('cascade');
            $table->string('cargo_comision', 50)->default('Vocal');
            $table->date('fecha_designacion');
        });

        Schema::create('tipo_sesion', function (Blueprint $table) {
            $table->id('id_tipo_sesion');
            $table->string('nombre', 50);
        });

        Schema::create('sesion', function (Blueprint $table) {
            $table->id('id_sesion');
            $table->string('numero_sesion', 40)->unique();
            $table->foreignId('id_gestion')->constrained('gestion', 'id_gestion');
            $table->foreignId('id_tipo_sesion')->constrained('tipo_sesion', 'id_tipo_sesion');
            $table->timestamp('fecha_hora_inicio');
            $table->timestamp('fecha_hora_fin')->nullable();
            $table->integer('quorum_requerido')->default(4);
            $table->string('estado', 25)->default('Programada');
        });

        Schema::create('convocatoria', function (Blueprint $table) {
            $table->id('id_convocatoria');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->string('codigo', 40)->unique();
            $table->date('fecha_emision');
            $table->string('lugar', 120)->default('Salón de Actos FICCT');
            $table->boolean('aprobada_presidente')->default(false);
            $table->string('estado', 25)->default('Borrador');
        });

        Schema::create('excusa', function (Blueprint $table) {
            $table->id('id_excusa');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->foreignId('id_mandato_consejero')->constrained('mandato_consejero', 'id_mandato_consejero')->onDelete('cascade');
            $table->text('motivo');
            $table->string('documento_respaldo', 255)->nullable();
            $table->string('estado', 25)->default('Pendiente');
        });

        Schema::create('habilitacion_suplente', function (Blueprint $table) {
            $table->id('id_habilitacion_suplente');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->foreignId('id_excusa')->nullable()->constrained('excusa', 'id_excusa')->nullOnDelete();
            $table->foreignId('id_mandato_titular')->constrained('mandato_consejero', 'id_mandato_consejero');
            $table->foreignId('id_mandato_suplente')->constrained('mandato_consejero', 'id_mandato_consejero');
            $table->timestamp('fecha_habilitacion');
            $table->boolean('activo')->default(true);
        });

        Schema::create('correspondencia', function (Blueprint $table) {
            $table->id('id_correspondencia');
            $table->string('codigo_registro', 40)->unique();
            $table->string('tipo', 20)->default('Entrada');
            $table->string('remitente', 150);
            $table->string('referencia', 255);
            $table->text('detalle')->nullable();
            $table->boolean('es_urgente')->default(false);
            $table->integer('cant_hojas')->default(1);
            $table->foreignId('id_usuario')->constrained('usuario', 'id_usuario');
            $table->timestamp('fecha_recepcion');
        });

        Schema::create('hoja_de_ruta', function (Blueprint $table) {
            $table->id('id_hoja_de_ruta');
            $table->string('numero_hr', 40)->unique();
            $table->foreignId('id_correspondencia')->constrained('correspondencia', 'id_correspondencia')->onDelete('cascade');
            $table->foreignId('id_hr_padre')->nullable()->constrained('hoja_de_ruta', 'id_hoja_de_ruta')->nullOnDelete();
            $table->foreignId('id_unidad_actual')->constrained('unidad', 'id_unidad');
            $table->string('tipo_peticion', 20)->default('Normal');
            $table->string('estado', 30)->default('En tramite');
        });
        Schema::create('movimiento_hr', function (Blueprint $table) {
            $table->id('id_movimiento_hr');
            $table->foreignId('id_hoja_de_ruta')->constrained('hoja_de_ruta', 'id_hoja_de_ruta')->onDelete('cascade');
            $table->foreignId('id_unidad_origen')->constrained('unidad', 'id_unidad');
            $table->foreignId('id_unidad_destino')->constrained('unidad', 'id_unidad');
            $table->foreignId('id_usuario_inicia')->constrained('usuario', 'id_usuario');
            $table->foreignId('id_usuario_recibe')->nullable()->constrained('usuario', 'id_usuario')->nullOnDelete();
            $table->string('estado', 25)->default('Enviado');
            $table->timestamp('fecha_hora');
        });

        Schema::create('observacion_hr', function (Blueprint $table) {
            $table->id('id_observacion_hr');
            $table->foreignId('id_movimiento_hr')->constrained('movimiento_hr', 'id_movimiento_hr')->onDelete('cascade');
            $table->foreignId('id_usuario')->constrained('usuario', 'id_usuario');
            $table->text('comentario');
            $table->timestamp('fecha_hora');
        });

        Schema::create('orden_del_dia', function (Blueprint $table) {
            $table->id('id_orden_del_dia');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->text('observaciones')->nullable();
            $table->boolean('publicado')->default(false);
        });

        Schema::create('punto_orden_dia', function (Blueprint $table) {
            $table->id('id_punto_orden_dia');
            $table->foreignId('id_orden_del_dia')->constrained('orden_del_dia', 'id_orden_del_dia')->onDelete('cascade');
            $table->integer('numero_punto');
            $table->string('titulo', 200);
            $table->text('descripcion')->nullable();
            $table->string('estado', 25)->default('Pendiente');
        });

        Schema::create('punto_hr', function (Blueprint $table) {
            $table->id('id_punto_hr');
            $table->foreignId('id_punto_orden_dia')->constrained('punto_orden_dia', 'id_punto_orden_dia')->onDelete('cascade');
            $table->foreignId('id_hoja_de_ruta')->constrained('hoja_de_ruta', 'id_hoja_de_ruta')->onDelete('cascade');
        });

        Schema::create('asistencia', function (Blueprint $table) {
            $table->id('id_asistencia');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->foreignId('id_mandato_consejero')->constrained('mandato_consejero', 'id_mandato_consejero')->onDelete('cascade');
            $table->string('marca_biometrica', 100);
            $table->timestamp('hora_registro');
            $table->string('estado', 20)->default('Presente');
            $table->unique(['id_sesion', 'id_mandato_consejero']);
        });

        Schema::create('tipo_votacion', function (Blueprint $table) {
            $table->id('id_tipo_votacion');
            $table->string('nombre', 40);
        });

        Schema::create('tipo_voto', function (Blueprint $table) {
            $table->id('id_tipo_voto');
            $table->string('nombre', 40);
        });

        Schema::create('decision_plenaria', function (Blueprint $table) {
            $table->id('id_decision_plenaria');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->foreignId('id_punto_orden_dia')->constrained('punto_orden_dia', 'id_punto_orden_dia')->onDelete('cascade');
            $table->text('resumen_acuerdo');
            $table->string('resultado', 30);
            $table->timestamp('fecha_hora');
        });

        Schema::create('votacion', function (Blueprint $table) {
            $table->id('id_votacion');
            $table->foreignId('id_punto_orden_dia')->constrained('punto_orden_dia', 'id_punto_orden_dia')->onDelete('cascade');
            $table->foreignId('id_tipo_votacion')->constrained('tipo_votacion', 'id_tipo_votacion');
            $table->foreignId('id_decision_plenaria')->nullable()->constrained('decision_plenaria', 'id_decision_plenaria')->nullOnDelete();
            $table->string('estado', 20)->default('Abierta');
            $table->timestamp('fecha_hora_inicio');
            $table->timestamp('fecha_hora_fin')->nullable();
        });

        Schema::create('detalle_voto', function (Blueprint $table) {
            $table->id('id_detalle_voto');
            $table->foreignId('id_votacion')->constrained('votacion', 'id_votacion')->onDelete('cascade');
            $table->foreignId('id_tipo_voto')->constrained('tipo_voto', 'id_tipo_voto');
            $table->foreignId('id_mandato_consejero')->nullable()->constrained('mandato_consejero', 'id_mandato_consejero')->nullOnDelete();
            $table->timestamp('hora_voto');
        });

        Schema::create('acta', function (Blueprint $table) {
            $table->id('id_acta');
            $table->foreignId('id_sesion')->constrained('sesion', 'id_sesion')->onDelete('cascade');
            $table->string('codigo', 40)->unique();
            $table->text('contenido_resumen');
            $table->string('ruta_pdf', 255)->nullable();
            $table->string('estado', 25)->default('Borrador');
        });

        Schema::create('documento', function (Blueprint $table) {
            $table->id('id_documento');
            $table->string('titulo', 200);
            $table->string('tipo_documento', 50);
            $table->boolean('es_publico')->default(false);
            $table->timestamp('fecha_creacion')->useCurrent();
        });

        Schema::create('version_documento', function (Blueprint $table) {
            $table->id('id_version_documento');
            $table->foreignId('id_documento')->constrained('documento', 'id_documento')->onDelete('cascade');
            $table->foreignId('id_usuario')->constrained('usuario', 'id_usuario');
            $table->integer('numero_version')->default(1);
            $table->string('ruta_archivo', 255);
            $table->timestamp('fecha_subida');
        });

        Schema::create('doc_vinculado', function (Blueprint $table) {
            $table->id('id_doc_vinculado');
            $table->foreignId('id_documento')->constrained('documento', 'id_documento')->onDelete('cascade');
            $table->foreignId('id_hoja_de_ruta')->constrained('hoja_de_ruta', 'id_hoja_de_ruta')->onDelete('cascade');
        });

        Schema::create('instrumento', function (Blueprint $table) {
            $table->id('id_instrumento');
            $table->string('tipo', 25);
            $table->integer('numero_anual');
            $table->integer('gestion_anio');
            $table->string('titulo', 255);
            $table->text('contenido');
            $table->string('estado', 30)->default('Pendiente de emision');
            $table->foreignId('id_decision_origen')->constrained('decision_plenaria', 'id_decision_plenaria');
            $table->foreignId('id_decision_sin_efecto')->nullable()->constrained('decision_plenaria', 'id_decision_plenaria')->nullOnDelete();
            $table->foreignId('id_documento_definitivo')->nullable()->constrained('documento', 'id_documento')->nullOnDelete();
            $table->boolean('publicado_gaceta')->default(false);
            $table->timestamp('fecha_publicacion')->nullable();
            $table->unique(['tipo', 'numero_anual', 'gestion_anio']);
        });

        Schema::create('bitacora', function (Blueprint $table) {
            $table->id('id_bitacora');
            $table->foreignId('id_usuario')->nullable()->constrained('usuario', 'id_usuario')->nullOnDelete();
            $table->string('accion', 100);
            $table->string('modulo', 60);
            $table->text('detalle')->nullable();
            $table->string('direccion_ip', 45)->nullable();
            $table->timestamp('fecha_registro')->useCurrent();
        });

        Schema::create('contador_visita', function (Blueprint $table) {
            $table->id('id_contador_visita');
            $table->string('ruta', 150)->unique();
            $table->string('titulo_pagina', 120);
            $table->integer('visitas')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contador_visita');
        Schema::dropIfExists('bitacora');
        Schema::dropIfExists('instrumento');
        Schema::dropIfExists('doc_vinculado');
        Schema::dropIfExists('version_documento');
        Schema::dropIfExists('documento');
        Schema::dropIfExists('acta');
        Schema::dropIfExists('detalle_voto');
        Schema::dropIfExists('votacion');
        Schema::dropIfExists('decision_plenaria');
        Schema::dropIfExists('tipo_voto');
        Schema::dropIfExists('tipo_votacion');
        Schema::dropIfExists('asistencia');
        Schema::dropIfExists('punto_hr');
        Schema::dropIfExists('punto_orden_dia');
        Schema::dropIfExists('orden_del_dia');
        Schema::dropIfExists('observacion_hr');
        Schema::dropIfExists('movimiento_hr');
        Schema::dropIfExists('hoja_de_ruta');
        Schema::dropIfExists('correspondencia');
        Schema::dropIfExists('habilitacion_suplente');
        Schema::dropIfExists('excusa');
        Schema::dropIfExists('convocatoria');
        Schema::dropIfExists('sesion');
        Schema::dropIfExists('tipo_sesion');
        Schema::dropIfExists('miembro_comision');
        Schema::dropIfExists('comision');
        Schema::dropIfExists('miembro_directiva');
        Schema::dropIfExists('cargo');
        Schema::dropIfExists('mandato_consejero');
        Schema::dropIfExists('gestion');
        Schema::dropIfExists('permiso_menu');
        Schema::dropIfExists('asignacion_rol');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('rol');
        Schema::dropIfExists('unidad');
        Schema::dropIfExists('persona');
}
};