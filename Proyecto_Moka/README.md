# ☕ MOKA CAFÉ — Plataforma Web para la Gestión de una Cafetería

**Materia:** Programación Web Avanzada  
**Alumna:** Cynthia Márquez Hernández (`23ISC004`)  
**Docente:** Ing. José Germán Ramírez Hernández  
**Institución:** Instituto Tecnológico Superior de Tamazunchale — Ingeniería en Sistemas Computacionales  

---

## 1. Descripción del Proyecto

**Moka Café** es una aplicación web Full Stack diseñada para centralizar y administrar las operaciones de una cafetería: usuarios, roles, empleados, clientes, categorías, productos con recetas de insumos, menú interactivo, pedidos, tablero de preparación en barra/cocina, control visual de mesas, reservaciones sin traslape de horario, pagos con ticket imprimible, inventario con alertas de stock mínimo, promociones, reseñas de 1 a 5 estrellas y reportes ejecutivos exportables a **PDF** y **Excel**.

El proyecto integra en una sola plataforma las **4 Unidades** de la materia:
* **Unidad 1 (Framework del lado del cliente):** **Vue.js 3** (Composition API, Vue Router, componentes reutilizables con `props` y `$emit`, directivas `v-if`, `v-else`, `v-for`, `v-model`, `v-show`, `v-bind`, `v-on` y diseño responsivo en **Bootstrap 5**).
* **Unidad 2 (Comunicación asíncrona AJAX):** **Fetch API** e intercambio de datos en formato **JSON** uniforme (`{ "success": true|false, "message": "...", "data": {...} }`) con notificaciones en **SweetAlert2**.
* **Unidad 3 (Patrón de diseño MVC):** Separación estructurada en **19 Modelos**, **Vistas/Componentes Vue.js 3** y **17 Controladores**.
* **Unidad 4 (Framework del lado del servidor):** **CodeIgniter 4** conectado a **MySQL (`moka_cafe_db` con 18 tablas relacionales)**, rutas RESTful, filtro de sesiones y permisos por rol (`AuthRoleFilter`), gráficas en **Chart.js** y exportación con **FPDF**.

---

## 2. Estructura del Proyecto

```text
Proyecto_Moka/
├── backend/                  # Framework Backend: CodeIgniter 4 (MVC, API JSON, FPDF)
│   ├── app/
│   │   ├── Config/           # Configuración de App, Database, Filters y Routes.php
│   │   ├── Controllers/Api/  # 17 Controladores MVC RESTful JSON
│   │   ├── Filters/          # AuthRoleFilter.php (Protección RN-04 y Timeout 30m RN-07)
│   │   ├── Models/           # 19 Modelos MVC para las 18 tablas de moka_cafe_db
│   │   └── Views/app.php     # Contenedor principal que monta el bundle de Vue.js 3
│   ├── public/
│   │   ├── assets/           # Paquete compilado de Vue.js 3 (moka-app.js y moka-app.css)
│   │   └── uploads/productos/# Imágenes de productos del menú
│   └── .env                  # Configuración de conexión a MySQL y sesiones
├── frontend/                 # Framework Frontend: Vue.js 3 + Vite + Bootstrap 5 + Chart.js
│   ├── src/
│   │   ├── assets/css/       # Tema visual Moka Café (moka-theme.css)
│   │   ├── components/       # SidebarNav, TopHeader, StatCard, MesaCard, StarRating
│   │   ├── router/           # Vue Router con guardias de navegación por rol (RN-04)
│   │   ├── services/api.js   # Cliente centralizado Fetch API (AJAX / JSON)
│   │   ├── stores/auth.js    # Estado reactivo de sesión y permisos
│   │   └── views/            # 15 Vistas reactivas para todos los módulos del sistema
│   ├── package.json
│   └── vite.config.js
├── database/
│   ├── moka_cafe_db.sql      # Esquema DDL de las 18 tablas relacionales
│   ├── moka_cafe_seed.sql    # Datos semilla iniciales con contraseñas en hash Bcrypt
│   ├── instalar_bd.php       # Instalador automático de la base de datos
│   └── verificar_sistema_mvc.php # Suite de verificación integral (Etapa 7)
├── docs/
│   ├── DOCUMENTACION_FINAL_MOKA_CAFE.md
│   └── GUIA_EVIDENCIAS_Y_EXPOSICION.md
└── index.php                 # Redirección directa para apertura en XAMPP Apache
```

---

## 3. Requisitos e Instalación Paso a Paso

### Paso 1: Importar y verificar la Base de Datos MySQL (`moka_cafe_db`)
Asegúrate de que el servicio **MySQL** esté activo y ejecuta desde la raíz del proyecto:
```powershell
php database/instalar_bd.php
```
*(También puedes abrir `database/moka_cafe_db.sql` y `database/moka_cafe_seed.sql` en **MySQL Workbench** y ejecutarlos directamente).*

### Paso 2: Ejecutar el Sistema Web
Puedes iniciar el sistema de dos maneras:

* **Opción A — Servidor integrado de CodeIgniter 4:**
  ```powershell
  cd backend
  php spark serve
  ```
  Luego abre en tu navegador: **http://localhost:8080**

* **Opción B — Servidor Apache de XAMPP:**
  Inicia **Apache** en el Panel de Control de XAMPP y abre en tu navegador:
  **http://localhost/PROG_WEB_AVANZADO/UNIDAD_4/Proyecto_Moka/**

*(Opcional: Si modificas archivos `.vue` en `frontend/src/`, ejecuta `npm.cmd run build --prefix frontend` para actualizar el paquete en `backend/public/assets/` o `npm.cmd run dev --prefix frontend` para modo desarrollo).*

---

## 4. Cuentas de Prueba por Rol (Contraseña para todas: `Moka2026`)

| Rol (`RN-03`) | Correo Electrónico | Contraseña | Permisos Principales (`RN-04`) |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin@mokacafe.com` | `Moka2026` | Acceso total: Usuarios, productos, categorías, promociones, inventario, mesas, pedidos, pagos y reportes PDF/Excel. |
| **Mesero** | `mesero@mokacafe.com` | `Moka2026` | Clientes, creación de pedidos, control de mesas, reservaciones y cobro en caja. |
| **Cocina** | `cocina@mokacafe.com` | `Moka2026` | Tablero de pedidos pendientes y avance de estados de preparación (`RN-17`, `RN-29`). |
| **Encargado de inventario** | `inventario@mokacafe.com` | `Moka2026` | Ingredientes, registro de entradas/salidas y monitoreo de alertas de stock mínimo (`RN-27`). |
| **Cliente** | `cliente@mokacafe.com` | `Moka2026` | Consulta del menú con promociones vigentes, reservaciones de mesa y reseñas de 1 a 5 estrellas (`RN-30`). |
