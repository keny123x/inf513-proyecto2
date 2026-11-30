import { useEffect, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { Search, Sun, Moon, Eye, LogOut, BookOpen, Menu } from 'lucide-react';
import api from '../api';

export default function Layout({ children, usuario, rol, menu, onLogout }) {
  const [tema, setTema] = useState(usuario?.tema_preferido || 'adultos');
  const [oscuro, setOscuro] = useState(Boolean(usuario?.modo_oscuro));
  const [contraste, setContraste] = useState(false);
  const [fuente, setFuente] = useState(16);
  const [busqueda, setBusqueda] = useState('');
  const [resultados, setResultados] = useState([]);
  const [visitas, setVisitas] = useState(0);
  const [menuAbierto, setMenuAbierto] = useState(true);

  const location = useLocation();
  const navigate = useNavigate();

  useEffect(() => {
    document.body.className = `tema-${tema} ${oscuro ? 'modo-oscuro' : ''} ${contraste ? 'alto-contraste' : ''}`;
    document.documentElement.style.setProperty('--fuente-base', `${fuente}px`);
  }, [tema, oscuro, contraste, fuente]);

  useEffect(() => {
    api.post('/visitas', { ruta: location.pathname, titulo: document.title })
      .then((res) => setVisitas(res.data.visitas))
      .catch(() => {});
  }, [location.pathname]);

  const cambiarTema = (nuevoTema, nuevoOscuro = oscuro) => {
    setTema(nuevoTema);
    setOscuro(nuevoOscuro);
    if (usuario?.id_usuario) {
      api.put(`/usuarios/${usuario.id_usuario}/preferencias`, {
        tema_preferido: nuevoTema,
        modo_oscuro: nuevoOscuro,
      }).catch(() => {});
    }
  };

  const buscarGlobal = async (texto) => {
    setBusqueda(texto);
    if (texto.trim().length < 2) {
      setResultados([]);
      return;
    }
    try {
      const res = await api.get(`/buscar?q=${encodeURIComponent(texto)}`);
      setResultados(res.data.resultados || []);
    } catch {
      setResultados([]);
    }
  };
    return (
    <div className="min-h-screen flex flex-col">
      {/* Barra Superior */}
      <header style={{ backgroundColor: 'var(--color-primario)' }} className="text-white px-4 py-3 shadow-md flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-3">
          <button onClick={() => setMenuAbierto(!menuAbierto)} className="p-1.5 rounded hover:bg-white/20">
            <Menu size={22} />
          </button>
          <div>
            <h1 className="font-bold text-lg leading-tight">Consejo Facultativo – FICCT</h1>
            <p className="text-xs opacity-80">UAGRM • {rol?.rol_nombre || 'Portal Público'}</p>
          </div>
        </div>

        {/* Buscador Global */}
        <div className="relative w-full md:w-80 text-slate-900">
          <div className="flex items-center bg-white rounded-lg px-3 py-1.5">
            <Search size={16} className="text-slate-400 mr-2" />
            <input
              type="text"
              value={busqueda}
              onChange={(e) => buscarGlobal(e.target.value)}
              placeholder="Buscar resolución, HR, sesión..."
              className="w-full text-sm outline-none bg-transparent"
            />
          </div>
          {resultados.length > 0 && (
            <div className="absolute left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border z-50 max-h-60 overflow-y-auto">
              {resultados.map((r, i) => (
                <button
                  key={i}
                  onClick={() => { setResultados([]); setBusqueda(''); navigate(r.ruta); }}
                  className="w-full text-left px-3 py-2 hover:bg-slate-100 border-b text-xs"
                >
                  <span className="font-bold text-blue-700">[{r.categoria}]</span> {r.titulo}
                </button>
              ))}
            </div>
          )}
        </div>

        {/* Controles de Tema y Accesibilidad */}
        <div className="flex items-center gap-2 text-xs">
          <select
            value={tema}
            onChange={(e) => cambiarTema(e.target.value)}
            className="bg-white/20 text-white border border-white/30 rounded px-2 py-1 outline-none"
          >
            <option value="ninos" className="text-slate-900">Tema Niños</option>
            <option value="jovenes" className="text-slate-900">Tema Jóvenes</option>
            <option value="adultos" className="text-slate-900">Tema Adultos</option>
          </select>

          <button onClick={() => cambiarTema(tema, !oscuro)} title="Modo Día/Noche" className="p-1.5 rounded bg-white/20 hover:bg-white/30">
            {oscuro ? <Sun size={16} /> : <Moon size={16} />}
          </button>

          <button onClick={() => setFuente(Math.max(13, fuente - 1))} className="px-2 py-1 rounded bg-white/20 font-bold">A-</button>
          <button onClick={() => setFuente(Math.min(20, fuente + 1))} className="px-2 py-1 rounded bg-white/20 font-bold">A+</button>

          <button onClick={() => setContraste(!contraste)} title="Alto Contraste" className="p-1.5 rounded bg-white/20 hover:bg-white/30">
            <Eye size={16} />
          </button>

          {usuario ? (
            <button onClick={onLogout} className="flex items-center gap-1 bg-red-600 hover:bg-red-700 px-2.5 py-1 rounded font-semibold">
              <LogOut size={14} /> Salir
            </button>
          ) : (
            <Link to="/login" className="bg-white text-slate-900 px-3 py-1 rounded font-semibold">Ingresar</Link>
          )}
        </div>
      </header>

      {/* Cuerpo Principal */}
      <div className="flex flex-1">
        {menuAbierto && (
          <aside style={{ backgroundColor: 'var(--bg-tarjeta)' }} className="w-64 border-r border-slate-200/50 p-4 flex flex-col gap-1.5 shadow-sm">
            <p className="text-xs font-bold uppercase opacity-60 mb-2">Menú del Sistema</p>
            <Link
              to="/"
              className={`flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium ${location.pathname === '/' ? 'bg-blue-600 text-white' : 'hover:bg-slate-200/50'}`}
            >
              <BookOpen size={16} /> Gaceta Pública
            </Link>
            {(JSON.parse(localStorage.getItem('sesion_consejo') || '{}').menus || []).map((item) => (
              <Link
                key={item.id_permiso_menu}
                to={item.ruta_vista}
                className={`flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium ${location.pathname === item.ruta_vista ? 'bg-blue-600 text-white' : 'hover:bg-slate-200/50'}`}
              >
                <span>{item.titulo}</span>
              </Link>
            ))}
          </aside>
        )}

        <main className="flex-1 p-6 overflow-x-auto">{children}</main>
      </div>

      {/* Footer con Contador de Visitas Persistente */}
      <footer style={{ backgroundColor: 'var(--bg-tarjeta)' }} className="border-t border-slate-200/50 px-6 py-3 text-xs flex flex-wrap justify-between items-center opacity-80">
        <span>© 2026 Honorable Consejo Facultativo – FICCT (UAGRM) • Grupo #07</span>
        <span className="font-semibold">Visitas en esta página ({location.pathname}): {visitas}</span>
      </footer>
    </div>
  );
}

