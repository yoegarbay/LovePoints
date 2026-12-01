# DB_DESIGN.md — Diseño de base de datos `db_inter2`

Aplicación tipo **FamilyCoins**: sistema de monedas ("Coins") entre usuarios, agrupados en parejas, que registran tareas/eventos que suman o restan saldo.

## 1. Información general

| Elemento | Valor |
|---|---|
| Base de datos | `db_inter2` |
| Motor | MySQL 8.0.46 |
| Almacenamiento | InnoDB |
| Charset / Collation | `utf8mb4` / `utf8mb4_0900_ai_ci` |
| Zona horaria del dump | `+00:00` (UTC) |
| Nº de tablas | 6 |

## 2. Diagrama entidad-relación

```mermaid
erDiagram
    usuarios ||--o{ eventos : "usuario_id (afectado)"
    usuarios ||--o{ eventos : "registrado_por_id"
    usuarios ||--o{ predefinidos : "usuario_id (propietario)"
    usuarios ||--o{ recargas : "usuario_id"
    usuarios ||--o| parejas : "usuario_1_id"
    usuarios ||--o| parejas : "usuario_2_id"
    predefinidos ||--o{ eventos : "predefinido_id (opcional)"

    usuarios {
        int id PK
        varchar nombre
        varchar email UK
        varchar password_hash
        varchar codigo UK
        varchar rol
        decimal saldo_inicial
        tinyint activo
        timestamp created_at
    }
    parejas {
        int id PK
        int usuario_1_id FK_UK
        int usuario_2_id FK_UK
        timestamp created_at
    }
    predefinidos {
        int id PK
        int usuario_id FK
        varchar nombre
        decimal coste
        text efecto
    }
    eventos {
        int id PK
        int usuario_id FK
        int registrado_por_id FK
        int predefinido_id FK
        varchar nombre
        datetime fecha
        decimal coste
        text efecto
        tinyint anulado
        timestamp created_at
    }
    recargas {
        int id PK
        int usuario_id FK
        decimal importe
        datetime fecha
        varchar motivo
    }
    configuracion {
        varchar clave PK
        text valor
    }
```

## 3. Tablas

### 3.1 `usuarios`
Cuentas de la aplicación (usuarios normales y superadmin).

| Campo | Tipo | Nulo | Por defecto | Clave / Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | `int` | NO | AUTO_INCREMENT | **PK** | Identificador |
| `nombre` | `varchar(100)` | NO | — | | Nombre completo |
| `email` | `varchar(150)` | NO | — | **UNIQUE** | Correo (login) |
| `password_hash` | `varchar(255)` | NO | — | | Hash bcrypt (`$2y$10$…`) |
| `codigo` | `varchar(50)` | NO | — | **UNIQUE** | Código público (`USER-001`, `ADM0001`) |
| `rol` | `varchar(50)` | SÍ | `'usuario'` | | `usuario` o `superadmin` |
| `saldo_inicial` | `decimal(10,2)` | SÍ | `NULL` | | Saldo de partida (NULL = 0) |
| `activo` | `tinyint(1)` | SÍ | `1` | | Baja lógica (1 = activo) |
| `created_at` | `timestamp` | SÍ | `CURRENT_TIMESTAMP` | | Fecha de alta |

### 3.2 `parejas`
Une dos usuarios en una pareja.

| Campo | Tipo | Nulo | Por defecto | Clave / Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | `int` | NO | AUTO_INCREMENT | **PK** | Identificador |
| `usuario_1_id` | `int` | NO | — | **FK → usuarios.id**, **UNIQUE**, `ON DELETE CASCADE` | Primer miembro |
| `usuario_2_id` | `int` | NO | — | **FK → usuarios.id**, **UNIQUE**, `ON DELETE CASCADE` | Segundo miembro |
| `created_at` | `timestamp` | SÍ | `CURRENT_TIMESTAMP` | | Fecha de creación |

> La tabla no muestra cláusula `ENGINE` en el dump porque tiene una restricción `CHECK` (phpMyAdmin no la vuelca por separado). Lo habitual es `CHECK (usuario_1_id <> usuario_2_id)`; conviene verificarla con `SHOW CREATE TABLE parejas;`.

### 3.3 `predefinidos`
Plantillas de tareas reutilizables, propiedad de un usuario.

| Campo | Tipo | Nulo | Por defecto | Clave / Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | `int` | NO | AUTO_INCREMENT | **PK** | Identificador |
| `usuario_id` | `int` | NO | — | **FK → usuarios.id**, `ON DELETE CASCADE` | Propietario de la plantilla |
| `nombre` | `varchar(100)` | NO | — | **UNIQUE** (`usuario_id`, `nombre`) | Nombre de la tarea |
| `coste` | `decimal(10,2)` | NO | — | | Importe en Coins |
| `efecto` | `text` | SÍ | `NULL` | | `suma` o `resta` |

### 3.4 `eventos`
Registro de tareas realizadas; es el "libro de movimientos" de la app.

| Campo | Tipo | Nulo | Por defecto | Clave / Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | `int` | NO | AUTO_INCREMENT | **PK** | Identificador |
| `usuario_id` | `int` | NO | — | **FK → usuarios.id**, `ON DELETE CASCADE` | Usuario al que afecta el movimiento |
| `registrado_por_id` | `int` | NO | — | **FK → usuarios.id**, `ON DELETE CASCADE` | Quien lo registra |
| `predefinido_id` | `int` | SÍ | `NULL` | **FK → predefinidos.id**, `ON DELETE SET NULL` | Plantilla de origen (opcional) |
| `nombre` | `varchar(100)` | NO | — | | Nombre (copia, independiente de la plantilla) |
| `fecha` | `datetime` | NO | — | | Fecha/hora del evento |
| `coste` | `decimal(10,2)` | NO | — | | Importe (copia) |
| `efecto` | `text` | SÍ | `NULL` | | `suma` o `resta` (copia) |
| `anulado` | `tinyint(1)` | SÍ | `0` | | Anulación lógica |
| `created_at` | `timestamp` | SÍ | `CURRENT_TIMESTAMP` | | Fecha de registro |

Índices: `usuario_id`, `registrado_por_id`, `predefinido_id`.

### 3.5 `recargas`
Ingresos de monedas (bonos, recompensas, ajustes).

| Campo | Tipo | Nulo | Por defecto | Clave / Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | `int` | NO | AUTO_INCREMENT | **PK** | Identificador |
| `usuario_id` | `int` | NO | — | **FK → usuarios.id**, `ON DELETE CASCADE` | Usuario que recibe |
| `importe` | `decimal(10,2)` | NO | — | | Cantidad recargada |
| `fecha` | `datetime` | NO | `CURRENT_TIMESTAMP` | | Fecha de la recarga |
| `motivo` | `varchar(255)` | SÍ | `NULL` | | Descripción |

Índice: `usuario_id`.

### 3.6 `configuracion`
Parámetros globales clave/valor.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| `clave` | `varchar(100)` | NO | **PK** | Nombre del parámetro |
| `valor` | `text` | NO | | Valor (siempre texto) |

Valores actuales: `moneda_nombre = Coins`, `sistema_activo = true`, `version_app = 1.0.0`.

## 4. Relaciones

| Origen | Destino | Cardinalidad | Al borrar el padre |
|---|---|---|---|
| `eventos.usuario_id` | `usuarios.id` | N : 1 | CASCADE |
| `eventos.registrado_por_id` | `usuarios.id` | N : 1 | CASCADE |
| `eventos.predefinido_id` | `predefinidos.id` | N : 1 (opcional) | SET NULL |
| `predefinidos.usuario_id` | `usuarios.id` | N : 1 | CASCADE |
| `recargas.usuario_id` | `usuarios.id` | N : 1 | CASCADE |
| `parejas.usuario_1_id` | `usuarios.id` | 1 : 0..1 | CASCADE |
| `parejas.usuario_2_id` | `usuarios.id` | 1 : 0..1 | CASCADE |

`configuracion` no tiene relaciones.

## 5. Reglas de negocio deducidas de los datos

- **Saldo del usuario** (no se almacena, se calcula):
  ```sql
  SELECT u.id,
         COALESCE(u.saldo_inicial,0)
       + COALESCE((SELECT SUM(r.importe) FROM recargas r WHERE r.usuario_id = u.id),0)
       + COALESCE((SELECT SUM(CASE e.efecto WHEN 'suma' THEN e.coste
                                            WHEN 'resta' THEN -e.coste END)
                   FROM eventos e
                   WHERE e.usuario_id = u.id AND e.anulado = 0),0) AS saldo
  FROM usuarios u;
  ```
- Un evento **copia** nombre, coste y efecto de la plantilla, así que editar o borrar una plantilla no altera el histórico.
- En los datos de ejemplo, el `predefinido` pertenece a quien **registra** el evento (`registrado_por_id`), no a quien lo recibe.
- Los eventos no se borran: se marcan con `anulado = 1` y se excluyen del saldo.
- Un usuario solo puede aparecer una vez como `usuario_1_id` y una vez como `usuario_2_id`.

## 6. Mejoras recomendadas

1. **`efecto` como `ENUM('suma','resta') NOT NULL`** (o `CHECK`) en `eventos` y `predefinidos`; ahora es `text` y admite cualquier valor.
2. **`rol` como `ENUM('usuario','superadmin')`** o `CHECK`, con `NOT NULL`.
3. **Impedir que un usuario esté en dos parejas**: ahora podría estar en la posición 1 de una y la 2 de otra. Opciones: guardar siempre `usuario_1_id < usuario_2_id` con `CHECK` o usar una tabla `pareja_miembros` con `UNIQUE(usuario_id)`.
4. **`CHECK (coste > 0)`** en `eventos` y `predefinidos`; el signo ya lo da `efecto`.
5. **Índice compuesto** `eventos (usuario_id, anulado, fecha)` para consultas de saldo e histórico.
6. **`recargas`**: añadir `registrado_por_id` (auditoría) y `created_at`.
7. **`saldo_inicial NOT NULL DEFAULT 0.00`** para evitar tratar NULL (el usuario 3 lo tiene a NULL).
8. **Validar que el `registrado_por_id` sea de la misma pareja** que `usuario_id` (a nivel de aplicación o trigger).
9. **Seguridad**: los 4 usuarios de ejemplo comparten el mismo `password_hash`; es válido para pruebas, pero cámbialos y no uses estos datos ni la cuenta `admin@familycoins.local` en producción.
10. `usuario_1_id`/`usuario_2_id` de `parejas` y `eventos` usan `CASCADE`: borrar un usuario elimina su historial. Si el histórico debe conservarse, usar solo baja lógica (`activo = 0`) y `ON DELETE RESTRICT`.

## 7. Datos de ejemplo cargados

| Tabla | Filas |
|---|---|
| `usuarios` | 5 (4 usuarios + 1 superadmin) |
| `parejas` | 2 (Ana–Carlos, Elena–David) |
| `predefinidos` | 4 |
| `eventos` | 3 (uno anulado) |
| `recargas` | 3 |
| `configuracion` | 3 |
