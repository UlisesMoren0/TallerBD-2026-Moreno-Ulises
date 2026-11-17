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
| **DDL (este avance)** | **16-nov** | **Estructura, claves y relaciones + este README** | **Entregado** |
| Frontend | 20-nov | HTML, CSS, JS, navegación y formularios | Pendiente |
| Backend | 27-nov | PHP + MariaDB (SELECT, INSERT, UPDATE, DELETE, JOIN) | Pendiente |
| Entrega final | 04-dic | Aplicación completa, `base_datos.sql` y manual PDF | Pendiente |

## 3. Estructura del repositorio

```
.
├── README.md
├── .gitignore
└── database/
    └── 01_ddl_estructura.sql    # Estructura de la base de datos (DDL)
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
- **Situación 2 – Registro incompleto.** Se usa InnoDB (transaccional). El préstamo y el cambio de estado del equipo se ejecutarán dentro de una transacción (`COMMIT` / `ROLLBACK`) en un avance posterior.
- **Situación 3 – Equipo fuera de servicio.** `equipos.estado` incluye `MANTENIMIENTO`, y la tabla `mantenimientos` conserva cada falla. El bloqueo del préstamo para equipos en ese estado se implementará con un trigger en un avance posterior.
- **Situación 4 – Información histórica.** Ninguna clave foránea permite borrado en cascada, y los equipos no se eliminan: se marcan con `estado = 'BAJA'` y `fecha_baja`. Lo mismo aplica a solicitantes y usuarios mediante el campo `activo`.
- **Situación 5 – Acceso diferenciado.** `usuarios.rol` define el nivel en la aplicación. Los usuarios y roles de MariaDB se configurarán en un script administrativo aparte.
- **Un préstamo se devuelve una sola vez.** `devoluciones.id_prestamo` es `UNIQUE`, así que un préstamo no puede cerrarse dos veces.
- **Integridad adicional.** Restricciones `CHECK` (fecha prevista de devolución no anterior a la fecha del préstamo; fecha de salida de mantenimiento no anterior a la de ingreso) y `UNIQUE` en `num_inventario` y `num_institucional`.

## 6. Cómo crear la estructura

El script no crea la base de datos ni contiene contraseñas. Se ejecuta sobre una base ya existente:

```bash
mariadb -u <usuario> -p <nombre_base_de_datos> < database/01_ddl_estructura.sql
```

Para verificarlo:

```sql
SHOW TABLES;
SHOW CREATE TABLE prestamos;
```

El script se puede ejecutar varias veces: elimina y recrea las tablas del sistema, por lo que **borra los datos existentes**.

Probado en MariaDB (InnoDB, `utf8mb4`).

## 7. Seguridad

Este repositorio **no contiene contraseñas, tokens ni credenciales** de la máquina virtual o del servidor de laboratorio. Los archivos de configuración con credenciales (por ejemplo `config.php` o `.env`) están excluidos mediante `.gitignore`; la aplicación incluirá más adelante un archivo de ejemplo sin datos reales.
