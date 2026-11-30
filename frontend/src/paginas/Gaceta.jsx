import { useEffect, useState } from 'react';
import { BookOpen, ShieldCheck, CheckCircle, AlertTriangle } from 'lucide-react';
import api from '../api';

export default function Gaceta({ usuario, rol }) {
  const [datos, setDatos] = useState({ instrumentos: [], fiscalizacion: [], bitacora: [] });
  const [mensaje, setMensaje] = useState('');

  const cargar = async () => {
    const res = await api.get('/gaceta');
    setDatos(res.data);
  };

  useEffect(() => { cargar(); }, []);

  const publicar = async (id) => {
    const res = await api.put(`/gaceta/publicar/${id}`, { id_usuario: usuario?.id_usuario });
    setMensaje(res.data.mensaje);
    cargar();
  };

  const dejarSinEfecto = async (id) => {
    const motivo = prompt('Ingrese el motivo o decisión plenaria que deja sin efecto este instrumento:');
    if (!motivo) return;
    const res = await api.put(`/gaceta/vigencia/${id}`, {
      estado: 'Sin efecto',
      motivo,
      id_usuario: usuario?.id_usuario,
    });
    setMensaje(res.data.mensaje);
    cargar();
  };

  const esSecretario = rol?.rol_nombre === 'Secretario';

  return (
    <div className="space-y-6">
      <div>
        <h2 className="text-2xl font-bold">CU7: Gaceta Oficial, Fiscalización y Auditoría</h2>
        <p className="text-sm opacity-75">Publicaciones oficiales del Consejo Facultativo, control PIE/PIO y bitácora inalterable</p>
      </div>

      {mensaje && <div className="p-3 rounded-lg bg-green-100 text-green-900 text-sm font-medium">{mensaje}</div>}

      {/* Resoluciones y Homenajes */}
      <div className="p-5 rounded-xl shadow border border-slate-200/60" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <h3 className="font-bold text-lg mb-3 flex items-center gap-2"><BookOpen size={20} /> Instrumentos Normativos en Gaceta</h3>
        <div className="space-y-3">
          {datos.instrumentos.map((inst) => (
            <div key={inst.id_instrumento} className="p-4 rounded-lg border flex flex-wrap justify-between items-start gap-4">
              <div className="max-w-2xl">
                <div className="flex items-center gap-2 mb-1">
                  <span className="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-xs font-bold">
                    {inst.tipo} N° {inst.numero_anual}/{inst.gestion_anio}
                  </span>
                  <span className={`px-2 py-0.5 rounded text-xs font-bold ${inst.estado === 'Vigente' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}>
                    {inst.estado}
                  </span>
                </div>
                <h4 className="font-bold text-base">{inst.titulo}</h4>
                <p className="text-xs opacity-80 mt-1">{inst.contenido}</p>
                {inst.ruta_archivo && (
                 <a
                href={`http://127.0.0.1:8000/api/archivo/${inst.ruta_archivo}`}
                target="_blank"
                rel="noreferrer"
                className="inline-block mt-2 text-xs font-bold text-blue-600 underline"
                >
                📄 Ver / Descargar PDF Oficial
                </a>
            )}

              </div>

              {esSecretario && (
                <div className="flex gap-2">
                  {!inst.publicado_gaceta && (
                    <button onClick={() => publicar(inst.id_instrumento)} className="bg-green-600 text-white px-3 py-1.5 rounded text-xs font-semibold flex items-center gap-1">
                      <CheckCircle size={14} /> Publicar
                    </button>
                  )}
                  {inst.estado === 'Vigente' && (
                    <button onClick={() => dejarSinEfecto(inst.id_instrumento)} className="bg-amber-600 text-white px-3 py-1.5 rounded text-xs font-semibold flex items-center gap-1">
                      <AlertTriangle size={14} /> Dejar sin efecto
                    </button>
                  )}
                </div>
              )}
            </div>
          ))}
        </div>
      </div>

      {/* Bitácora de Auditoría */}
      {usuario && (
        <div className="p-5 rounded-xl shadow border border-slate-200/60" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold text-lg mb-3 flex items-center gap-2"><ShieldCheck size={20} /> Bitácora de Auditoría del Sistema</h3>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b opacity-70">
                  <th className="py-2">Fecha/Hora</th>
                  <th>Usuario</th>
                  <th>Módulo</th>
                  <th>Acción</th>
                  <th>Detalle</th>
                </tr>
              </thead>
              <tbody>
                {datos.bitacora.map((b) => (
                  <tr key={b.id_bitacora} className="border-b">
                    <td className="py-2">{b.fecha_registro}</td>
                    <td className="font-semibold">{b.nombre_usuario || 'Sistema'}</td>
                    <td>{b.modulo}</td>
                    <td>{b.accion}</td>
                    <td>{b.detalle}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
