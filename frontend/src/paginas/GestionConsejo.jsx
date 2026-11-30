import { useEffect, useState } from 'react';
import api from '../api';
export { default as Usuarios } from './UsuariosRoles';




export function Miembros() {
  const [data, setData] = useState({ mandatos: [], titulares_vigentes: 0, quorum_calculado: 1 });
  const [msg, setMsg] = useState('');
  const [form, setForm] = useState({ ci: '', nombre: '', apellido: '', estamento: 'Docente', condicion: 'Titular' });

  const cargar = () => api.get('/miembros').then((r) => setData(r.data));
  useEffect(() => { cargar(); }, []);

  const guardar = async (e) => {
    e.preventDefault();
    try {
      const res = await api.post('/miembros', form);
      setMsg(res.data.mensaje);
      setForm({ ci: '', nombre: '', apellido: '', estamento: 'Docente', condicion: 'Titular' });
      cargar();
    } catch (err) {
      setMsg(err.response?.data?.message || err.response?.data?.mensaje || 'Error al registrar mandato.');
    }
  };

  const finalizar = async (id) => {
    const res = await api.put(`/miembros/${id}/finalizar`);
    setMsg(res.data.mensaje);
    cargar();
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap justify-between items-center gap-3">
        <h2 className="text-2xl font-bold">CU2: Miembros, Mandatos y Quórum</h2>
        <div className="px-4 py-2 rounded-xl bg-blue-100 text-blue-900 font-bold text-sm">
          Titulares Vigentes: {data.titulares_vigentes} | Quórum Mínimo (Regla MC-11): {data.quorum_calculado}
        </div>
      </div>
      {msg && <div className="p-3 bg-green-100 text-green-900 rounded-lg text-sm font-medium">{msg}</div>}

      <form onSubmit={guardar} className="p-5 rounded-xl border grid md:grid-cols-5 gap-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <input placeholder="Doc. Identidad (opc.)" value={form.ci} onChange={(e) => setForm({ ...form, ci: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <input required placeholder="Nombres" value={form.nombre} onChange={(e) => setForm({ ...form, nombre: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <input required placeholder="Apellidos" value={form.apellido} onChange={(e) => setForm({ ...form, apellido: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <select value={form.estamento} onChange={(e) => setForm({ ...form, estamento: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
          <option>Docente</option>
          <option>Estudiante</option>
        </select>
        <select value={form.condicion} onChange={(e) => setForm({ ...form, condicion: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
          <option>Titular</option>
          <option>Suplente</option>
        </select>
        <button className="md:col-span-5 bg-blue-600 text-white py-2 rounded-lg font-semibold text-sm hover:bg-blue-700">Registrar Mandato de Consejero</button>
      </form>

      <div className="overflow-x-auto rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <table className="w-full text-sm text-left">
          <thead className="border-b opacity-75">
            <tr>
              <th className="p-3">Doc. Identidad</th>
              <th className="p-3">Consejero</th>
              <th className="p-3">Tipo Representación</th>
              <th className="p-3">Tipo Mandato</th>
              <th className="p-3">Estado</th>
              <th className="p-3">Acción</th>
            </tr>
          </thead>
          <tbody>
            {data.mandatos.map((m) => (
              <tr key={m.id_mandato_consejero} className="border-b">
                <td className="p-3">{m.ci || '—'}</td>
                <td className="p-3 font-medium">{m.nombre} {m.apellido}</td>
                <td className="p-3">{m.estamento}</td>
                <td className="p-3">{m.condicion}</td>
                <td className="p-3 font-semibold">{m.estado}</td>
                <td className="p-3">
                  {m.estado === 'Vigente' && (
                    <button onClick={() => finalizar(m.id_mandato_consejero)} className="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded font-semibold">Finalizar</button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
export function Convocatorias() {
  const sesionGuardada = JSON.parse(localStorage.getItem('sesion_consejo') || '{}');
  const rolObj = sesionGuardada.rol;
  const nombreRol = typeof rolObj === 'string' ? rolObj : (rolObj?.rol_nombre || rolObj?.nombre || '');
  const esAutoridad = ['Secretario', 'Presidente'].includes(nombreRol);

  const [data, setData] = useState({ convocatorias: [], excusas: [], sesiones: [], mandatos: [], puntos: [] });
  const [msg, setMsg] = useState('');
  const [sesForm, setSesForm] = useState({ numero_sesion: 'SO-002/2026', id_tipo_sesion: 1, quorum_requerido: 3 });
  const [ordForm, setOrdForm] = useState({ id_sesion: '', titulo_punto: '', descripcion: '' });
  const [convForm, setConvForm] = useState({ id_sesion: '', codigo: 'CONV-002-2026', lugar: 'Salón Auditorio FICCT' });
  const [excForm, setExcForm] = useState({ id_sesion: '', id_mandato_consejero: '', motivo: '' });
  const [supForm, setSupForm] = useState({ id_sesion: '', id_mandato_titular: '', id_mandato_suplente: '' });

  const cargar = () => api.get('/convocatorias').then((r) => {
    setData(r.data);
    const idSes = r.data.sesiones?.[0]?.id_sesion || '';
    const idMand = r.data.mandatos?.[0]?.id_mandato_consejero || '';
    setOrdForm((p) => ({ ...p, id_sesion: p.id_sesion || idSes }));
    setConvForm((p) => ({ ...p, id_sesion: p.id_sesion || idSes }));
    setExcForm((p) => ({ ...p, id_sesion: p.id_sesion || idSes, id_mandato_consejero: p.id_mandato_consejero || idMand }));
    setSupForm((p) => ({ ...p, id_sesion: p.id_sesion || idSes, id_mandato_titular: p.id_mandato_titular || idMand, id_mandato_suplente: p.id_mandato_suplente || idMand }));
  });

  useEffect(() => { cargar(); }, []);

  const guardarSesion = async (e) => {
    e.preventDefault();
    const res = await api.post('/sesiones', sesForm);
    setMsg(res.data.mensaje);
    if (res.data.id_sesion) {
      setOrdForm((p) => ({ ...p, id_sesion: res.data.id_sesion }));
      setConvForm((p) => ({ ...p, id_sesion: res.data.id_sesion }));
    }
    cargar();
  };

  const guardarOrden = async (e) => {
    e.preventDefault();
    const res = await api.post('/orden-dia', ordForm);
    setMsg(res.data.mensaje);
    setOrdForm({ ...ordForm, titulo_punto: '', descripcion: '' });
    cargar();
  };

  const guardarConv = async (e) => {
    e.preventDefault();
    const res = await api.post('/convocatorias', convForm);
    setMsg(res.data.mensaje);
    cargar();
  };

  const guardarExcusa = async (e) => {
    e.preventDefault();
    const res = await api.post('/excusas', excForm);
    setMsg(res.data.mensaje);
    setExcForm({ ...excForm, motivo: '' });
    cargar();
  };

  const aprobarExc = async (id) => {
    const res = await api.put(`/excusas/${id}/aprobar`);
    setMsg(res.data.mensaje);
    cargar();
  };

  const habilitarSup = async (e) => {
    e.preventDefault();
    const res = await api.post('/suplentes/habilitar', supForm);
    setMsg(res.data.mensaje);
    cargar();
  };

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-bold">CU3: Sesiones, Orden del Día, Convocatorias y Suplentes</h2>
      {msg && <div className="p-3 bg-green-100 text-green-900 rounded-lg text-sm font-medium">{msg}</div>}

      {esAutoridad && (
        <div className="space-y-4">
          <form onSubmit={guardarSesion} className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
            <h3 className="font-bold">Paso 1: Crear Sesión del Consejo (queda activa en curso)</h3>
            <div className="grid md:grid-cols-3 gap-3">
              <input required placeholder="N° Sesión (ej. SO-002/2026)" value={sesForm.numero_sesion} onChange={(e) => setSesForm({ ...sesForm, numero_sesion: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
              <select value={sesForm.id_tipo_sesion} onChange={(e) => setSesForm({ ...sesForm, id_tipo_sesion: Number(e.target.value) })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
                <option value={1}>Sesión Ordinaria</option>
                <option value={2}>Sesión Extraordinaria</option>
              </select>
              <button className="bg-blue-600 text-white py-2 rounded-lg text-sm font-semibold">Crear Sesión</button>
            </div>
          </form>

          <form onSubmit={guardarOrden} className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
            <h3 className="font-bold">Paso 2: Crear Orden del Día y Agregar Puntos</h3>
            <div className="grid md:grid-cols-3 gap-3">
              <select value={ordForm.id_sesion} onChange={(e) => setOrdForm({ ...ordForm, id_sesion: Number(e.target.value) })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
                {data.sesiones.map((s) => <option key={s.id_sesion} value={s.id_sesion}>Sesión {s.numero_sesion} ({s.estado})</option>)}
              </select>
              <input required placeholder="Título del Punto del Orden del Día" value={ordForm.titulo_punto} onChange={(e) => setOrdForm({ ...ordForm, titulo_punto: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
              <button className="bg-indigo-600 text-white py-2 rounded-lg text-sm font-semibold">Agregar Punto al Orden del Día</button>
            </div>
          </form>
        </div>
      )}

      <div className="grid md:grid-cols-2 gap-6">
        {esAutoridad && (
          <form onSubmit={guardarConv} className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
            <h3 className="font-bold">Paso 3: Emitir Convocatoria Oficial (Regla MC-15)</h3>
            <select value={convForm.id_sesion} onChange={(e) => setConvForm({ ...convForm, id_sesion: Number(e.target.value) })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white">
              {data.sesiones.map((s) => <option key={s.id_sesion} value={s.id_sesion}>Sesión {s.numero_sesion}</option>)}
            </select>
            <input required placeholder="Lugar de sesión" value={convForm.lugar} onChange={(e) => setConvForm({ ...convForm, lugar: e.target.value })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white" />
            <button className="w-full bg-green-600 text-white py-2 rounded-lg text-sm font-semibold">Crear Convocatoria</button>
          </form>
        )}

        <form onSubmit={guardarExcusa} className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Registrar Excusa de Inasistencia (Regla SES-12)</h3>
          <select value={excForm.id_mandato_consejero} onChange={(e) => setExcForm({ ...excForm, id_mandato_consejero: Number(e.target.value) })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white">
            {data.mandatos.map((m) => <option key={m.id_mandato_consejero} value={m.id_mandato_consejero}>{m.nombre} {m.apellido} ({m.condicion})</option>)}
          </select>
          <input required placeholder="Motivo formal de la excusa" value={excForm.motivo} onChange={(e) => setExcForm({ ...excForm, motivo: e.target.value })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white" />
          <button className="w-full bg-amber-600 text-white py-2 rounded-lg text-sm font-semibold">Presentar Excusa</button>
        </form>
      </div>

      {esAutoridad && (
        <form onSubmit={habilitarSup} className="p-5 rounded-xl border grid md:grid-cols-3 gap-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="md:col-span-3 font-bold">Habilitación de Suplente por Titular Excusado (Regla SES-13)</h3>
          <select value={supForm.id_mandato_titular} onChange={(e) => setSupForm({ ...supForm, id_mandato_titular: Number(e.target.value) })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
            {data.mandatos.filter((m) => m.condicion === 'Titular').map((m) => <option key={m.id_mandato_consejero} value={m.id_mandato_consejero}>Titular: {m.nombre} {m.apellido}</option>)}
          </select>
          <select value={supForm.id_mandato_suplente} onChange={(e) => setSupForm({ ...supForm, id_mandato_suplente: Number(e.target.value) })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
            {data.mandatos.filter((m) => m.condicion === 'Suplente').map((m) => <option key={m.id_mandato_consejero} value={m.id_mandato_consejero}>Suplente: {m.nombre} {m.apellido}</option>)}
          </select>
          <button className="bg-purple-600 text-white py-2 rounded-lg text-sm font-semibold">Habilitar Suplente</button>
        </form>
      )}

      <div className="grid md:grid-cols-2 gap-6">
        <div className="p-4 rounded-xl border space-y-2" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Puntos del Orden del Día Agendados</h3>
          {data.puntos.map((p) => (
            <div key={p.id_punto_orden_dia} className="p-2.5 border rounded-lg text-sm flex justify-between">
              <span><b>#{p.numero_punto}</b> {p.titulo} ({p.numero_sesion})</span>
              <span className="text-xs font-bold text-indigo-600">{p.estado}</span>
            </div>
          ))}
        </div>
        <div className="p-4 rounded-xl border space-y-2" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Convocatorias Emitidas</h3>
          {data.convocatorias.map((c) => (
            <div key={c.id_convocatoria} className="p-2.5 border rounded-lg text-sm flex justify-between">
              <span><b>{c.codigo}</b> - {c.lugar} ({c.numero_sesion})</span>
              <span className="text-xs font-bold text-green-600">{c.estado}</span>
            </div>
          ))}
        </div>
      </div>
      <div className="p-4 rounded-xl border space-y-2" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold">Excusas Registradas</h3>
        {data.excusas.map((e) => (
          <div key={e.id_excusa} className="p-2.5 border rounded-lg text-sm flex justify-between items-center">
            <span>{e.nombre} {e.apellido}: {e.motivo} ({e.numero_sesion})</span>
            {esAutoridad && e.estado === 'Pendiente' ? (
              <button onClick={() => aprobarExc(e.id_excusa)} className="text-xs bg-blue-600 text-white px-2.5 py-1 rounded">
                Aprobar
              </button>
            ) : (
              <span className="text-xs font-bold">{e.estado}</span>
            )}
          </div>
        ))}
      </div>
    </div>
  );
}

export function Correspondencia() {
  const [hrs, setHrs] = useState([]);
  const [movimientos, setMovimientos] = useState([]);
  const [filtro, setFiltro] = useState('');
  const [form, setForm] = useState({ remitente: '', referencia: '', tipo_peticion: 'Normal', archivo: null });
  const [msg, setMsg] = useState('');
  const [err, setErr] = useState('');
  const sesionStorage = JSON.parse(localStorage.getItem('sesion_consejo') || '{}');
  const rolObj = sesionStorage.rol;
  const esSecretario = (typeof rolObj === 'string' ? rolObj : (rolObj?.rol_nombre || rolObj?.nombre || '')) === 'Secretario';

  

  const cargar = () => api.get('/correspondencia').then((r) => {
  setHrs(r.data.hojas_ruta || []);
  setMovimientos(r.data.movimientos || []);
 });
 useEffect(() => { cargar(); }, []);


  const registrar = async (e) => {
    e.preventDefault(); setMsg(''); setErr('');
    try {
      const data = new FormData();
      data.append('remitente', form.remitente);
      data.append('referencia', form.referencia);
      data.append('tipo_peticion', form.tipo_peticion);
      if (form.archivo) data.append('archivo', form.archivo);

      const r = await api.post('/correspondencia', data, { headers: { 'Content-Type': 'multipart/form-data' } });
      setMsg(r.data.mensaje);
      setForm({ remitente: '', referencia: '', tipo_peticion: 'Normal', archivo: null });
      e.target.reset();
      cargar();
    } catch (ex) { setErr(ex.response?.data?.mensaje || ex.response?.data?.message || 'Error al registrar correspondencia.'); }
  };

  const accionar = async (url, body = {}) => {
    setMsg(''); setErr('');
    try {
      const r = await api.post(url, body);
      setMsg(r.data.mensaje);
      cargar();
    } catch (ex) { setErr(ex.response?.data?.mensaje || 'No se pudo completar la acción.'); }
  };

  const filtradas = hrs.filter((h) =>
    `${h.numero_hr} ${h.remitente} ${h.referencia} ${h.estado}`.toLowerCase().includes(filtro.toLowerCase())
  );

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-2xl font-bold">CU4: Repositorio Documental y Flujo de Hojas de Ruta </h2>
          <p className="text-sm opacity-75">Ventanilla Única, derivaciones a comisiones, ramas paralelas (HR-09) y agendamiento en plenaria</p>
        </div>
        <input
          value={filtro}
          onChange={(e) => setFiltro(e.target.value)}
          placeholder="Filtrar por código HR, remitente o asunto..."
          className="border rounded-xl px-3.5 py-2 text-sm text-slate-900 bg-white w-72"
        />
      </div>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div className="p-4 rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs uppercase opacity-75">Total Hojas de Ruta</p>
          <p className="text-2xl font-extrabold text-blue-600">{hrs.length}</p>
        </div>
        <div className="p-4 rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs uppercase opacity-75">En Ventanilla (Recibidas)</p>
          <p className="text-2xl font-extrabold text-amber-600">{hrs.filter((h) => h.estado === 'Recibida').length}</p>
        </div>
        <div className="p-4 rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs uppercase opacity-75">Derivadas a Comisión</p>
          <p className="text-2xl font-extrabold text-indigo-600">{hrs.filter((h) => h.estado === 'Derivada').length}</p>
        </div>
        <div className="p-4 rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs uppercase opacity-75">Agendadas en Plenaria</p>
          <p className="text-2xl font-extrabold text-green-600">{hrs.filter((h) => h.estado === 'Agendada').length}</p>
        </div>
      </div>

      {msg && <div className="p-3 rounded-lg bg-green-100 text-green-900 text-sm font-medium">{msg}</div>}
      {err && <div className="p-3 rounded-lg bg-red-100 text-red-900 text-sm font-medium">{err}</div>}

      {esSecretario && (
     <form onSubmit={registrar} className="grid md:grid-cols-5 gap-3 p-4 rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
       <input required placeholder="Remitente / Solicitante" value={form.remitente} onChange={(e) => setForm({ ...form, remitente: e.target.value })} className="border rounded-lg p-2.5 text-sm text-slate-900 bg-white" />
       <input required placeholder="Asunto / Referencia del trámite" value={form.referencia} onChange={(e) => setForm({ ...form, referencia: e.target.value })} className="border rounded-lg p-2.5 text-sm text-slate-900 bg-white" />
       <select value={form.tipo_peticion} onChange={(e) => setForm({ ...form, tipo_peticion: e.target.value })} className="border rounded-lg p-2.5 text-sm text-slate-900 bg-white">
         <option value="Normal">Prioridad: Normal</option>
         <option value="Urgente">Prioridad: Urgente (Dispensación)</option>
       </select>
       <input type="file" accept=".pdf,.doc,.docx,.jpg,.png" onChange={(e) => setForm({ ...form, archivo: e.target.files[0] })} className="border rounded-lg p-2 text-xs text-slate-900 bg-white" />
       <button className="bg-blue-600 text-white rounded-lg py-2.5 text-sm font-semibold hover:bg-blue-700">Registrar Ingreso HR</button>
     </form>
   )}


      <div className="rounded-xl border overflow-x-auto" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <table className="w-full text-sm text-left">
          <thead className="border-b opacity-75">
            <tr>
              <th className="p-3">Código HR</th>
              <th className="p-3">Remitente</th>
              <th className="p-3">Asunto</th>
              <th className="p-3">Prioridad</th>
              <th className="p-3">Unidad Actual</th>
              <th className="p-3">Estado</th>
              <th className="p-3">Flujo / Acciones</th>
            </tr>
          </thead>
          <tbody>
            {filtradas.length === 0 ? (
              <tr>
                <td colSpan="7" className="p-6 text-center opacity-70">No hay Hojas de Ruta registradas aún. Registra un ingreso arriba para iniciar el workflow.</td>
              </tr>
            ) : filtradas.map((h) => (
              <tr key={h.id_hoja_de_ruta} className="border-b">
                <td className="p-3 font-bold font-mono">{h.numero_hr}</td>
                <td className="p-3">{h.remitente}</td>
                <td className="p-3">{h.referencia}</td>
                <td className="p-3">
                  <span className={`px-2 py-0.5 rounded-full text-xs font-bold ${h.tipo_peticion === 'Urgente' ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-700'}`}>
                    {h.tipo_peticion}
                  </span>
                </td>
                <td className="p-3">{h.unidad_actual}</td>
                <td className="p-3">
                  <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold ${
                    h.estado === 'Agendada' ? 'bg-green-100 text-green-800' :
                    h.estado === 'Derivada' ? 'bg-indigo-100 text-indigo-800' :
                    h.estado === 'Concluida' ? 'bg-slate-200 text-slate-800' : 'bg-amber-100 text-amber-800'
                  }`}>
                    {h.estado}
                  </span>
                </td>
                               <td className="p-3 flex flex-wrap gap-1.5">
               {h.archivo_url && (
                 <a href={`${import.meta.env.BASE_URL}api/public${h.archivo_url}`} target="_blank" rel="noreferrer" className="px-2.5 py-1 rounded bg-teal-600 text-white text-xs font-semibold hover:bg-teal-700">
                      Ver PDF
                 </a>

               )}
               {esSecretario && (
                 <>
                   <button onClick={() => accionar(`/hojas-ruta/${h.id_hoja_de_ruta}/derivar`, { id_unidad_destino: 2 })} className="px-2.5 py-1 rounded bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Comisión</button>
                   <button onClick={() => accionar(`/hojas-ruta/${h.id_hoja_de_ruta}/paralela`, { id_unidad_destino: 3 })} className="px-2.5 py-1 rounded bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700">Paralela (HR-09)</button>
                   <button onClick={() => accionar(`/hojas-ruta/${h.id_hoja_de_ruta}/consolidar`)} className="px-2.5 py-1 rounded bg-slate-700 text-white text-xs font-semibold hover:bg-slate-800">Consolidar</button>
                   <button onClick={() => accionar(`/hojas-ruta/${h.id_hoja_de_ruta}/agendar`)} className="px-2.5 py-1 rounded bg-green-600 text-white text-xs font-semibold hover:bg-green-700">Agendar Plenaria</button>
                   {h.estado === 'Recibida' && (
                     <>
                       <button
                         onClick={async () => {
                           const nuevoAsunto = window.prompt('Editar asunto de la Hoja de Ruta:', h.referencia);
                           if (!nuevoAsunto) return;
                           const r = await api.put(`/hojas-ruta/${h.id_hoja_de_ruta}`, { referencia: nuevoAsunto, tipo_peticion: h.tipo_peticion });
                           setMsg(r.data.mensaje); cargar();
                         }}
                         className="px-2.5 py-1 rounded bg-sky-600 text-white text-xs font-semibold hover:bg-sky-700"
                       >
                         Editar
                       </button>
                       <button
                         onClick={async () => {
                           if (!window.confirm(`¿Eliminar ${h.numero_hr}?`)) return;
                           try {
                             const r = await api.delete(`/hojas-ruta/${h.id_hoja_de_ruta}`);
                             setMsg(r.data.mensaje); cargar();
                           } catch (ex) { setErr(ex.response?.data?.mensaje || 'No se pudo eliminar.'); }
                         }}
                         className="px-2.5 py-1 rounded bg-red-600 text-white text-xs font-semibold hover:bg-red-700"
                       >
                         Eliminar
                       </button>
                     </>
                   )}
                 </>
               )}
             </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className="p-4 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold text-base">Historial de Movimientos y Trazabilidad Documental</h3>
        {movimientos.length === 0 ? (
          <p className="text-xs opacity-70">Aún no se han registrado derivaciones entre unidades.</p>
        ) : (
          <div className="space-y-1.5 text-xs">
            {movimientos.map((m) => (
              <div key={m.id_movimiento_hr} className="flex flex-wrap justify-between p-2 rounded border">
                <span><b>{m.numero_hr}</b> • {m.tipo_movimiento}: <b>{m.origen}</b> ➔ <b>{m.destino}</b></span>
                <span className="opacity-75">{m.fecha_envio}</span>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}

export function ResolucionesActas() {
  const [data, setData] = useState({ decisiones: [], instrumentos: [], actas: [], sesiones: [] });
  const [msg, setMsg] = useState('');
  const [insForm, setInsForm] = useState({ id_decision_plenaria: '', tipo: 'Resolucion', titulo: '', contenido: '' });
  const [actForm, setActForm] = useState({ id_sesion: '', contenido: '' });

  const cargar = () => api.get('/instrumentos-actas').then((r) => {
    setData(r.data);
    setInsForm((p) => ({ ...p, id_decision_plenaria: p.id_decision_plenaria || r.data.decisiones?.id_decision_plenaria || '' }));
    setActForm((p) => ({ ...p, id_sesion: p.id_sesion || r.data.sesiones?.id_sesion || '' }));

  });
  useEffect(() => { cargar(); }, []);

  const emitir = async (e) => {
    e.preventDefault();
    try {
      const res = await api.post('/instrumentos', insForm);
      setMsg(res.data.mensaje);
      setInsForm({ ...insForm, titulo: '', contenido: '' });
      cargar();
    } catch (err) {
      setMsg(err.response?.data?.mensaje || 'Error al emitir instrumento.');
    }
  };

  const sinEfecto = async (id) => {
    const res = await api.put(`/instrumentos/${id}/sin-efecto`);
    setMsg(res.data.mensaje);
    cargar();
  };

  const crearActa = async (e) => {
    e.preventDefault();
    const res = await api.post('/actas', actForm);
    setMsg(res.data.mensaje);
    setActForm({ ...actForm, contenido: '' });
    cargar();
  };

  const aprobarActa = async (id) => {
    const res = await api.put(`/actas/${id}/aprobar`);
    setMsg(res.data.mensaje);
    cargar();
  };

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-bold">CU6: Resoluciones, Comunicados y Actas</h2>
      {msg && <div className="p-3 bg-green-100 text-green-900 rounded-lg text-sm font-medium">{msg}</div>}

      <div className="grid md:grid-cols-2 gap-6">
        <form onSubmit={emitir} className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Emitir Instrumento Oficial (AD-72 A)</h3>
          <select value={insForm.id_decision_plenaria} onChange={(e) => setInsForm({ ...insForm, id_decision_plenaria: Number(e.target.value) })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white">
            {data.decisiones.map((d) => <option key={d.id_decision_plenaria} value={d.id_decision_plenaria}>{d.resumen_acuerdo}</option>)}
          </select>
          <select value={insForm.tipo} onChange={(e) => setInsForm({ ...insForm, tipo: e.target.value })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white">
            <option value="Resolucion">Resolución HCF</option>
            <option value="Comunicado">Comunicado HCF</option>
          </select>
          <input required placeholder="Asunto oficial" value={insForm.titulo} onChange={(e) => setInsForm({ ...insForm, titulo: e.target.value })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white" />
          <textarea required rows={3} placeholder="Contenido / Observaciones..." value={insForm.contenido} onChange={(e) => setInsForm({ ...insForm, contenido: e.target.value })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white" />
          <button className="w-full bg-blue-600 text-white py-2 rounded-lg text-sm font-semibold">Emitir y Publicar en Gaceta</button>
        </form>

        <form onSubmit={crearActa} className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Redactar Acta de Sesión Plenaria</h3>
          <select value={actForm.id_sesion} onChange={(e) => setActForm({ ...actForm, id_sesion: Number(e.target.value) })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white">
            {data.sesiones.map((s) => <option key={s.id_sesion} value={s.id_sesion}>Sesión {s.numero_sesion}</option>)}
          </select>
          <textarea required rows={5} placeholder="Síntesis de debates y acuerdos..." value={actForm.contenido} onChange={(e) => setActForm({ ...actForm, contenido: e.target.value })} className="w-full border rounded-lg p-2 text-sm text-slate-900 bg-white" />
          <button className="w-full bg-indigo-600 text-white py-2 rounded-lg text-sm font-semibold">Guardar Acta en Borrador</button>
        </form>
      </div>

      <div className="grid md:grid-cols-2 gap-6">
        <div className="p-4 rounded-xl border space-y-2" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Instrumentos Emitidos</h3>
          {data.instrumentos.map((i) => (
            <div key={i.id_instrumento} className="p-3 border rounded-lg flex justify-between items-center text-sm">
              <div>
                <p className="font-bold">{i.codigo} — {i.titulo}</p>
                <p className="text-xs opacity-75">Vigencia: {i.vigencia}</p>
              </div>
              {i.vigencia === 'Vigente' && (
                <button onClick={() => sinEfecto(i.id_instrumento)} className="text-xs bg-red-100 text-red-700 px-2 py-1 rounded font-semibold">Dejar Sin Efecto</button>
              )}
            </div>
          ))}
        </div>

        <div className="p-4 rounded-xl border space-y-2" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold">Actas de Sesión</h3>
          {data.actas.map((a) => (
            <div key={a.id_acta} className="p-3 border rounded-lg flex justify-between items-center text-sm">
              <div>
                <p className="font-bold">{a.codigo} ({a.numero_sesion})</p>
                <p className="text-xs opacity-75">Estado: {a.estado}</p>
              </div>
              {a.estado === 'Borrador' && (
                <button onClick={() => aprobarActa(a.id_acta)} className="text-xs bg-green-600 text-white px-2.5 py-1 rounded font-semibold">Aprobar Acta</button>
              )}
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}

export function GacetaOficial() {
  const [data, setData] = useState({ instrumentos: [], actas: [] });
  const [buscar, setBuscar] = useState('');

  const cargar = (q = '') => api.get('/gaceta', { params: { buscar: q } }).then((r) => setData(r.data));
  useEffect(() => { cargar(); }, []);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap justify-between items-center gap-3">
        <div>
          <h2 className="text-2xl font-bold">Gaceta Oficial — Consejo Facultativo FICCT</h2>
          <p className="text-sm opacity-75">Consulta pública de Resoluciones, Comunicados y Actas aprobadas (CU7)</p>
        </div>
        <div className="flex gap-2">
          <input value={buscar} onChange={(e) => setBuscar(e.target.value)} placeholder="Buscar resolución..." className="border rounded-lg px-3 py-2 text-sm text-slate-900 bg-white" />
          <button onClick={() => cargar(buscar)} className="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold">Buscar</button>
        </div>
      </div>

      <div className="grid md:grid-cols-2 gap-4">
        {data.instrumentos.map((i) => (
          <div key={i.id_instrumento} className="p-5 rounded-xl border space-y-2" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
            <div className="flex justify-between items-center">
              <span className="text-xs font-bold px-2.5 py-1 rounded bg-blue-100 text-blue-800">{i.codigo} • {i.tipo}</span>
              <span className={`text-xs font-bold px-2 py-0.5 rounded ${i.vigencia === 'Vigente' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}>{i.vigencia}</span>
            </div>
            <h3 className="font-bold text-lg">{i.titulo}</h3>
            <p className="text-sm opacity-85">{i.contenido}</p>
          </div>
        ))}
      </div>

      <div className="p-5 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold text-lg">Actas Aprobadas en Gaceta</h3>
        {data.actas.map((a) => (
          <div key={a.id_acta} className="p-3 border rounded-lg text-sm">
            <span className="font-bold text-blue-600">{a.codigo}</span> — Sesión {a.numero_sesion}: {a.contenido}
          </div>
        ))}
      </div>
    </div>
  );
}

export function ReportesBitacora() {
  const [data, setData] = useState({ kpis: {}, votos_por_tipo: [], bitacora: [] });
  useEffect(() => { api.get('/reportes').then((r) => setData(r.data)); }, []);

  return (
   <div className="overflow-x-auto rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <table className="w-full text-xs text-left">
          <thead className="border-b opacity-75">
            <tr>
              <th className="p-3">Fecha y Hora</th>
              <th className="p-3">Usuario</th>
              <th className="p-3">Acción</th>
              <th className="p-3">Entidad</th>
            </tr>
          </thead>
          <tbody>
            {data.bitacora.map((b) => (
              <tr key={b.id_bitacora} className="border-b">
                <td className="p-3">{b.fecha_hora}</td>
                <td className="p-3 font-semibold">{b.nombre_usuario || 'Sistema'}</td>
                <td className="p-3 font-bold text-blue-600">{b.accion}</td>
                <td className="p-3">{b.tabla_afectada}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
  );
}

     
