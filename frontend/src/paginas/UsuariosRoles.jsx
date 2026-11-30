import { useEffect, useState } from 'react';
import api from '../api';

export default function UsuariosRoles() {
  const [usuarios, setUsuarios] = useState([]);
  const [roles, setRoles] = useState([]);
  const [msg, setMsg] = useState('');
  const [form, setForm] = useState({
    ci: '',
    nombre: '',
    apellido: '',
    nombre_usuario: '',
    correo: '',
    contrasena: '',
    id_rol: 4,
  });

  const cargar = () => {
    api.get('/usuarios').then((r) => {
      setUsuarios(r.data.usuarios || []);
      setRoles(r.data.roles || []);
    });
  };

  useEffect(() => { cargar(); }, []);

  const guardar = async (e) => {
    e.preventDefault();
    try {
      const res = await api.post('/usuarios', form);
      setMsg(res.data.mensaje);
      setForm({ ci: '', nombre: '', apellido: '', nombre_usuario: '', correo: '', contrasena: '', id_rol: 4 });
      cargar();
    } catch (err) {
      setMsg(err.response?.data?.message || err.response?.data?.mensaje || 'Error al registrar usuario.');
    }
  };

  const toggle = async (id) => {
    const res = await api.put(`/usuarios/${id}/estado`);
    setMsg(res.data.mensaje);
    cargar();
  };

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-bold">CU1: Gestión de Usuarios y Roles</h2>
      {msg && <div className="p-3 bg-blue-100 text-blue-900 rounded-lg text-sm font-medium">{msg}</div>}

      <form onSubmit={guardar} className="p-5 rounded-xl border grid md:grid-cols-3 gap-3" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <input placeholder="Documento de Identidad (opcional)" value={form.ci} onChange={(e) => setForm({ ...form, ci: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <input required placeholder="Nombres" value={form.nombre} onChange={(e) => setForm({ ...form, nombre: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <input required placeholder="Apellidos" value={form.apellido} onChange={(e) => setForm({ ...form, apellido: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <input required placeholder="Usuario (name)" value={form.nombre_usuario} onChange={(e) => setForm({ ...form, nombre_usuario: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <input required type="email" placeholder="Correo electrónico (email)" value={form.correo} onChange={(e) => setForm({ ...form, correo: e.target.value })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white" />
        <select value={form.id_rol} onChange={(e) => setForm({ ...form, id_rol: Number(e.target.value) })} className="border rounded-lg p-2 text-sm text-slate-900 bg-white">
           {(roles.length ? roles : [
            { id_rol: 1, rol_nombre: 'Administrador' },
            { id_rol: 2, rol_nombre: 'Presidente' },
            { id_rol: 3, rol_nombre: 'Secretario' },
            { id_rol: 4, rol_nombre: 'Consejero' },
          ]).map((r) => (
            <option key={r.id_rol} value={r.id_rol}>{r.rol_nombre || r.nombre}</option>
          ))}
        </select>
        <button className="md:col-span-3 bg-blue-600 text-white py-2 rounded-lg font-semibold text-sm hover:bg-blue-700">Registrar Usuario</button>
      </form>

      <div className="overflow-x-auto rounded-xl border" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
        <table className="w-full text-sm text-left">
          <thead className="border-b opacity-75">
            <tr>
              <th className="p-3">Doc. Identidad</th>
              <th className="p-3">Nombres y Apellidos</th>
              <th className="p-3">Usuario</th>
              <th className="p-3">Correo</th>
              <th className="p-3">Rol</th>
              <th className="p-3">Estado</th>
            </tr>
          </thead>
          <tbody>
            {usuarios.map((u) => (
              <tr key={u.id_usuario} className="border-b">
                <td className="p-3">{u.ci || '—'}</td>
                <td className="p-3 font-medium">{u.nombre} {u.apellido}</td>
                <td className="p-3">{u.nombre_usuario}</td>
                <td className="p-3">{u.correo}</td>
                <td className="p-3">{u.rol}</td>
                <td className="p-3">
                  <button onClick={() => toggle(u.id_usuario)} className={`px-2.5 py-1 rounded text-xs font-bold ${u.activo ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`}>
                    {u.activo ? 'Activo' : 'Inactivo'}
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
