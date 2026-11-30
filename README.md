# Sistema de Gestión del Honorable Consejo Facultativo (FICCT - UAGRM)
**Materia:** Tecnología Web (INF513) — **Grupo:** `grupo07sc`

## Enlaces del Proyecto
* **Sistema en Producción:http://tecnoweb.org.bo/inf513/grupo07sc/proyecto2/login

---

## Credenciales de Acceso para Pruebas (Por Rol)

| Rol del Sistema | Usuario | Contraseña | Módulos Habilitados |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin` | `12345678` | Acceso total (`CU1` a `CU8`) |
| **Secretario** | `secretario` | `12345678` | Gestión integral (`CU1` a `CU8`) |
| **Presidente** | `presidente` | `12345678` | Miembros, Convocatorias, Votaciones, Resoluciones, Gaceta, Reportes |
| **Consejero** | `consejero1` | `12345678` | Convocatorias, Correspondencia, Votaciones, Resoluciones, Gaceta, Reportes |

---

## Arquitectura y Estructura del Repositorio
* **`backend/`**: API REST desarrollada en **Laravel** conectada a PostgreSQL (`db_grupo07sc`).
* **`frontend/`**: Aplicación SPA desarrollada en **React + Vite + Tailwind CSS**.
* **`documentacion/`**: Informe técnico, diagrama de clases UML (Enterprise Architect) y respaldo SQL de la base de datos.

## Instalación Local (Opcional)
1. **Backend:** Copiar `backend/.env.example` a `backend/.env`, configurar las credenciales de PostgreSQL y ejecutar `composer install` y `php artisan serve`.
2. **Frontend:** Entrar a `frontend/`, ejecutar `npm install` y `npm run dev`.

3. ## Documentación y Presentación
* **Informe Técnico Completo (PDF):** [Ver Documentación PDF](./documentacion/Informe%20Consejo%20Proyecto%20Final%20-%20via%20Web.pdf)
* **Diapositivas de Defensa (PPTX):** [Descargar Diapositivas](./documentacion/Presentacion_Consejo_Facultativo_FICCT_con_guion.pptx)

