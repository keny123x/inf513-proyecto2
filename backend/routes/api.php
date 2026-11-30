<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsejoController;
use App\Http\Controllers\Api\VotacionController;
use App\Http\Controllers\Api\GacetaController;
use App\Http\Controllers\Api\ReporteController;




// Autenticación y Preferencias
Route::post('/login', [AuthController::class, 'login']);
Route::put('/usuarios/{id}/preferencias', [AuthController::class, 'actualizarPreferencias']);

// Transversales INF513 (Contador de visitas y Búsqueda global)
Route::post('/visitas', [ReporteController::class, 'registrarVisita']);
Route::get('/buscar', [ReporteController::class, 'busquedaGlobal']);

// CU1, CU2, CU3, CU4, CU6
Route::get('/usuarios', [ConsejoController::class, 'usuarios']);
Route::post('/usuarios', [ConsejoController::class, 'crearUsuario']);
Route::get('/miembros', [ConsejoController::class, 'miembros']);
Route::get('/convocatorias', [ConsejoController::class, 'convocatorias']);
Route::post('/excusas', [ConsejoController::class, 'registrarExcusa']);
Route::get('/correspondencia', [ConsejoController::class, 'correspondencia']);
Route::post('/correspondencia', [ConsejoController::class, 'crearCorrespondencia']);
Route::get('/resoluciones', [ConsejoController::class, 'resoluciones']);
Route::post('/instrumentos', [ConsejoController::class, 'crearInstrumento']);
Route::get('/instrumentos-actas', [ConsejoController::class, 'resoluciones']);
Route::post('/instrumentos', [ConsejoController::class, 'emitirResolucion']);
Route::post('/instrumentos/{id}/vetar', [ConsejoController::class, 'vetarResolucion']);
Route::post('/actas', [ConsejoController::class, 'guardarActa']);
Route::put('/actas/{id}/aprobar', [ConsejoController::class, 'aprobarActa']);
Route::get('/gaceta', [ConsejoController::class, 'gaceta']);

//workflow
Route::put('/excusas/{id}/aprobar', [ConsejoController::class, 'aprobarExcusa']);
Route::put('/correspondencia/{id}/derivar', [ConsejoController::class, 'derivarHr']);
Route::post('/correspondencia/{id}/agendar', [ConsejoController::class, 'agendarPunto']);

// CU5: Asistencia Biométrica, Quórum y Votaciones
Route::get('/sala/estado', [VotacionController::class, 'estadoSala']);
Route::post('/sala/asistencia', [VotacionController::class, 'marcarAsistencia']);
Route::post('/sala/votar', [VotacionController::class, 'emitirVoto']);
Route::post('/sala/votaciones', [VotacionController::class, 'abrirVotacion']);
Route::put('/sala/votaciones/{id}/cerrar', [VotacionController::class, 'cerrarVotacion']);

// CU7: Gaceta Oficial, Fiscalización y Auditoría
Route::get('/gaceta', [GacetaController::class, 'index']);
Route::put('/gaceta/publicar/{id}', [GacetaController::class, 'publicarInstrumento']);
Route::put('/gaceta/vigencia/{id}', [GacetaController::class, 'cambiarVigencia']);

// CU8: Reportes y Estadísticas
Route::get('/reportes/estadisticas', [ReporteController::class, 'estadisticas']);

Route::post('/miembros', [ConsejoController::class, 'crearMiembro']);

use App\Http\Controllers\Api\ReglasNegocioController;

// Reglas de Negocio v2.2 (RN, HR, VU, SES, REV)
Route::post('/directiva/asignar', [ReglasNegocioController::class, 'asignarDirectiva']);
Route::post('/sesiones/suplente', [ReglasNegocioController::class, 'habilitarSuplente']);
Route::put('/sesiones/{id}/finalizar', [ReglasNegocioController::class, 'finalizarSesion']);
Route::post('/hr/{id}/derivar-paralela', [ReglasNegocioController::class, 'derivarParalela']);
Route::put('/hr/{id}/consolidar', [ReglasNegocioController::class, 'consolidarHr']);
Route::post('/hr/vincular-respuesta', [ReglasNegocioController::class, 'vincularRespuesta']);
Route::post('/instrumentos/preparar', [ReglasNegocioController::class, 'iniciarPreparacionInstrumento']);
Route::post('/sesiones', [ConsejoController::class, 'crearSesionCompleta']);
Route::post('/instrumentos/{id}/emitir-pdf', [ConsejoController::class, 'confirmarEmisionPdf']);
Route::get('/actas', [ConsejoController::class, 'actas']);
Route::post('/actas', [ConsejoController::class, 'subirActa']);
Route::put('/actas/{id}/aprobar', [ConsejoController::class, 'aprobarActa']);
Route::post('/sesiones', [ConsejoController::class, 'crearSesion']);
Route::post('/orden-dia', [ConsejoController::class, 'crearOrdenDia']);
Route::post('/convocatorias', [ConsejoController::class, 'crearConvocatoria']);
Route::get('/sala/estado', [VotacionController::class, 'estadoSala']);
Route::post('/asistencia', [VotacionController::class, 'marcarAsistencia']);
Route::post('/votaciones/abrir', [VotacionController::class, 'abrirVotacion']);
Route::post('/votaciones/votar', [VotacionController::class, 'emitirVoto']);
Route::post('/votaciones/{id}/cerrar', [VotacionController::class, 'cerrarVotacion']);

Route::get('/usuarios', [AuthController::class, 'listarUsuarios']);
Route::post('/usuarios', [AuthController::class, 'crearUsuario']);
Route::put('/usuarios/{id}/estado', [AuthController::class, 'cambiarEstadoUsuario']);
Route::get('/sala-activa', [VotacionController::class, 'estadoSala']);
Route::get('/sala_activa', [VotacionController::class, 'estadoSala']);
Route::put('/sesiones/{id}/finalizar', [ConsejoController::class, 'finalizarSesion']);
Route::put('/hojas-ruta/{id}', [ConsejoController::class, 'actualizarHr']);
Route::delete('/hojas-ruta/{id}', [ConsejoController::class, 'eliminarHr']);


Route::get('/archivo/{carpeta}/{nombre}', function ($carpeta, $nombre) {
    $ruta = storage_path("app/public/{$carpeta}/{$nombre}");
    if (!file_exists($ruta)) {
        abort(404, 'Archivo PDF no encontrado.');
    }
    return response()->file($ruta);
});
