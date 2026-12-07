# DOCUMENTACIÓN TÉCNICA DEL PROYECTO FINAL: MOKA CAFÉ

---

## 1. PORTADA

**TECNOLÓGICO NACIONAL DE MÉXICO**  
**INSTITUTO TECNOLÓGICO SUPERIOR DE TAMAZUNCHALE**  
**INGENIERÍA EN SISTEMAS COMPUTACIONALES**

* **Proyecto Final:** Desarrollo de una Plataforma Web para la Gestión de una Cafetería («Moka Café»)
* **Materia:** Programación Web Avanzada
* **Docente:** Ing. José Germán Ramírez Hernández
* **Alumna:** Cynthia Márquez Hernández (`23ISC004`)
* **Semestre:** Séptimo
* **Turno:** Matutino 2
* **Fecha de Entrega:** Noviembre de 2026

---

## 2. INTRODUCCIÓN

**Moka Café** es una plataforma web integral diseñada para administrar de forma centralizada las actividades operativas, comerciales y administrativas de una cafetería moderna. El sistema permite organizar el catálogo de productos y categorías, gestionar cuentas de usuarios por roles, administrar clientes y su historial de consumo, registrar pedidos desde las mesas o en mostrador, coordinar en tiempo real la preparación de órdenes en barra y cocina, controlar la disponibilidad de mesas y reservaciones, registrar pagos con emisión de comprobantes, supervisar las existencias de ingredientes con descuento automático por receta, aplicar promociones vigentes, recopilar reseñas de los clientes y generar reportes ejecutivos con gráficas estadísticas exportables a **PDF** y **Excel**.

El proyecto integra de manera orgánica los contenidos de las **cuatro unidades** de la materia **Programación Web Avanzada**:
1. **Unidad 1 (Framework del lado del cliente):** Construcción de una interfaz reactiva, modular y responsiva mediante **Vue.js 3** y **Bootstrap 5**.
2. **Unidad 2 (AJAX):** Comunicación asíncrona entre cliente y servidor utilizando **Fetch API** y el formato **JSON**, actualizando tablas, tableros y gráficas sin recargar la página.
3. **Unidad 3 (Patrón de diseño MVC):** Separación estructurada de responsabilidades en **Modelos**, **Vistas** y **Controladores**.
4. **Unidad 4 (Frameworks para Programación Web):** Implementación del servidor con **CodeIgniter 4** conectado a la base de datos relacional **MySQL (`moka_cafe_db`)** de 18 tablas normalizadas.

---

## 3. PLANTEAMIENTO DEL PROBLEMA

En una cafetería pequeña o mediana, llevar el control de pedidos, cuentas, mesas, reservaciones e inventario mediante notas de papel o registros separados provoca confusiones operativas, retrasos en la atención al cliente y falta de visibilidad sobre las ventas reales y el agotamiento de insumos.

### 3.1 Causas identificadas
* Registro manual de pedidos, comandas de cocina y cobros en caja.
* Información de productos, precios y promociones desactualizada o dispersa.
* Dificultad para conocer en tiempo real el estado de preparación de cada pedido (`Pendiente`, `En preparación`, `Listo`, `Entregado`).
* Control limitado de las existencias de ingredientes y ausencia de alertas cuando un insumo alcanza su nivel crítico.
* Falta de un historial estructurado de clientes, pedidos, reservaciones y reseñas.
* Poca facilidad para generar reportes financieros por rango de fechas o identificar los productos más vendidos.

### 3.2 Consecuencias
* Errores al capturar órdenes, calcular descuentos o cobrar cuentas.
* Mayor tiempo de espera para los comensales y posibles traslapes en mesas reservadas.
* Riesgo de quedarse sin ingredientes clave durante la jornada por falta de descuento automático de insumos.
* Menor control administrativo sobre los ingresos diarios y el rendimiento del menú.

---

## 4. JUSTIFICACIÓN

El desarrollo de la plataforma web **Moka Café** permite resolver una problemática real del sector gastronómico aplicando una arquitectura de software profesional. A nivel operativo, centralizar en una sola base de datos relacional las 18 entidades del negocio automatiza desde la toma del pedido por el mesero y la preparación en barra —con descuento automático de ingredientes según la receta de cada bebida o alimento— hasta la liquidación del pago, la liberación de la mesa y la generación de reportes estadísticos.

A nivel académico y técnico, el proyecto demuestra la sinergia entre un framework reactivo del lado del cliente (**Vue.js 3**) y un framework MVC del lado del servidor (**CodeIgniter 4**), comunicados asíncronamente mediante **AJAX (Fetch API y JSON)** con validaciones tanto en cliente como en servidor, contraseñas encriptadas (`password_hash`), protección de rutas por rol y transacciones SQL sobre **MySQL**.

---

## 5. OBJETIVO GENERAL

Desarrollar una plataforma web funcional, responsiva e integrada para la gestión de **Moka Café** que permita administrar usuarios, clientes, categorías, productos, menú, pedidos, mesas, reservaciones, pagos, inventario, promociones, reseñas y reportes, integrando **Vue.js 3**, **AJAX / Fetch API con JSON**, el patrón **Modelo-Vista-Controlador (MVC)**, **CodeIgniter 4** y **MySQL**.

---

## 6. OBJETIVOS ESPECÍFICOS

1. Diseñar e implementar una interfaz web responsiva y basada en componentes reutilizables utilizando **Vue.js 3**, **HTML5**, **CSS3** y **Bootstrap 5** con identidad visual de cafetería.
2. Implementar un sistema de autenticación seguro con contraseñas encriptadas (`password_hash` / `password_verify`), bloqueo temporal tras 5 intentos fallidos (`RN-06`), cierre por inactividad a los 30 minutos (`RN-07`) y control de acceso para 5 roles: **Administrador**, **Mesero**, **Cocina**, **Encargado de inventario** y **Cliente** (`RN-03`, `RN-04`).
3. Administrar el catálogo de categorías, productos (con subida de imágenes y recetas de insumos) y promociones aplicando bajas lógicas para preservar la integridad histórica (`RN-09` a `RN-12`, `RN-24`, `RN-25`).
4. Desarrollar el flujo transaccional de pedidos y pagos recalculando totales en el servidor (`RN-15`, `RN-16`), sincronizando el estado de las mesas (`RN-21`) y descontando automáticamente los ingredientes del inventario al pasar un pedido a *En preparación* (`RN-29`).
5. Controlar las reservaciones de mesas validando capacidad y evitando traslapes de horario en bloques de 2 horas (`RN-22`, `RN-23`).
6. Generar un Dashboard en tiempo real y reportes ejecutivos de ventas con gráficas interactivas en **Chart.js** y exportación a **PDF (FPDF)** y **Excel (`.xls`)** (`RF-15`).

---

## 7. DESCRIPCIÓN DE LAS FUNCIONALIDADES Y REGLAS DE NEGOCIO

El sistema está conformado por **14 módulos funcionales** que dan cumplimiento a los **15 Requerimientos Funcionales (`RF-01` a `RF-15`)** y a las **32 Reglas de Negocio (`RN-01` a `RN-32`)**:

| Módulo | Requerimiento | Funcionalidades Implementadas | Reglas de Negocio Aplicadas |
| :--- | :--- | :--- | :--- |
| **1. Autenticación y Sesiones** | `RF-01`, `RF-02` | Login asíncrono, registro público de clientes, cierre de sesión, bloqueo 15 min tras 5 intentos fallidos, expiración a los 30 min y menú dinámico según el rol. | `RN-01`, `RN-02`, `RN-03`, `RN-04`, `RN-06`, `RN-07`, `RN-08` |
| **2. Dashboard General** | Sección 7.2 | 8 tarjetas KPI en tiempo real, gráfica de ventas por día, gráfica de ingresos por producto, tabla de alertas de stock bajo y top productos. | `RN-10`, `RN-19`, `RN-27` |
| **3. Usuarios y Empleados** | `RF-01` | Alta, edición, asignación de los 5 roles, vinculación 1:1 con la tabla `empleados` y activación/desactivación lógica. | `RN-01` a `RN-06`, `RN-12`, `RN-31` |
| **4. Clientes e Historial** | `RF-06` | Alta, búsqueda dinámica, edición, baja lógica y visor del historial de pedidos y reservaciones del cliente. | `RN-12`, `RN-31` |
| **5. Categorías** | Sección 7.4 | Alta, consulta con conteo de productos asociados, edición y baja lógica. | `RN-09`, `RN-12` |
| **6. Productos y Recetas** | `RF-03`, `RF-04` | Alta y edición con subida de imagen (`FormData`), validación de nombre único por categoría, precio en MXN, baja lógica y configuración de receta (`producto_ingrediente`). | `RN-04`, `RN-09`, `RN-10`, `RN-11`, `RN-12`, `RN-15`, `RN-29` |
| **7. Menú Interactivo** | `RF-05` | Catálogo filtrado por categoría sin recargar, visualización de productos activos, cálculo de promoción vigente de mayor beneficio y promedio de estrellas. | `RN-11`, `RN-24`, `RN-25` |
| **8. Reseñas** | `RF-14` | Calificación interactiva de 1 a 5 estrellas (`StarRating.vue`), comentario de hasta 255 caracteres y validación contra reseñas duplicadas del mismo cliente y producto. | `RN-04`, `RN-30` |
| **9. Pedidos y Cocina** | `RF-07`, `RF-08` | Carrito reactivo con cálculo en servidor, ocupación automática de mesa y tablero Kanban de Cocina con refresco cada 10s y descuento automático de insumos al preparar. | `RN-11`, `RN-13` a `RN-17`, `RN-19`, `RN-21`, `RN-24` a `RN-26`, `RN-29` |
| **10. Control de Mesas** | `RF-10` | Mapa visual por colores (`disponible`, `ocupada`, `reservada`), cambio de estado asíncrono, alta de mesas y edición de capacidad. | `RN-21` |
| **11. Reservaciones** | `RF-11` | Consulta asíncrona de mesas libres por fecha, hora futura y capacidad, verificando que no exista traslape dentro de un bloque de 2 horas. | `RN-22`, `RN-23` |
| **12. Pagos y Caja** | `RF-09` | Cobro de pedidos en efectivo, tarjeta o transferencia, cálculo de cambio, liberación automática de la mesa y generación de ticket comprobante imprimible. | `RN-18`, `RN-19`, `RN-20`, `RN-21` |
| **13. Inventario e Insumos** | `RF-12` | Alta/edición de ingredientes, registro transaccional de entradas y salidas, rechazo de salidas mayores al stock actual, alertas de stock mínimo e historial de movimientos. | `RN-04`, `RN-26`, `RN-27`, `RN-28` |
| **14. Promociones y Reportes** | `RF-13`, `RF-15` | Gestión de campañas de descuento con selector múltiple de productos, reportes de ventas por rango de fechas, gráficas Chart.js y exportación a PDF y Excel. | `RN-04`, `RN-10`, `RN-19`, `RN-24`, `RN-25`, `RN-27` |

---

## 8. TECNOLOGÍAS UTILIZADAS

| Capa | Tecnología / Biblioteca | Función dentro de Moka Café |
| :--- | :--- | :--- |
| **Frontend (Unidad 1)** | **Vue.js 3 (v3.5) + Vue Router 4 + Vite** | Construcción de la interfaz reactiva basada en componentes reutilizables, directivas, propiedades computadas y navegación protegida por roles. |
| **Diseño y UI** | **HTML5, CSS3 (`moka-theme.css`), Bootstrap 5.3 y Bootstrap Icons** | Maquetación responsiva adaptable a celulares, tabletas y computadoras con paleta visual de cafetería (tonos café espresso, caramelo, beige y crema). |
| **Comunicación Asíncrona (Unidad 2)** | **AJAX / Fetch API + JSON** | Envío y recepción de solicitudes HTTP asíncronas (`GET`, `POST`, `PUT`) sin recargar la página, utilizando una estructura JSON uniforme. |
| **Backend y MVC (Unidades 3 y 4)** | **PHP 8.0 + CodeIgniter 4 (v4.4.8)** | Implementación del patrón Modelo-Vista-Controlador, enrutamiento RESTful, validaciones en servidor, sesiones, filtros de seguridad y Query Builder. |
| **Base de Datos** | **MySQL (`moka_cafe_db`) + MySQL Workbench** | Almacenamiento relacional en 18 tablas normalizadas con claves primarias, claves foráneas, consultas preparadas y transacciones ACID. |
| **Bibliotecas Complementarias** | **SweetAlert2, Chart.js y FPDF** | Notificaciones y confirmaciones modales (`SweetAlert2`), gráficas estadísticas dinámicas (`Chart.js`) y generación de reportes ejecutivos en PDF (`FPDF`) y Excel (`.xls`). |

---

## 9. DISEÑO DE LA BASE DE DATOS Y DIAGRAMA ENTIDAD-RELACIÓN

La base de datos **`moka_cafe_db`** está compuesta por **18 tablas** normalizadas:

```mermaid
erDiagram
    roles ||--o{ usuarios : "rol_id (1:N)"
    usuarios ||--o| empleados : "usuario_id (1:0..1)"
    usuarios ||--o{ movimientos_inventario : "usuario_id (1:N)"
    categorias ||--o{ productos : "categoria_id (1:N)"
    productos ||--o{ producto_ingrediente : "producto_id (1:N)"
    ingredientes ||--o{ producto_ingrediente : "ingrediente_id (1:N)"
    ingredientes ||--o{ movimientos_inventario : "ingrediente_id (1:N)"
    productos ||--o{ producto_promocion : "producto_id (1:N)"
    promociones ||--o{ producto_promocion : "promocion_id (1:N)"
    clientes ||--o{ pedidos : "cliente_id (1:N)"
    empleados ||--o{ pedidos : "empleado_id (1:N)"
    mesas ||--o{ pedidos : "mesa_id (1:N)"
    estados_pedido ||--o{ pedidos : "estado_id (1:N)"
    pedidos ||--|{ detalle_pedido : "pedido_id (1:N)"
    productos ||--o{ detalle_pedido : "producto_id (1:N)"
    pedidos ||--o| pagos : "pedido_id (1:0..1)"
    clientes ||--o{ reservaciones : "cliente_id (1:N)"
    mesas ||--o{ reservaciones : "mesa_id (1:N)"
    clientes ||--o{ resenas : "cliente_id (1:N)"
    productos ||--o{ resenas : "producto_id (1:N)"
```

### Resumen de las 18 Tablas y sus Modelos en CodeIgniter 4
1. `roles` (`RolModel`): Catálogo de los 5 niveles de acceso (`id_rol`, `nombre_rol`, `descripcion`).
2. `usuarios` (`UsuarioModel`): Cuentas de acceso con correo único y hash Bcrypt (`id_usuario`, `rol_id`, `nombre`, `correo`, `contrasena`, `estado`, `fecha_registro`).
3. `clientes` (`ClienteModel`): Datos de contacto y estado de clientes (`id_cliente`, `nombre`, `telefono`, `correo`, `estado`, `fecha_registro`).
4. `empleados` (`EmpleadoModel`): Ficha laboral vinculada `1:1` con `usuarios` (`id_empleado`, `usuario_id`, `puesto`, `telefono`, `fecha_ingreso`).
5. `categorias` (`CategoriaModel`): Clasificación del menú (`id_categoria`, `nombre`, `descripcion`, `estado`).
6. `productos` (`ProductoModel`): Artículos del menú (`id_producto`, `categoria_id`, `nombre`, `descripcion`, `precio`, `imagen`, `estado`).
7. `ingredientes` (`IngredienteModel`): Insumos de almacén (`id_ingrediente`, `nombre`, `unidad_medida`, `stock_actual`, `stock_minimo`, `estado`).
8. `producto_ingrediente` (`ProductoIngredienteModel`): Tabla intermedia `N:M` con la receta de cada producto (`id_producto_ingrediente`, `producto_id`, `ingrediente_id`, `cantidad`).
9. `mesas` (`MesaModel`): Mesas físicas del local (`id_mesa`, `numero_mesa`, `capacidad`, `estado`).
10. `estados_pedido` (`EstadoPedidoModel`): Las 5 etapas de una orden (`id_estado`, `nombre_estado`, `descripcion`).
11. `pedidos` (`PedidoModel`): Cabecera de órdenes (`id_pedido`, `cliente_id`, `empleado_id`, `mesa_id`, `fecha_pedido`, `estado_id`, `subtotal`, `descuento`, `total`).
12. `detalle_pedido` (`DetallePedidoModel`): Renglones de productos por pedido con precio congelado (`id_detalle`, `pedido_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`).
13. `pagos` (`PagoModel`): Liquidación única `1:0..1` por pedido (`id_pago`, `pedido_id`, `metodo_pago`, `monto`, `fecha_pago`, `estado`).
14. `reservaciones` (`ReservacionModel`): Apartados de mesas por fecha y hora (`id_reservacion`, `cliente_id`, `mesa_id`, `fecha`, `hora`, `personas`, `estado`).
15. `promociones` (`PromocionModel`): Campañas de descuento (`id_promocion`, `nombre`, `descripcion`, `tipo_descuento`, `valor`, `fecha_inicio`, `fecha_fin`, `estado`).
16. `producto_promocion` (`ProductoPromocionModel`): Tabla intermedia `N:M` de productos en promoción (`id_producto_promocion`, `producto_id`, `promocion_id`).
17. `resenas` (`ResenaModel`): Calificaciones de 1 a 5 estrellas y opiniones (`id_resena`, `cliente_id`, `producto_id`, `calificacion`, `comentario`, `fecha`).
18. `movimientos_inventario` (`MovimientoInventarioModel`): Kardex de entradas y salidas de stock (`id_movimiento`, `ingrediente_id`, `tipo_movimiento`, `cantidad`, `motivo`, `fecha`, `usuario_id`).

---

## 10. ARQUITECTURA DEL SISTEMA: FRONTEND, BACKEND Y MVC

La arquitectura de **Moka Café** unifica el patrón **MVC** directamente a través de **CodeIgniter 4** en el servidor y **Vue.js 3** en el cliente, evitando cualquier duplicidad de código:

* **Vista (Presentación en el Cliente — `frontend/src/` y `backend/app/Views/app.php`):**
  CodeIgniter sirve la vista base `app.php`, donde se monta la aplicación de **Vue.js 3**. Toda la interacción visual se divide en **15 vistas** (`views/*.vue`) y **5 componentes reutilizables** (`SidebarNav.vue`, `TopHeader.vue`, `StatCard.vue`, `MesaCard.vue`, `StarRating.vue`).
* **Controlador (Coordinación y Reglas de Negocio — `backend/app/Controllers/Api/`):**
  Los **17 controladores** heredan de `ApiBaseController.php`. Reciben las solicitudes HTTP enviadas por Fetch API, comprueban sesiones y permisos a través del filtro `AuthRoleFilter.php`, validan las reglas de negocio (`RN-01` a `RN-31`), delegan las operaciones de datos a los modelos y devuelven respuestas JSON estandarizadas.
* **Modelo (Persistencia y Lógica de Datos — `backend/app/Models/`):**
  Los **19 modelos** extienden `CodeIgniter\Model`. Ejecutan consultas seguras mediante Query Builder, sentencias preparadas y transacciones de base de datos sobre `moka_cafe_db`.

---

## 11. EXPLICACIÓN DE LA IMPLEMENTACIÓN DE CADA UNA DE LAS CUATRO UNIDADES

### 11.1 Unidad 1: Framework del Lado del Cliente (Vue.js 3)
* **Componentes Reutilizables y Comunicación (`props` y `$emit`):**
  * `StatCard.vue` recibe propiedades (`titulo`, `valor`, `subtitulo`, `icono`, `variante`) para renderizar indicadores en el Dashboard y en Reportes.
  * `MesaCard.vue` recibe el objeto `mesa` mediante `props` y emite el evento `@cambiar-estado` hacia `MesasView.vue`.
  * `StarRating.vue` implementa vinculación bidireccional con `v-model` (`modelValue` y `update:modelValue`) para calificar productos de 1 a 5 estrellas.
* **Uso real de directivas de Vue.js 3:**
  * `v-if` / `v-else-if` / `v-else`: Renderizado condicional de opciones del menú según el rol (`RN-04`), pestañas de Login/Registro y estados de pedidos.
  * `v-for`: Renderizado dinámico de las tablas de usuarios, clientes, productos, tarjetas del menú, columnas Kanban de cocina y movimientos de inventario.
  * `v-model`: Formularios reactivos, buscadores en tiempo real y selectores de filtros.
  * `v-show`: Paneles desplegables de formularios y contenedores de gráficas `<canvas>` de Chart.js.
  * `v-bind` (`:class`, `:disabled`, `:src`) y `v-on` (`@click`, `@submit.prevent`, `@change`).

### 11.2 Unidad 2: AJAX (Fetch API y JSON)
* Centralizado en `frontend/src/services/api.js` mediante `fetch()` con `credentials: 'include'` y cabeceras JSON.
* Implementa métodos HTTP adecuados: `GET` para consultas y filtros, `POST` para creación de registros, subida de archivos con `FormData` y cambios de estado, y `PUT` para actualizaciones.
* Todas las respuestas del backend mantienen el contrato JSON uniforme:
  `{ "success": true|false, "message": "...", "data": { ... }, "errors": { ... } }`.

### 11.3 Unidad 3: Patrón de Diseño MVC
* Separación estricta: ninguna vista `.vue` contiene SQL ni lógica de base de datos; ningún Modelo genera HTML; y los Controladores actúan exclusivamente como coordinadores entre las peticiones JSON y los Modelos.

### 11.4 Unidad 4: Framework Backend (CodeIgniter 4)
* Configuración de entorno en `backend/.env` y `app/Config/Database.php`.
* Agrupación de rutas RESTful en `app/Config/Routes.php` bajo el prefijo `/api` con filtros de rol (`['filter' => 'auth:Administrador,Mesero']`).
* Implementación de `AuthRoleFilter.php` para restringir accesos por rol (`RN-04`) y expirar sesiones tras 30 minutos de inactividad (`RN-07`).

---

## 12. MANUAL DE USUARIO

1. **Inicio de Sesión y Registro:**
   * Accede a la pantalla principal. Si eres cliente nuevo, selecciona la pestaña **"Soy Cliente Nuevo (RF-01)"**, captura tu nombre, teléfono de 10 dígitos, correo y contraseña segura (`mínimo 8 caracteres con letra y número`).
   * Para ingresar como personal o cliente registrado, captura tu correo y contraseña en **"Iniciar Sesión (RF-02)"** (o utiliza los botones de acceso rápido de prueba en el panel izquierdo).
2. **Flujo del Administrador (`admin@mokacafe.com`):**
   * En **Dashboard General**, revisa las ventas cobradas, las gráficas y las alertas de ingredientes por reponer.
   * En **Categorías**, **Productos y Recetas** y **Promociones**, administra el catálogo del menú, sube imágenes de productos y define qué insumos consume cada producto.
   * En **Usuarios y Roles**, da de alta nuevos empleados asignando su rol y puesto.
   * En **Reportes y Gráficas**, filtra las ventas por rango de fechas y descarga los reportes en **PDF** o **Excel**.
3. **Flujo del Mesero (`mesero@mokacafe.com`):**
   * En **Clientes e Historial**, registra clientes o consulta sus visitas anteriores.
   * En **Control de Mesas** y **Reservaciones**, verifica qué mesas están libres y agenda reservaciones sin traslape de horario.
   * En **Pedidos y Cocina → Nuevo Pedido**, elige la mesa, agrega productos al carrito y envía la orden a cocina.
   * En **Pagos y Caja**, selecciona el pedido entregado, elige el método de pago (`Efectivo`, `Tarjeta` o `Transferencia`), registra el cobro, entrega el cambio y presiona **"Imprimir Comprobante"**.
4. **Flujo de Cocina / Barra (`cocina@mokacafe.com`):**
   * En **Pedidos y Cocina → Tablero Cocina / Barra**, visualiza los pedidos pendientes. Haz clic en **"Preparar (RN-29)"** para iniciar la elaboración y descontar automáticamente los insumos del inventario; luego pulsa **"Marcar Listo"** y **"Entregar"**.
5. **Flujo del Encargado de Inventario (`inventario@mokacafe.com`):**
   * En **Inventario e Insumos**, revisa el banner rojo de alertas de stock bajo (`RN-27`), registra **Entradas (+)** de mercancía o **Salidas (-)** por merma y consulta el **Historial de Movimientos**.
6. **Flujo del Cliente (`cliente@mokacafe.com`):**
   * En **Menú y Reseñas**, filtra los productos por categoría, consulta las promociones vigentes y haz clic en **"Reseñas"** para calificar de 1 a 5 estrellas y comentar los productos.
   * En **Reservaciones**, elige fecha, hora y número de personas para apartar una mesa disponible.

---

## 13. CONCLUSIONES

El desarrollo del proyecto final **Moka Café** permitió integrar de forma práctica y coherente las cuatro unidades de la materia **Programación Web Avanzada** en un solo sistema funcional. La combinación de **Vue.js 3** en el frontend con **CodeIgniter 4** y **MySQL** en el backend demostró cómo una arquitectura **MVC** bien estructurada y comunicada asíncronamente mediante **Fetch API y JSON** mejora sustancialmente la experiencia del usuario final, eliminando recargas innecesarias de página y garantizando al mismo tiempo la seguridad e integridad de la información en las 18 tablas de la base de datos.

Asimismo, la programación de las **32 Reglas de Negocio** —como la encriptación de contraseñas con `password_hash`, la restricción de rutas por rol, la validación contra traslapes de 2 horas en reservaciones y el descuento transaccional de ingredientes por receta— permitió comprobar la importancia de validar cada operación tanto en el cliente como en el servidor antes de persistir los datos.

---

## 14. REFERENCIAS BIBLIOGRÁFICAS

* Bootstrap Team. (2026). *Bootstrap 5.3 Documentation: Build fast, responsive sites*. https://getbootstrap.com/docs/5.3/
* Chart.js Contributors. (2026). *Chart.js Documentation: Simple yet flexible JavaScript charting*. https://www.chartjs.org/docs/latest/
* CodeIgniter Foundation. (2026). *CodeIgniter 4 User Guide*. https://codeigniter.com/user_guide/
* Mozilla Developer Network [MDN]. (2026). *Utilizando Fetch API y JavaScript asíncrono*. https://developer.mozilla.org/es/docs/Web/API/Fetch_API
* Oracle Corporation. (2026). *MySQL 8.0 Reference Manual & MySQL Workbench Documentation*. https://dev.mysql.com/doc/
* The PHP Group. (2026). *Manual de PHP: Funciones de hash de contraseñas y sesiones*. https://www.php.net/manual/es/
* Vue.js Team. (2026). *Vue.js 3 Guide & Composition API Documentation*. https://vuejs.org/guide/introduction.html
