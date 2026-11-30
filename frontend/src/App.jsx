import { useState } from 'react';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import Layout from './componentes/Layout';
import Login from './paginas/Login';
import Votaciones from './paginas/Votaciones';
import Reportes from './paginas/Reportes';
import { Usuarios, Miembros, Convocatorias, Correspondencia, ResolucionesActas as Resoluciones, GacetaOficial as Gaceta } from './paginas/GestionConsejo';




export default function App() {
  const [sesion, setSesion] = useState(() => {
    const guardado = localStorage.getItem('sesion_consejo');
    return guardado ? JSON.parse(guardado) : { usuario: null, rol: null, menu: [] };
  });

  const manejarLogin = (datos) => {
    localStorage.setItem('sesion_consejo', JSON.stringify(datos));
    setSesion(datos);
  };

  const manejarLogout = () => {
    localStorage.removeItem('sesion_consejo');
    setSesion({ usuario: null, rol: null, menu: [] });
  };

  return (
    <BrowserRouter basename={import.meta.env.BASE_URL}>
      <Layout usuario={sesion.usuario} rol={sesion.rol} menu={sesion.menu} onLogout={manejarLogout}>
        <Routes>
          <Route path="/" element={<Navigate to={sesion.usuario ? '/gaceta' : '/login'} replace />} />
          <Route path="/login" element={<Login onLogin={manejarLogin} />} />
          <Route path="/usuarios" element={sesion.usuario ? <Usuarios /> : <Navigate to="/login" />} />
          <Route path="/miembros" element={sesion.usuario ? <Miembros /> : <Navigate to="/login" />} />
          <Route path="/convocatorias" element={sesion.usuario ? <Convocatorias /> : <Navigate to="/login" />} />
          <Route path="/correspondencia" element={sesion.usuario ? <Correspondencia usuario={sesion.usuario} /> : <Navigate to="/login" />} />
          <Route path="/votaciones" element={sesion.usuario ? <Votaciones rol={sesion.rol} /> : <Navigate to="/login" />} />
          <Route path="/resoluciones" element={sesion.usuario ? <Resoluciones /> : <Navigate to="/login" />} />
          <Route path="/gaceta" element={<Gaceta usuario={sesion.usuario} rol={sesion.rol} />} />
          <Route path="/auditoria" element={sesion.usuario ? <Gaceta usuario={sesion.usuario} rol={sesion.rol} /> : <Navigate to="/login" />} />
          <Route path="/reportes" element={sesion.usuario ? <Reportes /> : <Navigate to="/login" />} />
          <Route path="/correspondencia" element={sesion.usuario ? <Correspondencia usuario={sesion.usuario} rol={sesion.rol} /> : <Navigate to="/login" />} />
          <Route path="/convocatorias" element={sesion.usuario ? <Convocatorias rol={sesion.rol} /> : <Navigate to="/login" />} />




          <Route
  path="/usuarios"
  element={
    sesion.usuario && ['Administrador', 'Secretario'].includes(sesion.rol?.rol_nombre)
      ? <Usuarios />
      : <Navigate to="/gaceta" />
  }
/>
<Route
  path="/miembros"
  element={
    sesion.usuario && ['Administrador', 'Secretario', 'Presidente'].includes(sesion.rol?.rol_nombre)
      ? <Miembros />
      : <Navigate to="/gaceta" />
  }
/>

        </Routes>
      </Layout>
    </BrowserRouter>
  );
}
