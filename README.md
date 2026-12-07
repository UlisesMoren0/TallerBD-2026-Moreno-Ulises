# Sistema de control de préstamos de equipo tecnológico

**Taller de Bases de Datos – Proyecto Integrador 2026**
Autor: Ulises Moreno · Repositorio: `TallerBD-2026-Moreno-Ulises`

## 1. Propósito de la aplicación

El Departamento de Soporte y Servicios Tecnológicos presta laptops, proyectores, kits de electrónica, equipos de red y accesorios, pero hoy lo controla con registros manuales y hojas de Excel. Eso provoca que un equipo aparezca disponible cuando sigue prestado, que no se registren las devoluciones a tiempo y que no se sepa quién usó un equipo por última vez.

Esta aplicación web (Linux + Apache + PHP 8 + MariaDB) permitirá:

- Registrar los equipos de forma individual (cada pieza tiene su número de inventario) y conocer si están **disponibles, prestados o en mantenimiento**.
- Registrar a los **solicitantes** (nombre, número institucional y departamento).
- Registrar **préstamos** y **devoluciones**, conservando siempre el historial.
- Consultar equipos disponibles, préstamos activos, préstamos vencidos e historial por persona o equipo.
- Distinguir entre usuarios que **administran** y usuarios que solo **consultan**.

El diseño de la base de datos evita los problemas descritos en la solicitud: préstamo duplicado, registros incompletos, préstamo de equipo en mantenimiento, pérdida de historial y acceso sin distinción de roles.

## 2. Estado del proyecto

| Avance | Fecha límite | Contenido | Estado |
|---|---|---|---|
| Registro del repositorio | 13-nov | Repositorio privado y acceso del docente | Completo |
| DDL | 16-nov | Estructura, claves y relaciones + este README | Entregado |
| Frontend | 20-nov | HTML, CSS, JS, navegación y formularios | Entregado |
| Backend | 27-nov | PHP + MariaDB (SELECT, INSERT, UPDATE, DELETE, JOIN) | Entregado |
| **Entrega final** | **04-dic** | **Aplicación completa, `base_datos.sql`, roles y manual PDF** | **Entregado** |

## 3. Estructura del repositorio

```
.
├── README.md
├── .gitignore
├── docs/
│   └── manual_instalacion.pdf   # Manual de instalación (entregable C)
├── database/
│   ├── base_datos.sql           # Script completo para reconstruir la base (entregable B)
│   ├── admin_usuarios_roles.sql # Usuarios, roles y privilegios de MariaDB (requiere root)
│   ├── 01_ddl_estructura.sql    # Avance 1: estructura
│   ├── 02_datos_prueba.sql      # Avance 3: datos de prueba
│   └── 03_consultas.sql         # Avance 3: consultas
└── app/                         # Aplicación web (PHP 8)
    ├── config.ejemplo.php       # Plantilla de conexión (se copia como config.php)
    ├── includes/                # Conexión, sesión, funciones, encabezado y pie
    ├── login.php / logout.php   # Inicio y cierre de sesión
    ├── index.php                # Panel principal
    ├── equipos.php              # Listado de equipos y baja
    ├── equipo-form.php          # Alta / edición de equipo
    ├── solicitantes.php         # Listado de solicitantes y eliminación
    ├── solicitante-form.php     # Alta / edición de solicitante
    ├── prestamo-form.php        # Registro de préstamo
    ├── prestamos.php            # Préstamos activos y vencidos
    ├── devolucion-form.php      # Registro de devolución
    ├── historial.php            # Historial por persona o por equipo
    ├── mantenimiento.php        # Equipos en mantenimiento
    ├── usuarios.php             # Usuarios del sistema (administradores)
    ├── css/                     # Hojas de estilo (una por tipo de pantalla)
    └── js/                      # Scripts de validación, filtros y pestañas
```

## 4. Modelo de datos

La base de datos (`db_inventario`) tiene **8 tablas** en InnoDB con `utf8mb4`.

```mermaid
erDiagram
    CATEGORIAS    ||--o{ EQUIPOS        : clasifica
    DEPARTAMENTOS ||--o{ SOLICITANTES   : agrupa
    EQUIPOS       ||--o{ PRESTAMOS      : "se presta en"
    SOLICITANTES  ||--o{ PRESTAMOS      : solicita
    USUARIOS      ||--o{ PRESTAMOS      : "registra entrega"
    PRESTAMOS     ||--o| DEVOLUCIONES   : "se cierra con"
    USUARIOS      ||--o{ DEVOLUCIONES   : "recibe equipo"
    EQUIPOS       ||--o{ MANTENIMIENTOS : "pasa por"
    USUARIOS      ||--o{ MANTENIMIENTOS : registra

    CATEGORIAS {
        int id_categoria PK
        string nombre UK
        string descripcion
    }
    DEPARTAMENTOS {
        int id_departamento PK
        string nombre UK
    }
    USUARIOS {
        int id_usuario PK
        string nombre_usuario UK
        string nombre_completo
        string password_hash
        enum rol "ADMINISTRADOR o CONSULTA"
        bool activo
    }
    SOLICITANTES {
        int id_solicitante PK
        string num_institucional UK
        string nombre
        int id_departamento FK
        bool activo
    }
    EQUIPOS {
        int id_equipo PK
        string num_inventario UK
        string descripcion
        int id_categoria FK
        string marca
        string modelo
        enum estado "DISPONIBLE PRESTADO MANTENIMIENTO BAJA"
        datetime fecha_baja
    }
    PRESTAMOS {
        int id_prestamo PK
        int id_equipo FK
        int id_solicitante FK
        int id_usuario_entrega FK
        datetime fecha_prestamo
        datetime fecha_prevista_devolucion
        enum estado "ACTIVO o DEVUELTO"
    }
    DEVOLUCIONES {
        int id_devolucion PK
        int id_prestamo FK "UNIQUE"
        int id_usuario_recibe FK
        datetime fecha_devolucion
        enum condicion "ADECUADA o CON_FALLA"
    }
    MANTENIMIENTOS {
        int id_mantenimiento PK
        int id_equipo FK
        int id_usuario FK
        datetime fecha_ingreso
        datetime fecha_salida
        string motivo
    }
```

### Descripción de las tablas

| Tabla | Descripción |
|---|---|
| `categorias` | Catálogo de tipos de equipo (laptop, proyector, red, etc.). |
| `departamentos` | Catálogo de áreas de la institución. |
| `usuarios` | Personas que operan el sistema; su `rol` distingue administración de solo consulta. Guarda únicamente el hash de la contraseña. |
| `solicitantes` | Personas que piden equipo: nombre, número institucional (único) y departamento. |
| `equipos` | Cada equipo físico con su número de inventario único, categoría, marca, modelo y `estado` actual. |
| `prestamos` | Entrega de un equipo a un solicitante, con fecha de préstamo, fecha prevista de devolución y quién registró la entrega. |
| `devoluciones` | Cierre de un préstamo: fecha, quién recibió el equipo y si regresó en condición adecuada o con falla. |
| `mantenimientos` | Historial de cada vez que un equipo se retiró del servicio por falla o revisión. |

### Relaciones

| Relación | Cardinalidad | Clave foránea |
|---|---|---|
| Categoría → Equipos | 1 : N | `equipos.id_categoria` |
| Departamento → Solicitantes | 1 : N | `solicitantes.id_departamento` |
| Equipo → Préstamos | 1 : N | `prestamos.id_equipo` |
| Solicitante → Préstamos | 1 : N | `prestamos.id_solicitante` |
| Usuario → Préstamos (entrega) | 1 : N | `prestamos.id_usuario_entrega` |
| Préstamo → Devolución | 1 : 0..1 | `devoluciones.id_prestamo` (UNIQUE) |
| Usuario → Devoluciones (recepción) | 1 : N | `devoluciones.id_usuario_recibe` |
| Equipo → Mantenimientos | 1 : N | `mantenimientos.id_equipo` |
| Usuario → Mantenimientos | 1 : N | `mantenimientos.id_usuario` |

Todas las claves foráneas usan `ON DELETE RESTRICT` y `ON UPDATE RESTRICT`: no se puede borrar un registro que ya tenga información relacionada.

## 5. Decisiones de diseño

Cómo la estructura responde a las situaciones planteadas en la solicitud:

- **Situación 1 – Préstamo duplicado.** La tabla `prestamos` tiene una columna generada `equipo_activo` que vale `id_equipo` mientras el préstamo está `ACTIVO` y `NULL` cuando se devuelve. Con un índice `UNIQUE` sobre esa columna, MariaDB rechaza un segundo préstamo activo del mismo equipo, incluso si dos encargados lo intentan casi al mismo tiempo.
- **Situación 2 – Registro incompleto.** Se usa InnoDB (transaccional). El préstamo lo registra el procedimiento `sp_registrar_prestamo` dentro de una transacción (`COMMIT` / `ROLLBACK`); la devolución y el mantenimiento también son transacciones, desde PHP.
- **Situación 3 – Equipo fuera de servicio.** `equipos.estado` incluye `MANTENIMIENTO`, y la tabla `mantenimientos` conserva cada falla. El procedimiento rechaza el préstamo de un equipo que no está disponible, y el trigger `trg_prestamos_antes_insertar` lo impide incluso con un `INSERT` directo en SQL.
- **Situación 4 – Información histórica.** Ninguna clave foránea permite borrado en cascada, y los equipos no se eliminan: se marcan con `estado = 'BAJA'` y `fecha_baja`. Lo mismo aplica a solicitantes y usuarios mediante el campo `activo`.
- **Situación 5 – Acceso diferenciado.** `usuarios.rol` define el nivel en la aplicación. En MariaDB hay dos roles (`rol_prestamos_admin` y `rol_prestamos_consulta`) en `admin_usuarios_roles.sql`; quien entra con rol Consulta puede conectarse con el usuario de solo lectura.
- **Un préstamo se devuelve una sola vez.** `devoluciones.id_prestamo` es `UNIQUE`, así que un préstamo no puede cerrarse dos veces.
- **Integridad adicional.** Restricciones `CHECK` (fecha prevista de devolución no anterior a la fecha del préstamo; fecha de salida de mantenimiento no anterior a la de ingreso) y `UNIQUE` en `num_inventario` y `num_institucional`.

## 6. Cómo crear la base de datos

`database/base_datos.sql` reconstruye todo: tablas, función, procedimiento, trigger, datos de prueba, consultas y pruebas de transacciones. No crea la base ni contiene contraseñas; se ejecuta sobre una base ya existente:

```bash
mariadb -u <usuario> -p <nombre_base_de_datos> < database/base_datos.sql
```

Para verificarlo:

```sql
SHOW TABLES;
SHOW TRIGGERS;
SELECT ROUTINE_TYPE, ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE();
```

El script se puede ejecutar varias veces: elimina y recrea todo, por lo que **borra los datos existentes**.

Los usuarios y roles de MariaDB están en `database/admin_usuarios_roles.sql`. Necesita permisos de administrador y se ejecuta después de `base_datos.sql`.

### SQL procedural

| Objeto | Nombre | Uso en el sistema |
|---|---|---|
| Función | `fn_dias_retraso(id_prestamo)` | Días de retraso en la pestaña de vencidos y en el historial |
| Procedimiento | `sp_registrar_prestamo(...)` | Registra un préstamo en una transacción con `SELECT ... FOR UPDATE` |
| Trigger | `trg_prestamos_antes_insertar` | Impide abrir un préstamo de un equipo que no está disponible |

El manual de instalación completo está en `docs/manual_instalacion.pdf`.

Probado en MariaDB (InnoDB, `utf8mb4`).

## 7. Frontend de la aplicación

El frontend está hecho solo con **HTML, CSS y JavaScript**, sin librerías ni recursos de internet, para que funcione igual en el servidor del laboratorio. Desde el avance de backend las páginas son `.php` y toman los datos de MariaDB.

### Cómo ejecutarlo

1. Crear la base con `database/base_datos.sql` (sección 6).
2. Copiar `app/config.ejemplo.php` como `app/config.php` y poner los datos de conexión.
3. Publicar la carpeta `app/` en Apache y abrir `login.php`.
4. Usuarios de prueba: `admin` (administrador) y `consulta` (solo consulta), contraseña `Prueba2026`.

### Pantallas y operaciones previstas

| Pantalla | Qué muestra | Operación con la base de datos |
|---|---|---|
| `login.php` | Formulario de acceso | `SELECT` en `usuarios` y verificación del hash de la contraseña |
| `index.php` | Resumen (disponibles, prestados, mantenimiento, vencidos), últimos movimientos y alertas | `SELECT` con `COUNT` / `GROUP BY` y `JOIN` |
| `equipos.php` | Tabla con búsqueda y filtros por estado y categoría | `SELECT` con `JOIN` a `categorias`; `UPDATE` de estado a `BAJA` |
| `equipo-form.php` | Alta y edición de equipo | `INSERT` / `UPDATE` en `equipos` |
| `solicitantes.php` | Tabla con búsqueda y filtro por departamento | `SELECT` con `JOIN` a `departamentos`; `DELETE` solo si nunca tuvo préstamos, si no `UPDATE` de `activo` |
| `solicitante-form.php` | Alta y edición de solicitante | `INSERT` / `UPDATE` en `solicitantes` |
| `prestamo-form.php` | Registro de préstamo (solo equipos disponibles) | `INSERT` en `prestamos` y `UPDATE` del estado del equipo, en una transacción |
| `prestamos.php` | Pestañas de préstamos activos y vencidos | `SELECT` con `JOIN` a equipos, solicitantes y usuarios; vencido = fecha prevista anterior a la actual |
| `devolucion-form.php` | Registro de devolución y condición del equipo | `INSERT` en `devoluciones`, `UPDATE` de `prestamos` y de `equipos`, en una transacción |
| `historial.php` | Historial por persona o por equipo | `SELECT` con `JOIN` de las tablas relacionadas |
| `mantenimiento.php` | Equipos en mantenimiento y alta de uno nuevo | `INSERT` / `UPDATE` en `mantenimientos` y cambio de estado del equipo |
| `usuarios.php` | Usuarios, roles y alta de usuario | `SELECT` / `INSERT` / `UPDATE` en `usuarios` (solo guarda el hash) |

Los nombres de los campos de los formularios (`num_inventario`, `id_categoria`, `fecha_prevista_devolucion`, etc.) coinciden con las columnas de la base de datos, para conectarlos después sin renombrar nada.

### Organización de estilos y scripts

| Archivo | Para qué sirve |
|---|---|
| `css/styles.css` | Variables de color, estructura general, menú lateral, botones e insignias de estado |
| `css/tablas.css` | Tablas, barra de búsqueda y filtros |
| `css/panel.css` | Tarjetas de resumen y alertas del panel principal |
| `css/formularios.css` | Formularios, mensajes de error y avisos |
| `css/login.css` | Pantalla de inicio de sesión |
| `css/pestanas.css` | Pestañas de préstamos e historial |
| `js/validacion.js` | Validación de formularios (campos obligatorios y regla de fechas), fecha actual automática y avisos |
| `js/filtros.js` | Búsqueda y filtros de las tablas, con contador de resultados |
| `js/pestanas.js` | Cambio de pestañas con clic o teclado |

### Diseño adaptable

- En pantallas angostas el menú lateral se convierte en un panel que se abre con el botón de hamburguesa (sin JavaScript).
- Las tablas se muestran como tarjetas en celulares, con el nombre de cada dato junto a su valor.
- Se probó sin desbordes horizontales desde 320 px hasta 1440 px.
- Las animaciones se desactivan automáticamente si el sistema del usuario tiene activada la opción de reducir movimiento.

### Validaciones

La validación en el navegador solo ayuda a quien captura. **PHP vuelve a validar todo** (campos obligatorios, fechas, equipo disponible) y usa consultas preparadas.

## 8. Seguridad

Este repositorio **no contiene contraseñas, tokens ni credenciales** de la máquina virtual o del servidor de laboratorio. Los archivos de configuración con credenciales (por ejemplo `config.php` o `.env`) están excluidos mediante `.gitignore`. Se incluye `app/config.ejemplo.php` sin datos reales.
