import { useEffect, useState } from 'react';
import api from '../api';

export function Correspondencia({ usuario, rol }) {
  const esSecretaria = ['Secretario', 'Presidente'].includes(rol?.rol_nombre);
  const [lista, setLista] = useState([]);
  const [form, setForm] = useState({ remitente: '', referencia: '', tipo_peticion: 'Normal', es_urgente: false });
  const [msg, setMsg] = useState('');

  const cargar = () => api.get('/correspondencia').then((r) => setLista(r.data));
  useEffect(() => { cargar(); }, []);

  const guardar = async (e) => {
    e.preventDefault();
    const res = await api.post('/correspondencia', { ...form, id_usuario: usuario?.id_usuario });
    setMsg(res.data.mensaje);
    setForm({ remitente: '', referencia: '', tipo_peticion: 'Normal', es_urgente: false });
    cargar();
  };

  const derivar = async (id, destino) => {
    const res = await api.put(`/correspondencia/${id}/derivar`, { id_unidad_destino: destino, id_usuario: usuario?.id_usuario });
    setMsg(res.data.mensaje);
    cargar();
  };

  const agendar = async (id) => {
    const res = await api.post(`/correspondencia/${id}/agendar`);
    setMsg(res.data.mensaje);
    cargar();
  };

    return (
    <div className="space-y-6">
      <h2 className="text-2xl font-bold">
        {esSecretaria ? 'CU4: Workflow Correspondencia, Hojas de Ruta y Orden del Día' : 'CU4: Documentos y Trámites Agendados en Sesión'}
      </h2>
      {msg && <div className="p-3 rounded bg-green-100 text-green-900 text-sm font-medium">{msg}</div>}

      {/* Solo Secretaría y Presidencia pueden registrar correspondencia */}
      {esSecretaria && (
        <form onSubmit={guardar} className="p-4 rounded-xl border grid md:grid-cols-3 gap-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <input placeholder="Remitente" value={form.remitente} onChange={(e) => setForm({ ...form, remitente: e.target.value })} className="border rounded p-2 text-sm text-slate-900 bg-white" required />
          <input placeholder="Referencia / Asunto" value={form.referencia} onChange={(e) => setForm({ ...form, referencia: e.target.value })} className="border rounded p-2 text-sm text-slate-900 bg-white" required />
          <select value={form.tipo_peticion} onChange={(e) => setForm({ ...form, tipo_peticion: e.target.value })} className="border rounded p-2 text-sm text-slate-900 bg-white">
            <option value="Normal">Trámite Normal</option>
            <option value="PIE">Petición Informe Escrito (PIE)</option>
            <option value="PIO">Petición Informe Oral (PIO)</option>
          </select>
          <button type="submit" className="md:col-span-3 bg-blue-600 text-white py-2 rounded font-semibold text-sm">1. Registrar Ingreso y Generar Hoja de Ruta</button>
        </form>
      )}

      <div className="p-4 rounded-xl border overflow-x-auto" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <table className="w-full text-left text-xs">
          <thead>
            <tr className="border-b opacity-70">
              <th className="py-2">N° HR</th>
              <th>Tipo</th>
              <th>Remitente</th>
              <th>Referencia</th>
              <th>Unidad Actual</th>
              <th>Estado</th>
              {esSecretaria && <th>Acciones Workflow</th>}
            </tr>
          </thead>
          <tbody>
            {lista.map((h) => (
              <tr key={h.id_hoja_de_ruta} className="border-b">
                <td className="py-2.5 font-bold">{h.numero_hr}</td>
                <td><span className="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-bold">{h.tipo_peticion}</span></td>
                <td>{h.remitente}</td>
                <td>{h.referencia}</td>
                <td>{h.unidad_actual}</td>
                <td><span className="font-semibold">{h.estado}</span></td>
                {esSecretaria && (
                  <td className="space-x-1.5 py-2">
                    <button onClick={() => derivar(h.id_hoja_de_ruta, 3)} className="bg-amber-600 text-white px-2 py-1 rounded">A Comisión</button>
                    <button onClick={() => derivar(h.id_hoja_de_ruta, 2)} className="bg-indigo-600 text-white px-2 py-1 rounded">A Secretaría</button>
                    <button onClick={() => agendar(h.id_hoja_de_ruta)} className="bg-green-600 text-white px-2 py-1 rounded">Agendar Plenaria</button>
                    <button
                      onClick={async () => {
                        try {
                          const r = await api.post(`/hr/${h.id_hoja_de_ruta}/derivar-paralela`, { id_unidad_destino: 3 });
                          setMsg(r.data.mensaje); cargar();
                        } catch (e) { setMsg(e.response?.data?.mensaje); }
                      }}
                      className="bg-purple-600 text-white px-2 py-1 rounded"
                    >
                      Derivada Paralela
                    </button>
                    <button
                      onClick={async () => {
                        try {
                          const r = await api.put(`/hr/${h.id_hoja_de_ruta}/consolidar`, { id_usuario: usuario?.id_usuario });
                          setMsg(r.data.mensaje); cargar();
                        } catch (e) { setMsg(e.response?.data?.mensaje); }
                      }}
                      className="bg-slate-700 text-white px-2 py-1 rounded"
                    >
                      Consolidar
                    </button>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}



export function Resoluciones({ usuario }) {
  const [datos, setDatos] = useState({ decisiones: [], instrumentos: [] });
  const [form, setForm] = useState({ tipo: 'Resolucion', titulo: '', contenido: '', id_decision_origen: 1 });
  const [archivoPdf, setArchivoPdf] = useState(null);
  const [actasData, setActasData] = useState({ actas: [], sesiones: [] });
  const [actaForm, setActaForm] = useState({ id_sesion: 1, codigo: 'ACTA-SO-015/2026', contenido_resumen: '' });
  const [actaPdf, setActaPdf] = useState(null);
  const [msg, setMsg] = useState('');

  const cargar = () => {
    api.get('/resoluciones').then((r) => {
      setDatos(r.data);
      if (r.data.decisiones?.length) {
        setForm((p) => ({ ...p, id_decision_origen: r.data.decisiones.id_decision_plenaria }));
      }
    });
    api.get('/actas').then((r) => {
      setActasData(r.data);
      if (r.data.sesiones?.length) {
        setActaForm((p) => ({ ...p, id_sesion: r.data.sesiones.id_sesion }));
      }
    });
  };
  useEffect(() => { cargar(); }, []);

  const reservarNumero = async (e) => {
    e.preventDefault();
    const res = await api.post('/instrumentos/preparar', form);
    setMsg(res.data.mensaje);
    setForm({ ...form, titulo: '', contenido: '' });
    cargar();
  };

  const emitirDirecto = async (e) => {
    e.preventDefault();
    const fd = new FormData();
    fd.append('tipo', form.tipo);
    fd.append('titulo', form.titulo);
    fd.append('contenido', form.contenido);
    fd.append('id_decision_origen', form.id_decision_origen);
    fd.append('id_usuario', usuario?.id_usuario || 3);
    if (archivoPdf) fd.append('archivo_pdf', archivoPdf);

    const res = await api.post('/instrumentos', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
    setMsg(res.data.mensaje);
    setForm({ ...form, titulo: '', contenido: '' });
    setArchivoPdf(null);
    cargar();
  };

  const subirPdfAReservado = async (id, file) => {
    if (!file) return;
    const fd = new FormData();
    fd.append('archivo_pdf', file);
    fd.append('id_usuario', usuario?.id_usuario || 3);
    const res = await api.post(`/instrumentos/${id}/emitir-pdf`, fd, { headers: { 'Content-Type': 'multipart/form-data' } });
    setMsg(res.data.mensaje);
    cargar();
  };

  const guardarActa = async (e) => {
    e.preventDefault();
    const fd = new FormData();
    fd.append('id_sesion', actaForm.id_sesion);
    fd.append('codigo', actaForm.codigo);
    fd.append('contenido_resumen', actaForm.contenido_resumen);
    fd.append('archivo_pdf', actaPdf);
    try {
      const res = await api.post('/actas', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
      setMsg(res.data.mensaje);
      setActaForm({ ...actaForm, contenido_resumen: '' });
      cargar();
    } catch (err) {
      setMsg(err.response?.data?.mensaje || 'Error al subir acta.');
    }
  };

  const aprobarActa = async (id) => {
    const res = await api.put(`/actas/${id}/aprobar`, { id_usuario: usuario?.id_usuario });
    setMsg(res.data.mensaje);
    cargar();
  };
return (
    <div className="space-y-6">
      <div>
        <h2 className="text-2xl font-bold">CU6: Resoluciones Facultativas, Homenajes y Actas (FICCT – UAGRM)</h2>
        <p className="text-xs opacity-75">Numeración anual separada (INS-02), reserva previa de correlativo (REV-02) y control de Actas (ACT-01..04)</p>
      </div>

      {msg && <div className="p-3 rounded bg-green-100 text-green-900 text-sm font-medium">{msg}</div>}

      <form onSubmit={emitirDirecto} className="p-4 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold text-sm">1. Preparación y Emisión de Instrumento Normativo (vinculado a Decisión Plenaria)</h3>
        <div className="grid md:grid-cols-3 gap-3">
          <select value={form.id_decision_origen} onChange={(e) => setForm({ ...form, id_decision_origen: Number(e.target.value) })} className="border rounded p-2 text-sm text-slate-900 bg-white">
            {datos.decisiones.map((d) => (
              <option key={d.id_decision_plenaria} value={d.id_decision_plenaria}>
                Decisión #{d.id_decision_plenaria} ({d.resultado}): {d.resumen_acuerdo.slice(0, 40)}...
              </option>
            ))}
          </select>
          <select value={form.tipo} onChange={(e) => setForm({ ...form, tipo: e.target.value })} className="border rounded p-2 text-sm text-slate-900 bg-white">
            <option value="Resolucion">Resolución Facultativa</option>
            <option value="Homenaje">Homenaje / Reconocimiento</option>
          </select>
          <input placeholder="Título oficial del instrumento" value={form.titulo} onChange={(e) => setForm({ ...form, titulo: e.target.value })} className="border rounded p-2 text-sm text-slate-900 bg-white" required />
        </div>
        <textarea placeholder="POR TANTO, EL HONORABLE CONSEJO FACULTATIVO DE LA FICCT RESUELVE: ..." rows={2} value={form.contenido} onChange={(e) => setForm({ ...form, contenido: e.target.value })} className="w-full border rounded p-2 text-sm text-slate-900 bg-white" required />

        <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
          <input type="file" accept="application/pdf" onChange={(e) => setArchivoPdf(e.target.files)} className="text-sm" />
          <div className="flex gap-2">
            <button type="button" onClick={reservarNumero} className="bg-amber-600 text-white px-3 py-2 rounded font-semibold text-xs">
              Reservar Correlativo sin PDF (REV-02)
            </button>
            <button type="submit" disabled={!archivoPdf} className="bg-blue-600 disabled:opacity-50 text-white px-4 py-2 rounded font-semibold text-xs">
              Emitir con PDF Firmado (INS-03)
            </button>
          </div>
        </div>

        <div className="space-y-2 pt-3 border-t">
          <p className="text-xs font-bold uppercase opacity-70">Instrumentos Numerados de la Gestión:</p>
          {datos.instrumentos.map((inst) => (
            <div key={inst.id_instrumento} className="p-2.5 border rounded flex flex-wrap justify-between items-center gap-2 text-xs">
              <div>
                <span className="font-bold">{inst.tipo} N° {inst.numero_anual}/{inst.gestion_anio}</span> — {inst.titulo}
                <span className={`ml-2 px-2 py-0.5 rounded font-bold ${inst.estado === 'Pendiente de emision' ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800'}`}>
                  {inst.estado}
                </span>
              </div>
              {inst.estado === 'Pendiente de emision' && (
                <label className="bg-blue-600 text-white px-2.5 py-1 rounded cursor-pointer font-semibold">
                  Subir PDF Firmado
                  <input type="file" accept="application/pdf" className="hidden" onChange={(e) => subirPdfAReservado(inst.id_instrumento, e.target.files)} />
                </label>
              )}
            </div>
          ))}
        </div>
      </form>

      <form onSubmit={guardarActa} className="p-4 rounded-xl border space-y-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold text-sm">2. Actas de Sesión del Consejo Facultativo (Reglas ACT-01 a ACT-04)</h3>
        <div className="grid md:grid-cols-3 gap-3">
          <select value={actaForm.id_sesion} onChange={(e) => setActaForm({ ...actaForm, id_sesion: Number(e.target.value) })} className="border rounded p-2 text-sm text-slate-900 bg-white">
            {actasData.sesiones.map((s) => (
              <option key={s.id_sesion} value={s.id_sesion}>Sesión {s.numero_sesion}</option>
            ))}
          </select>
          <input placeholder="Código Acta (ej. ACTA-SO-015/2026)" value={actaForm.codigo} onChange={(e) => setActaForm({ ...actaForm, codigo: e.target.value })} className="border rounded p-2 text-sm text-slate-900 bg-white" required />
          <input type="file" accept="application/pdf" onChange={(e) => setActaPdf(e.target.files)} className="text-sm" required />
        </div>
        <input placeholder="Síntesis de puntos tratados y aprobados en el Acta" value={actaForm.contenido_resumen} onChange={(e) => setActaForm({ ...actaForm, contenido_resumen: e.target.value })} className="w-full border rounded p-2 text-sm text-slate-900 bg-white" required />
        <button type="submit" className="bg-indigo-600 text-white px-4 py-2 rounded font-semibold text-xs">Adjuntar / Reemplazar PDF de Acta Pendiente</button>

        <div className="space-y-2 pt-3 border-t">
          {actasData.actas.map((a) => (
            <div key={a.id_acta} className="p-3 border rounded flex justify-between items-center text-xs">
              <div>
                <p className="font-bold">
                  {a.codigo} — Sesión {a.numero_sesion}
                  <span className={`ml-2 px-2 py-0.5 rounded ${a.estado === 'Aprobada' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'}`}>
                    {a.estado}
                  </span>
                </p>
                <p className="opacity-80 mt-0.5">{a.contenido_resumen}</p>
                {a.ruta_pdf && (
                  <a href={`${api.defaults.baseURL}/archivo/${a.ruta_pdf}`} target="_blank" rel="noreferrer" className="text-blue-600 underline font-bold mt-1 inline-block">
                    📄 Ver / Descargar PDF del Acta
                  </a>
                )}
              </div>
              {a.estado !== 'Aprobada' && (
                <button type="button" onClick={() => aprobarActa(a.id_acta)} className="bg-green-600 text-white px-3 py-1.5 rounded font-semibold">
                  Aprobar Acta en Sesión (ACT-04)
                </button>
              )}
            </div>
          ))}
        </div>
      </form>
    </div>
  );
}

