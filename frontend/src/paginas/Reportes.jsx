import { useEffect, useState } from 'react';
import { BarChart, Bar, XAxis, YAxis, Tooltip, ResponsiveContainer, PieChart, Pie, Cell } from 'recharts';
import { Printer } from 'lucide-react';
import api from '../api';

const COLORES = ['#2563eb', '#16a34a', '#ea580c', '#64748b'];

export default function Reportes() {
  const [data, setData] = useState(null);

  useEffect(() => {
    api.get('/reportes/estadisticas').then((res) => setData(res.data));
  }, []);

  if (!data) return <p className="p-4">Generando estadísticas del Consejo...</p>;

  return (
    <div className="space-y-6">
      <div className="flex justify-between items-center">
        <div>
          <h2 className="text-2xl font-bold">CU8: Reportes y Estadísticas Institucionales</h2>
          <p className="text-sm opacity-75">Indicadores de sesiones, votaciones, instrumentos y visitas al portal</p>
        </div>
        <button onClick={() => window.print()} className="bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center gap-2">
          <Printer size={16} /> Imprimir / Guardar PDF
        </button>
      </div>

      {/* Tarjetas KPI */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div className="p-4 rounded-xl shadow border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs opacity-70">Sesiones Registradas</p>
          <p className="text-2xl font-bold mt-1">{data.resumen.total_sesiones}</p>
        </div>
        <div className="p-4 rounded-xl shadow border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs opacity-70">Consejeros Vigentes</p>
          <p className="text-2xl font-bold mt-1">{data.resumen.total_consejeros}</p>
        </div>
        <div className="p-4 rounded-xl shadow border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs opacity-70">Resoluciones / Homenajes</p>
          <p className="text-2xl font-bold mt-1">{data.resumen.total_resoluciones}</p>
        </div>
        <div className="p-4 rounded-xl shadow border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <p className="text-xs opacity-70">Visitas Totales Portal</p>
          <p className="text-2xl font-bold mt-1">{data.resumen.total_visitas}</p>
        </div>
      </div>

      {/* Gráficos */}
      <div className="grid md:grid-cols-2 gap-6">
        <div className="p-5 rounded-xl shadow border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold mb-4">Distribución de Votos Emitidos</h3>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={data.votos_tipo}>
                <XAxis dataKey="nombre" />
                <YAxis allowDecimals={false} />
                <Tooltip />
                <Bar dataKey="cantidad" fill="#2563eb" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="p-5 rounded-xl shadow border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
          <h3 className="font-bold mb-4">Visitas por Módulo del Sistema</h3>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <PieChart>
                <Pie data={data.visitas_paginas} dataKey="visitas" nameKey="titulo_pagina" outerRadius={85} label>
                  {data.visitas_paginas.map((_, index) => (
                    <Cell key={index} fill={COLORES[index % COLORES.length]} />
                  ))}
                </Pie>
                <Tooltip />
              </PieChart>
            </ResponsiveContainer>
          </div>
        </div>
      </div>
    </div>
  );
}
