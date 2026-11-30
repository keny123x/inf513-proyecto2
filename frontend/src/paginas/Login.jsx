import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../api';

export default function Login({ onLogin }) {
  const [nombreUsuario, setNombreUsuario] = useState('secretario');
  const [contrasena, setContrasena] = useState('12345678');
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(false);
  const navigate = useNavigate();

  const enviarLogin = async (e) => {
    e.preventDefault();
    setError('');
    setCargando(true);
    try {
      const res = await api.post('/login', { nombre_usuario: nombreUsuario, contrasena });
      onLogin(res.data);
      navigate(res.data.rol?.rol_nombre === 'Administrador' ? '/usuarios' : '/votaciones');
    } catch (err) {
      setError(err.response?.data?.mensaje || err.response?.data?.message || 'Credenciales incorrectas.');
    } finally {
      setCargando(false);
    }
  };

  return (
    <div className="max-w-md mx-auto mt-8 p-6 rounded-xl shadow-lg border border-slate-200/60" style={{ backgroundColor: 'var(--bg-tarjeta)' }}>
      <h2 className="text-xl font-bold mb-1">Acceso al Consejo Facultativo</h2>
      <p className="text-xs opacity-70 mb-4">FICCT – UAGRM • Solo personal y consejeros acreditados</p>

      {error && <div className="bg-red-100 text-red-700 p-3 rounded-lg text-xs mb-4">{error}</div>}

      <form onSubmit={enviarLogin} className="space-y-4">
        <div>
          <label className="block text-sm font-medium mb-1">Usuario</label>
          <input
            type="text"
            value={nombreUsuario}
            onChange={(e) => setNombreUsuario(e.target.value)}
            className="w-full border rounded-lg px-3 py-2 text-sm text-slate-900 bg-white"
            required
          />
        </div>
        <div>
          <label className="block text-sm font-medium mb-1">Contraseña</label>
          <input
            type="password"
            value={contrasena}
            onChange={(e) => setContrasena(e.target.value)}
            className="w-full border rounded-lg px-3 py-2 text-sm text-slate-900 bg-white"
            required
          />
        </div>
        <button
          type="submit"
          disabled={cargando}
          style={{ backgroundColor: 'var(--color-primario)' }}
          className="w-full text-white py-2.5 rounded-lg font-semibold"
        >
          {cargando ? 'Ingresando...' : 'Iniciar Sesión'}
        </button>
      </form>
    </div>
  );
}
