# 📸 GUÍA DE EVIDENCIAS (CAPTURAS DE PANTALLA) Y GUION DE EXPOSICIÓN — MOKA CAFÉ

Este documento detalla las **17 capturas de pantalla** solicitadas para tu entrega final y el **guion paso a paso** para demostrar el cumplimiento de las **4 Unidades** durante tu presentación ante el docente.

---

## 1. Lista de las 17 Capturas de Pantalla que Debes Tomar

| # | Evidencia Solicitada | Qué Pantalla Abrir en Moka Café | Qué Aspecto del Proyecto Demuestra |
| :--- | :--- | :--- | :--- |
| **1** | **Inicio de sesión (`RF-02`)** | Pantalla `/#/login` con los 5 roles de prueba visibles y credenciales capturadas. | Autenticación de usuarios, diseño visual de cafetería y soporte de los 5 roles (`RN-03`). |
| **2** | **Dashboard General** | Pantalla `/#/dashboard` mostrando las 8 tarjetas KPI, las 2 gráficas de **Chart.js** y la tabla de alertas de stock bajo. | Consultas agregadas reales a MySQL (`SUM`, `COUNT`, `GROUP BY`) y visualización estadística. |
| **3** | **Formularios de registro (`RF-01`, `RF-03`)** | Formulario desplegado de **Nuevo Producto** en `/#/productos` (o **Nuevo Usuario** en `/#/usuarios`). | Formularios reactivos en Vue.js 3 con `v-model`, validaciones y subida de imagen (`FormData`). |
| **4** | **Consultas de información (`RF-05`, `RF-06`)** | Vista `/#/menu` filtrada por categoría o `/#/clientes` con el panel de **Historial del Cliente** abierto. | Consultas relacionales (`INNER JOIN` / `LEFT JOIN`) y tablas dinámicas con búsqueda en vivo. |
| **5** | **Edición de registros (`RF-04`)** | Formulario de edición de un producto o cliente con la alerta de éxito de **SweetAlert2**. | Operación `UPDATE` asíncrona que actualiza la fila en pantalla sin recargar la página. |
| **6** | **Eliminación o desactivación (`RN-12`)** | Alerta de confirmación al dar de **baja lógica (`inactivo`)** un producto, categoría, usuario o cliente. | Cumplimiento de la regla `RN-12` (baja lógica para conservar la integridad de reportes históricos). |
| **7** | **Comunicación mediante AJAX** | Pantalla de **Pedidos y Cocina** (`/#/pedidos`) con las herramientas de desarrollador (**F12 → Network → Fetch/XHR**) abiertas. | Peticiones HTTP asíncronas (`GET`, `POST`, `PUT`) ejecutadas con **Fetch API** sin recargar el navegador. |
| **8** | **Envío y recepción de JSON** | Pestaña **Network → Response / Payload** en el navegador al crear un pedido o producto. | Formato JSON estándar `{ "success": true, "message": "...", "data": { ... } }`. |
| **9** | **Componentes y funcionamiento de Vue.js 3** | Vista `/#/mvc-diagnostico` (o el código de `StatCard.vue`, `MesaCard.vue` y `StarRating.vue` en el editor). | Organización modular mediante componentes reutilizables con `props` y eventos `$emit` (Unidad 1). |
| **10** | **Uso de directivas y vinculación de datos** | Código fuente de `PedidosView.vue` o `LoginView.vue` mostrando `v-if`, `v-else`, `v-for`, `v-model`, `v-show`, `:class` y `@click`. | Uso real de directivas y reactividad de **Vue.js 3** (Unidad 1). |
| **11** | **Estructura MVC** | Explorador de archivos del IDE mostrando claramente las carpetas `backend/app/Models/`, `backend/app/Controllers/Api/`, `backend/app/Views/` y `frontend/src/views/`. | Separación limpia del patrón **Modelo-Vista-Controlador** (Unidad 3). |
| **12** | **Modelos de CodeIgniter 4** | Vista `/#/mvc-diagnostico` mostrando la tabla de los **18 Modelos conectados** junto con el archivo `PedidoModel.php` abierto. | Uso de `CodeIgniter\Model`, Query Builder y transacciones SQL (Unidades 3 y 4). |
| **13** | **Controladores de CodeIgniter 4** | Archivo `backend/app/Controllers/Api/PedidoController.php` o `AuthController.php` abierto en el editor. | Procesamiento de peticiones, validación de reglas de negocio (`RN-01` a `RN-31`) y retorno JSON. |
| **14** | **Rutas y Filtros del Framework** | Archivo `backend/app/Config/Routes.php` y `backend/app/Filters/AuthRoleFilter.php` abiertos en el editor. | Sistema de enrutamiento RESTful de **CodeIgniter 4** y protección por rol (`RN-04`, Unidad 4). |
| **15** | **Conexión con MySQL y 18 Tablas** | **MySQL Workbench** mostrando el esquema `moka_cafe_db` con sus 18 tablas (o la salida en terminal de `php database/verificar_sistema_mvc.php`). | Persistencia real en MySQL y contraseñas encriptadas con `$2y$10$...` (`RN-01`). |
| **16** | **Operaciones CRUD y Flujo Operativo** | El **Tablero Kanban de Cocina** (`/#/pedidos`) avanzando un pedido a *En preparación* (`RN-29`) y el **Ticket de Pago** en `/#/pagos` (`RF-09`). | Integración transaccional entre Pedidos, Mesas, Inventario y Pagos. |
| **17** | **Reportes, Gráficas y Exportación (`RF-15`)** | Vista `/#/reportes` con las gráficas de **Chart.js** y el archivo **PDF (`Reporte_Moka_Cafe_*.pdf`)** / **Excel (`.xls`)** descargado y abierto. | Generación de reportes ejecutivos filtrados por fecha en PDF (FPDF) y Excel. |

---

## 2. Cómo Demostrar Cada Unidad Durante la Presentación del Proyecto

Durante tu exposición ante el docente, puedes seguir este recorrido de **5 minutos** para demostrar las 4 unidades en vivo sobre una sola operación continua:

### Paso 1 — Demostrar la Unidad 1 (Framework del lado del cliente: Vue.js 3)
1. En la pantalla de Login (`/#/login`), muestra cómo al hacer clic en las pestañas **"Iniciar Sesión"** y **"Soy Cliente Nuevo"** la interfaz cambia instantáneamente gracias a las directivas `v-if` y `v-else` de Vue.js 3.
2. Inicia sesión como **Administrador** (`admin@mokacafe.com` / `Moka2026`) y después como **Cocina** (`cocina@mokacafe.com`): señala cómo el componente `SidebarNav.vue` filtra reactivamente el menú lateral según el rol autenticado (`RN-04`).
3. Entra a **Control de Mesas** (`/#/mesas`) o **Menú y Reseñas** (`/#/menu`) y menciona los componentes hijos reutilizables `MesaCard.vue`, `StatCard.vue` y `StarRating.vue` que reciben `props` y emiten eventos `$emit`.

### Paso 2 — Demostrar la Unidad 2 (Comunicación Asíncrona: AJAX, Fetch API y JSON)
1. Abre las herramientas de desarrollador del navegador (**F12 → pestaña Network → filtro Fetch/XHR**).
2. Entra a **Pedidos y Cocina → Nuevo Pedido** (`/#/pedidos`), agrega un *Cappuccino Moka* y un *Croissant de Mantequilla* al carrito y presiona **"Confirmar y Enviar a Cocina"**.
3. Señala en la pestaña **Network** la petición `POST /api/pedidos`, muestra el JSON enviado en *Payload* y la respuesta JSON recibida en *Response* (`{ "success": true, "message": "Pedido registrado correctamente.", "data": { ... } }`), destacando que la página jamás se recargó.

### Paso 3 — Demostrar la Unidad 3 (Patrón de Diseño MVC)
1. Entra en el menú lateral a **Arquitectura MVC (18 Modelos)** (`/#/mvc-diagnostico`).
2. Muestra la tabla que lista en vivo los **18 Modelos de CodeIgniter 4** conectados con las **18 tablas de `moka_cafe_db`**.
3. Explica el recorrido MVC del pedido que acabas de crear:
   * **Vista (`PedidosView.vue`):** Capturó los productos del carrito.
   * **Controlador (`PedidoController::guardar`):** Validó la sesión del mesero (`RN-14`) y los datos recibidos.
   * **Modelo (`PedidoModel::crearPedidoTransaccional`):** Consultó los precios reales en MySQL (`RN-15`), calculó subtotal, descuento y total (`RN-16`), insertó en `pedidos` y `detalle_pedido` y actualizó la mesa a `ocupada` (`RN-21`).

### Paso 4 — Demostrar la Unidad 4 (Framework Backend: CodeIgniter 4 + MySQL + Reportes)
1. En el **Tablero Cocina / Barra** (`/#/pedidos`), haz clic en **"Preparar (RN-29)"** sobre el nuevo pedido: muestra cómo CodeIgniter 4 ejecuta una transacción que descuenta automáticamente del inventario los ingredientes de la receta (`producto_ingrediente`) y registra la salida en `movimientos_inventario`.
2. Entra a **Pagos y Caja** (`/#/pagos`), cobra ese pedido en efectivo y muestra el **Comprobante de Pago** generado y cómo la mesa regresa a `disponible`.
3. Finalmente, entra a **Reportes y Gráficas** (`/#/reportes`), muestra cómo el nuevo pago ya se sumó en las gráficas de **Chart.js** y haz clic en **"Exportar PDF (FPDF)"** y **"Exportar Excel (.xls)"** para abrir los archivos descargados.
