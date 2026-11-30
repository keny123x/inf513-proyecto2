import { useEffect, useState } from 'react';
import api from '../api';

export default function Votaciones() {
  const sesionStorage = JSON.parse(localStorage.getItem('sesion_consejo') || '{}');
  const rolObj = sesionStorage.rol;
  const nombreRol = typeof rolObj === 'string' ? rolObj : (rolObj?.rol_nombre || rolObj?.nombre || '');
  const esSecretario = nombreRol === 'Secretario';
  const esAutoridad = ['Secretario', 'Presidente'].includes(nombreRol);
  const miMandato = sesionStorage.mandato;

  const [sala, setSala] = useState(null);
  const [idSesionSel, setIdSesionSel] = useState('');
  const [mensaje, setMensaje] = useState('');
  const [error, setError] = useState('');
  const [idPunto, setIdPunto] = useState('');
  const [idTipoVotacion, setIdTipoVotacion] = useState(1);
  const [idMandatoVoto, setIdMandatoVoto] = useState(miMandato?.id_mandato_consejero || '');

  const cargarSala = async (sesionId = idSesionSel) => {
    try {
      const res = await api.get('/sala-activa', { params: sesionId ? { id_sesion: sesionId } : {} });
      setSala(res.data);
      if (!sesionId && res.data.sesion?.id_sesion) setIdSesionSel(res.data.sesion.id_sesion);
      if (!idPunto && res.data.puntos?.length) setIdPunto(res.data.puntos[0].id_punto_orden_dia);
      if (miMandato?.id_mandato_consejero) {
        setIdMandatoVoto(miMandato.id_mandato_consejero);
      } else if (!idMandatoVoto && res.data.consejeros?.length) {
        setIdMandatoVoto(res.data.consejeros[0].id_mandato_consejero);
      }
      setError('');
    } catch {
      setError('No existe una sesión activa en curso.');
    }
  };

  useEffect(() => {
    cargarSala();
  }, []);

  const marcarAsistencia = async (idMandato, estado) => {
    setMensaje(''); setError('');
    try {
      const res = await api.post('/asistencia', {
        id_sesion: sala.sesion.id_sesion,
        id_mandato_consejero: idMandato,
        estado,
        observacion: 'Huella verificada en sala',
      });
      setMensaje(res.data.mensaje);
      cargarSala(sala.sesion.id_sesion);
    } catch (e) { setError(e.response?.data?.mensaje || 'Error al registrar asistencia.'); }
  };

  const abrirVotacion = async () => {
    setMensaje(''); setError('');
    try {
      const res = await api.post('/votaciones/abrir', {
        id_sesion: sala.sesion.id_sesion,
        id_punto_orden_dia: idPunto,
        id_tipo_votacion: idTipoVotacion,
      });
      setMensaje(res.data.mensaje);
      cargarSala(sala.sesion.id_sesion);
    } catch (e) { setError(e.response?.data?.mensaje || e.response?.data?.message || 'No se pudo abrir la votación.'); }
  };

  const emitirVoto = async (idTipoVoto) => {
    setMensaje(''); setError('');
    try {
      const res = await api.post('/votaciones/votar', {
        id_votacion: sala.votacion_abierta.id_votacion,
        id_mandato_consejero: esSecretario ? idMandatoVoto : (miMandato?.id_mandato_consejero || idMandatoVoto),
        id_tipo_voto: idTipoVoto,
      });
      setMensaje(res.data.mensaje);
      cargarSala(sala.sesion.id_sesion);
    } catch (e) { setError(e.response?.data?.mensaje || 'No se pudo registrar el voto.'); }
  };

  const cerrarVotacion = async () => {
    setMensaje(''); setError('');
    try {
      const res = await api.post(`/votaciones/${sala.votacion_abierta.id_votacion}/cerrar`);
      setMensaje(res.data.mensaje);
      cargarSala(sala.sesion.id_sesion);
    } catch (e) { setError(e.response?.data?.mensaje || 'Error al cerrar votación.'); }
  };

  const finalizarSesion = async () => {
    setMensaje(''); setError('');
    try {
      const res = await api.put(`/sesiones/${sala.sesion.id_sesion}/finalizar`);
      setMensaje(res.data.mensaje);
      cargarSala(sala.sesion.id_sesion);
    } catch (e) { setError(e.response?.data?.mensaje || 'Error al finalizar sesión.'); }
  };
if (!sala) return <div className="p-6 rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>{error || 'Cargando sala...'}</div>;

  const miEstadoAsistencia = sala.consejeros.find((c) => c.id_mandato_consejero === miMandato?.id_mandato_consejero)?.asistencia_estado;

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div className="flex flex-wrap items-center gap-3">
          <div>
            <h2 className="text-2xl font-bold">Sesión {sala.sesion.numero_sesion} ({sala.sesion.estado})</h2>
            <p className="text-sm opacity-75">
              {esAutoridad ? 'Control Biométrico de Quórum y Votaciones Plenarias (CU5)' : 'Cabina de Votación Plenaria — Consejero (CU5)'}
            </p>
          </div>
          {sala.sesiones?.length > 0 && (
            <select
              value={idSesionSel}
              onChange={(e) => { setIdSesionSel(e.target.value); setIdPunto(''); cargarSala(e.target.value); }}
              className="border rounded-xl px-3 py-2 text-sm font-semibold text-slate-900 bg-white shadow-sm"
            >
              {sala.sesiones.map((s) => (
                <option key={s.id_sesion} value={s.id_sesion}>
                  {s.numero_sesion} — {s.estado}
                </option>
              ))}
            </select>
          )}
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <div className={`px-4 py-2 rounded-xl font-bold text-sm ${sala.quorum.cumple ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'}`}>
            Quórum: {sala.quorum.presentes} / {sala.quorum.requerido} ({sala.quorum.cumple ? 'CUMPLE' : 'PENDIENTE'})
          </div>
          <button onClick={() => cargarSala(idSesionSel)} className="px-3 py-2 rounded-xl border text-xs font-semibold hover:bg-slate-100">
            Actualizar Sala
          </button>
          {esSecretario && sala.sesion.estado === 'En curso' && (
            <button
              onClick={() => window.confirm('¿Está seguro de finalizar y cerrar esta sesión plenaria?') && finalizarSesion()}
              className="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold hover:bg-red-700 shadow-sm"
            >
              Finalizar Sesión (REV-08)
            </button>
          )}
        </div>
      </div>

      {mensaje && <div className="p-3 rounded-xl bg-green-100 text-green-900 font-medium text-sm">{mensaje}</div>}
      {error && <div className="p-3 rounded-xl bg-red-100 text-red-900 font-medium text-sm">{error}</div>}

      <div className={`grid ${esAutoridad ? 'lg:grid-cols-2' : 'grid-cols-1'} gap-6`}>
        {esAutoridad && (
          <div className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
            <h3 className="font-bold text-lg">1. Control de Asistencia Biométrica</h3>
            <div className="divide-y">
              {sala.consejeros.map((c) => (
                <div key={c.id_mandato_consejero} className="py-2.5 flex items-center justify-between gap-2">
                  <div>
                    <p className="font-semibold text-sm">{c.nombre} {c.apellido}</p>
                    <p className="text-xs opacity-75">{c.estamento} • {c.condicion}</p>
                  </div>
                  <div className="flex items-center gap-2">
                    <span className={`text-xs px-2.5 py-1 rounded-full font-bold ${c.asistencia_estado === 'Presente' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700'}`}>
                      {c.asistencia_estado}
                    </span>
                    {esSecretario && sala.sesion.estado === 'En curso' && (
                      <button onClick={() => marcarAsistencia(c.id_mandato_consejero, 'Presente')} className="px-3 py-1 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">
                        Marcar Huella
                      </button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
                <div className="p-5 rounded-xl border space-y-4" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <div className="flex items-center justify-between">
            <h3 className="font-bold text-lg">{esAutoridad ? '2. Votación en Vivo (Quórum y RN-38.13)' : 'Mi Voto en Sesión Plenaria'}</h3>
            {!esAutoridad && (
              <span className={`text-xs px-3 py-1 rounded-full font-bold ${miEstadoAsistencia === 'Presente' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'}`}>
                Asistencia: {miEstadoAsistencia || 'No habilitado'}
              </span>
            )}
          </div>

          {!sala.votacion_abierta ? (
            esSecretario && sala.sesion.estado === 'En curso' ? (
              <div className="space-y-3">
                <div>
                  <label className="block text-xs font-semibold mb-1">Punto del Orden del Día</label>
                  <select value={idPunto} onChange={(e) => setIdPunto(e.target.value)} className="w-full border rounded-lg p-2.5 text-sm text-slate-900 bg-white">
                    {sala.puntos.map((p) => (
                      <option key={p.id_punto_orden_dia} value={p.id_punto_orden_dia}>#{p.numero_punto} - {p.titulo} ({p.estado})</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold mb-1">Modalidad de Votación</label>
                  <select value={idTipoVotacion} onChange={(e) => setIdTipoVotacion(Number(e.target.value))} className="w-full border rounded-lg p-2.5 text-sm text-slate-900 bg-white">
                    <option value={1}>Ordinaria (Mayoría Simple)</option>
                    <option value={2}>Nominal (Dos Tercios 2/3)</option>
                  </select>
                </div>
                <button onClick={abrirVotacion} className="w-full py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
                  Abrir Nueva Votación
                </button>
              </div>
            ) : (
              <div className="p-6 rounded-xl border border-dashed text-center space-y-2">
                <p className="font-semibold text-base">A la espera de votación</p>
                <p className="text-xs opacity-75">
                  {sala.sesion.estado === 'Finalizada'
                    ? 'Esta sesión plenaria ya se encuentra cerrada.'
                    : 'Cuando el Secretario abra la votación sobre un punto del Orden del Día, presione Actualizar Sala.'}
                </p>
              </div>
            )
          ) : (
            <div className="space-y-4">
              <div className="p-3 rounded-lg bg-indigo-50 text-indigo-950 text-sm">
                <p className="font-bold">{sala.votacion_abierta.punto_titulo}</p>
                <p className="text-xs">Modalidad: {sala.votacion_abierta.modalidad}</p>
              </div>

              {esSecretario ? (
                <div>
                  <label className="block text-xs font-semibold mb-1">Consejero emisor (Registro asistido o voto propio)</label>
                  <select value={idMandatoVoto} onChange={(e) => setIdMandatoVoto(e.target.value)} className="w-full border rounded-lg p-2.5 text-sm text-slate-900 bg-white">
                    {sala.consejeros.filter((c) => c.asistencia_estado === 'Presente').map((c) => (
                      <option key={c.id_mandato_consejero} value={c.id_mandato_consejero}>{c.nombre} {c.apellido}</option>
                    ))}
                  </select>
                </div>
              ) : (
                <div className="p-2.5 rounded-lg border text-xs">
                  Votando como: <b>{miMandato ? `${miMandato.nombre} ${miMandato.apellido} (${miMandato.estamento})` : sesionStorage.nombre_completo}</b>
                </div>
              )}

              {(esSecretario || (!esAutoridad && miEstadoAsistencia === 'Presente')) ? (
                <div className="grid grid-cols-2 gap-2.5">
                  <button onClick={() => emitirVoto(1)} className="py-3 rounded-xl bg-green-600 text-white text-sm font-bold hover:bg-green-700">Afirmativo</button>
                  <button onClick={() => emitirVoto(2)} className="py-3 rounded-xl bg-red-600 text-white text-sm font-bold hover:bg-red-700">Negativo</button>
                  <button onClick={() => emitirVoto(3)} className="py-3 rounded-xl bg-slate-600 text-white text-sm font-bold hover:bg-slate-700">En blanco</button>
                  <button onClick={() => emitirVoto(4)} className="py-3 rounded-xl bg-amber-600 text-white text-sm font-bold hover:bg-amber-700">Nulo</button>
                </div>
              ) : !esAutoridad ? (
                <p className="text-xs text-amber-700 font-semibold">Debe registrar su huella de asistencia como Presente antes de emitir su voto.</p>
              ) : null}

              {esAutoridad && (
                <div className="grid grid-cols-4 gap-2 text-center pt-2">
                  {sala.conteo.map((item) => (
                    <div key={item.nombre} className="p-2 rounded-lg border">
                      <p className="text-lg font-extrabold">{item.total}</p>
                      <p className="text-xs opacity-75">{item.nombre}</p>
                    </div>
                  ))}
                </div>
              )}

              {esSecretario && (
                <button onClick={cerrarVotacion} className="w-full py-2.5 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">
                  Cerrar Votación (Aplicar RN-38.13)
                </button>
              )}
            </div>
          )}
        </div>
      </div>

      <div className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold text-lg">Resultados de Votaciones Cerradas — {sala.sesion.numero_sesion}</h3>
        {!sala.votaciones_cerradas?.length ? (
          <p className="text-sm opacity-75">Aún no hay votaciones cerradas registradas en esta sesión.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="border-b opacity-75">
                <tr>
                  <th className="p-2.5">Punto</th>
                  <th className="p-2.5">Modalidad</th>
                  <th className="p-2.5 text-center">Afirmativo</th>
                  <th className="p-2.5 text-center">Negativo</th>
                  <th className="p-2.5 text-center">En blanco</th>
                  <th className="p-2.5 text-center">Nulo</th>
                  <th className="p-2.5">Resultado</th>
                </tr>
              </thead>
              <tbody>
                {sala.votaciones_cerradas.map((v) => (
                  <tr key={v.id_votacion} className="border-b">
                    <td className="p-2.5 font-medium">#{v.numero_punto} {v.punto_titulo}</td>
                    <td className="p-2.5">{v.modalidad}</td>
                    <td className="p-2.5 text-center font-bold text-green-600">{v.afirmativos}</td>
                    <td className="p-2.5 text-center font-bold text-red-600">{v.negativos}</td>
                    <td className="p-2.5 text-center font-bold">{v.blancos}</td>
                    <td className="p-2.5 text-center font-bold text-amber-600">{v.nulos}</td>
                    <td className="p-2.5">
                      <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold ${v.resultado === 'Aprobado' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}>
                        {v.resultado}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
