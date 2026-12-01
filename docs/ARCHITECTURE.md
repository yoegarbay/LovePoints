# ARCHITECTURE.md — LovePoints

Arquitectura de la aplicación tal como está en la rama `main` (diciembre de 2026).
Las decisiones y su motivo están en `MEETINGS.md`; el contrato de la API, en `API.md`.

---

## 1. Qué es LovePoints

Aplicación web para que una **pareja** lleve la cuenta de sus *LovePoints* (una unidad interna, no dinero real).
Cada persona tiene un saldo; los **eventos** lo cambian según su efecto y las **recargas** lo aumentan.
Una asistente visual, **Freya**, muestra los mensajes y ayuda en los formularios.

| Concepto | Descripción |
|---|---|
| **Usuario** | Persona registrada, con `rol` (`usuario` o `superadmin`), un `codigo` personal (`ABC1234`) y un `saldo_inicial` opcional. |
| **Pareja** | Vínculo 1 a 1 entre dos usuarios, creado con el código del otro. Un usuario solo puede estar en una pareja. |
| **Predefinido** | Plantilla de evento (nombre, coste, efecto) propia de cada usuario. |
| **Evento** | Hecho de **una** persona de la pareja, con fecha, coste y efecto. Se puede **anular** (no se borra). |
| **Recarga** | Suma manual de puntos a una persona. |
| **Saldo** | Calculado por el BE: `saldo_inicial + recargas − eventos suyos que restan + eventos de su pareja que suman`. |

---

## 2. Vista general

```mermaid
flowchart LR
    subgraph Navegador
        L["index.php<br/>(landing)"]
        P["login · registro · vincular · app · admin<br/>(páginas PHP)"]
        JS["assets/js<br/>app.js (LoveState + lógica) · charts.js"]
        F["Freya"]
        CH["Chart.js<br/>(cdnjs)"]
        P --- JS
        JS --- F
        JS --- CH
    end

    subgraph Servidor["Servidor (Apache + PHP)"]
        API["api/*.php<br/>(un archivo por endpoint)"]
        C["api/comun.php<br/>(sesión, JSON, validaciones)"]
        M["models/<br/>User · Evento · …"]
        D["config/database.php<br/>(PDO)"]
        API --> C
        C --> M
        C --> D
        M --> D
    end

    DB[("MySQL<br/>db_inter2")]

    JS -- "fetch · POST formulario / GET<br/>cookie de sesión PHP" --> API
    API -- "JSON { ok, ... }" --> JS
    D --> DB
```

**Estilo:** aplicación PHP clásica en un único servidor.

- **Front-End:** páginas PHP con el HTML de cada pantalla + JavaScript sin frameworks que llama a la API con `fetch` y pinta los datos.
- **Back-End:** un archivo PHP por endpoint (patrón *Front Controller* simplificado: cada endpoint carga `comun.php`, valida y responde JSON) sobre PDO/MySQL, con sesiones nativas de PHP.

---

## 3. Stack

| Capa | Tecnología |
|---|---|
| Servidor | Apache + PHP 8 (Laragon en desarrollo; LAMP en Kubuntu según `INSTALL.md`) |
| Base de datos | MySQL 8, acceso con **PDO** y sentencias preparadas |
| Autenticación | Sesión de PHP (`$_SESSION['usuario_id']`) y cookie de sesión |
| Contraseñas | `password_hash` / `password_verify` (bcrypt) |
| Front-End | HTML + CSS (mobile-first, variables CSS) + JavaScript (clases ES6, `fetch`, `async/await`) |
| Gráficas | Chart.js 4.4.0 desde cdnjs |
| Almacenamiento en el navegador | `sessionStorage` (mensajes de Freya) |

---

## 4. Estructura de carpetas

```
LovePoints/
├── index.php            # Landing pública (SM)
├── login.php            # Iniciar sesión
├── registro.php         # Crear cuenta
├── vincular.php         # Ver mi código y vincular a la pareja
├── app.php              # Pantalla principal (saldos, eventos, gráficas, recargas, predefinidos)
├── admin.php            # Panel de administración (solo superadmin)
├── api/                 # 28 endpoints, uno por archivo (ver API.md)
│   ├── comun.php        # Funciones comunes de todos los endpoints
│   └── _evento_datos.php  # Validación compartida por evento_create y evento_update
├── models/              # Clases de datos: User, Evento, Pareja, Predefinido, Recarga
├── config/database.php  # Conexión PDO (Database::connect())
├── assets/
│   ├── css/style.css    # Estilos de toda la web (app + landing)
│   ├── js/app.js        # LoveState y lógica de todas las páginas
│   ├── js/charts.js     # Gráfica con Chart.js
│   └── img/             # logo.svg, logo-nombre.svg, freya.svg, freya-cara.svg
├── db.sql               # Crea db_inter2 con datos de ejemplo
├── datos_prueba.js      # Generador de datos de prueba (SM)
├── docs/                # Documentación (este archivo, API, BD, instalación, decisiones, Freya, wireframes)
└── README.md
```

---

## 5. Back-End

### 5.1 Patrón de un endpoint

```php
<?php
require __DIR__ . '/comun.php';     // sesión, cabecera JSON, $pdo, funciones
exigir_metodo('POST');             // 405 si no es POST
[$yo, $otro] = exigir_pareja();    // 401 sin sesión · 403 sin pareja
$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');   // 400 si falta
// ... consulta preparada con PDO ...
responder(['id' => $id], 201);     // { "ok": true, "id": ... }
```

Funciones de `comun.php`:

| Función | Para qué |
|---|---|
| `responder()` / `error_api()` | Responder `{ ok: true, ... }` o `{ ok: false, error }` con su código HTTP y terminar. |
| `exigir_metodo()` | `GET` o `POST`; si no, `405`. |
| `exigir_sesion()` / `exigir_pareja()` / `exigir_superadmin()` | Control de acceso (`401` / `403`). |
| `pareja_de()` / `usuario_por_id()` | Consultas que usan casi todos los endpoints. |
| `texto_obligatorio()`, `numero_positivo()`, `fecha_valida()`, `efecto_valido()`, `password_valida()`, `opcional()` | Validación de entradas. |

### 5.2 Modelos

| Clase | Uso en la API |
|---|---|
| `User` | `register`, `login` y `admin_usuario_create`: `getByEmail`, `verifyPassword`, `create` (hash + código único `ABC1234`), `update`. |
| `Evento` | `saldos` y `stats`: **`Evento::aplicarEfecto()`**, la única implementación de la regla del efecto. |
| `Pareja`, `Predefinido`, `Recarga` | Disponibles; los endpoints hacen esas consultas directamente con PDO. |

### 5.3 Regla central: el efecto de un evento (briefing, regla 3)

| `efecto` | Persona del evento | Su pareja |
|---|---|---|
| `resta` | −coste | 0 |
| `suma` | 0 | +coste |

Un evento anulado no cuenta.

```
saldo(persona) = saldo_inicial (0 si es NULL)
               + Σ recargas de la persona
               + Σ Evento::aplicarEfecto(evento, persona, su pareja)   // eventos no anulados de los dos
```

`stats.php` agrupa los mismos eventos por periodo (`2026-11`, `2026-T4` o `2026`) y aplica la misma regla.

### 5.4 Control de acceso

```mermaid
flowchart TD
    R[Petición a api/*.php] --> S{¿Sesión?}
    S -- No --> P1{¿register, login<br/>o check_login?}
    P1 -- Sí --> OK0[Permitido]
    P1 -- No --> E401[401]
    S -- Sí --> Q{Tipo de endpoint}
    Q -- "mi_codigo, vincular,<br/>pareja_estado, logout" --> OK1[Permitido]
    Q -- "predefinidos, eventos,<br/>recargas, saldos, stats" --> P{¿Tiene pareja?}
    P -- No --> E403[403]
    P -- Sí --> OK2[Solo datos propios / de la pareja]
    Q -- "admin_*" --> RS{¿superadmin?}
    RS -- No --> E403b[403]
    RS -- Sí --> OK3[Permitido]
```

- **Predefinidos:** solo los del usuario con sesión.
- **Eventos y recargas:** solo de las dos personas de la pareja; al crear o editar se comprueba que `usuario_id` es de la pareja.
- `registrado_por_id` guarda quién creó el evento (el usuario con sesión); `usuario_id`, de quién es.

### 5.5 Base de datos

Seis tablas en `db_inter2`. Diagrama, campos y relaciones en `DB_DESIGN.md`.

---

## 6. Front-End

### 6.1 Páginas

| Página | Qué hace |
|---|---|
| `index.php` | Landing pública (SM) con enlaces a login y registro. |
| `login.php` / `registro.php` | Formularios con validación en cliente; dos enlaces con aspecto de pestaña. |
| `vincular.php` | Muestra mi código (`mi_codigo.php`) y pide el de la pareja (`pareja_vincular.php`). |
| `app.php` | Saldos, eventos (alta, edición, anulación, filtros y ordenación), gráficas, recargas y predefinidos. |
| `admin.php` | Usuarios (alta, edición, baja) y parejas. Solo superadmin. |

Cada página lleva `<body data-pagina="...">` y el mismo `app.js` arranca lo que toca.

### 6.2 Flujo

```mermaid
flowchart TD
    L[Carga de cualquier página] --> C["GET check_login.php"]
    C -->|Sin sesión| LG["login.php<br/>(en login y registro se queda)"]
    C -->|superadmin| AD[admin.php]
    C -->|Sesión sin pareja| V[vincular.php]
    C -->|Sesión con pareja| A[app.php]
    A --> D["state.cargarDatos()<br/>pareja · saldos · eventos · predefinidos · recargas · gráfica"]
    D --> U["Acción del usuario<br/>(crear, editar, anular, filtrar…)"]
    U --> API[Llamada a la API]
    API --> RP[Actualiza state y repinta la parte afectada]
```

### 6.3 Estado global: `LoveState`

Una única instancia, `state`, en `assets/js/app.js`:

| Campo | Contenido |
|---|---|
| `usuario`, `pareja` | Usuario con sesión y la otra persona de la pareja. |
| `saldos`, `eventos`, `predefinidos`, `recargas` | Datos tal como los devuelve la API. |
| `filtros` | `persona`, `efecto`, `desde`, `hasta`, `mes`, `nombre`, `anulados` (se envían a `eventos_list.php`). |
| `orden` | Columna y sentido de la ordenación (la hace el FE). |
| `granularidad` | `mes`, `trimestre` o `año` (gráficas). |
| `mensajesFreya` | Últimos 5 mensajes (espejo en `sessionStorage`). |

Métodos: `cargarDatos()`, `actualizarSaldos()`, `filtrarEventos()`, `cargarPredefinidos()`, `cargarRecargas()`, `renderizarGraficas()`, `eventosOrdenados()`, `decirFreya()`.

Principios:

1. **Los saldos y las estadísticas nunca se calculan en el FE**: se piden siempre al BE.
2. **Filtros** en el BE; **ordenación** en el FE.
3. Todo mensaje al usuario sale por **Freya**.

### 6.4 Freya

Asistente solo de Front-End (`docs/FREYA.md`): habla al enfocar un campo de un formulario, muestra los errores (y el campo se marca en rojo con «!») y las confirmaciones, y en la app y el admin explica la página al pulsar «?».

### 6.5 Estilos

- `assets/css/style.css`, **mobile-first**; escritorio con `@media (min-width: 48rem)`.
- Variables en `:root`: colores (`--color-principal #7254D1`, `--color-secundario #F2A7C3`, suma verde, resta rojo), tipografía, espacios, radios y sombra.
- Suma y resta siempre con signo `+` / `−`, no solo color.
- Al final del archivo, los estilos de la landing; las clases que coinciden con la app van dentro de `#contenido`.

---

## 7. Riesgos conocidos y mejoras posibles

- Credenciales de la BD escritas en `config/database.php` (en producción, mejor variables de entorno).
- Sin protección CSRF ni transacciones en `admin_pareja_set`.
- `efecto` y `rol` son texto en la BD (se validan en PHP); mejor `ENUM` o `CHECK`.
- Anular un evento no se puede deshacer.
- Sin paginación en `eventos_list` ni `recargas_list`.
- Sin tests automáticos (las pruebas se hicieron a mano: ver `MEETINGS.md`, apartado 8).
