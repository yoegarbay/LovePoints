# MEETINGS.md — Decisiones técnicas de LovePoints

Registro de las decisiones técnicas tomadas durante el proyecto, con su motivo.
FE = Front-End · BE = Back-End · SM = Scrum Master.

---

## 1. Producto y alcance

| Fecha | Decisión | Motivo | Rol |
|---|---|---|---|
| Sprint 1 | Renombrar «FamilyCoinsApp» a **LovePoints**, solo en lo visible (textos, logo, títulos). Los puntos se muestran como «pts». | Darle identidad propia sin tocar nombres técnicos (tablas, endpoints, campos). | FE |
| Sprint 1 | **Freya**, una asistente visual (robot), muestra todos los mensajes al usuario: errores, avisos, confirmaciones y ayudas. | Un único sitio para los mensajes y una ayuda constante en los formularios. No cambia nada de la API. Detalle en `FREYA.md`. | FE |
| Sprint 1 | Los wireframes son un borrador orientativo, no vinculante. | Avanzar rápido y ajustar el diseño al implementar. | FE |
| 23/11 | Fuera de alcance por tiempo: Freya movible/ocultable y animaciones al pasar el ratón. | Priorizar lo que pide el briefing. | FE |

## 2. Front-End

| Fecha | Decisión | Motivo |
|---|---|---|
| Sprint 1 | Clase de estado **`LoveState`** (en lugar de `CoinsState`) con una única instancia `state`, en `assets/js/app.js`. | Una sola fuente de verdad para los datos de la interfaz. |
| Sprint 1 | Login y registro en **dos páginas** (`login.php`, `registro.php`) con dos enlaces con aspecto de pestaña. | Más simple que una sola página que cambie con JavaScript. |
| Sprint 2 | Paleta «Lavanda y rosa» (`#7254D1`, `#F2A7C3`), fuentes del sistema, **mobile-first** (escritorio con `@media (min-width: 48rem)`), variables CSS en `:root`. | Briefing (responsive, mobile-first). Sin fuentes externas: carga más rápida. |
| Sprint 2 | Suma y resta siempre con signo (`+` / `−`), no solo con color. | Accesibilidad: no depender del color. |
| Sprint 2 bis | Logotipo y Freya en SVG propio (`assets/img/`). En la cabecera va solo el nombre (`logo-nombre.svg`). | La cara de Freya ya aparece abajo; así no se repite. |
| Sprint 3 | Cada página dice quién es con `<body data-pagina="...">` y `app.js` arranca según eso. | Un único `app.js` para todas las páginas. |
| Sprint 3 | Al cargar cualquier página se llama a `check_login.php` y se redirige: sin sesión → login · sin pareja → vincular · superadmin → admin · con pareja → app. | Briefing: redirección según tenga o no pareja. |
| Sprint 3 | Validación en cliente con los mismos criterios que el BE (email, contraseña de 4 caracteres + 1 mayúscula, código `ABC1234`, puntos > 0). | Avisar antes de enviar; el BE vuelve a validar igualmente. |
| Sprint 3 | Formularios con `novalidate`: los errores los dice Freya, el campo se marca en rojo con «!». | Mensajes propios y claros en vez de los del navegador. |
| Sprint 3 | En registro: «Repite la contraseña» (no se envía), botón «Ver» y saldo inicial opcional. | Inspirado en la app de referencia del profesor. |
| Sprint 3 | Mensajes de Freya en `sessionStorage` (últimos 5 y el mensaje para la página siguiente), siempre con `try/catch`. Nunca eventos ni importes. | Las páginas son independientes y el estado en memoria se pierde al cambiar de página. |
| Sprint 4 | **Filtros** los aplica el BE (`eventos_list.php`); el filtro «mes» se convierte en `desde`/`hasta` en el FE. **Ordenación** (fecha, persona, puntos) en el FE. | Filtrar en el BE evita traer todos los eventos; ordenar en el FE es instantáneo. |
| Sprint 4 | Formularios de la app dentro de `<details>` plegables. | En el móvil la pantalla queda limpia. |
| Sprint 5 | **Chart.js 4.4.0** desde cdnjs, solo en `app.php`. Gráfica de barras por persona y periodo. | Briefing (Chart.js desde cdnjs). |
| Sprint 5 | Panel de admin como página propia del FE (`admin.php`) que usa los endpoints `admin_*`. | Mismo diseño y misma forma de trabajar que el resto de la app. |
| 01/12 | Un solo `assets/css/style.css` para la app y la landing. Las clases de la landing que coinciden con las de la app (`.seccion`, `.botones`, `.grafica`) van dentro de `#contenido`, el `<main>` de `index.php`. | Una sola paleta; que los estilos de la landing no cambien la app. |

## 3. Contrato FE ↔ BE (detalle en `API.md`)

| Fecha | Decisión | Motivo |
|---|---|---|
| 27/11 | **Un archivo por endpoint** en `/api/` con los nombres del briefing (`login.php`, `eventos_list.php`…), en vez de `auth.php`/`app.php`/`admin.php` con `?accion=`. | Es lo que define el briefing y el Excel de endpoints. |
| 27/11 | Los datos se envían como **formulario** (`$_POST`), no como JSON. | Es lo visto en clase y lo más sencillo en PHP. |
| 27/11 | Respuesta siempre JSON: `{ ok: true, ... }` o `{ ok: false, error }` con código HTTP adecuado. | El FE solo mira `ok` y muestra `error` tal cual con Freya. |
| 27/11 | `register.php` **deja la sesión iniciada**. | El usuario pasa directo a vincular sin volver a escribir sus datos. |
| 27/11 | `saldos.php` devuelve `[ { usuario_id, nombre, saldo } ]`, sin claves `yo`/`pareja`. | El FE no depende de quién está conectado para pintar los saldos. |
| 27/11 | `anulado=1` en `eventos_list` = incluir también los anulados; sin él, solo los activos. | Encaja con la casilla «Ver anulados» de la tabla. |

## 4. Back-End

| Fecha | Decisión | Motivo |
|---|---|---|
| 01/12 | Funciones comunes en `api/comun.php`: sesión, respuestas JSON, validaciones, comprobación de pareja y de superadmin. | No repetir código en los 28 endpoints. |
| 01/12 | La **regla del efecto** vive solo en `Evento::aplicarEfecto()` (`models/evento.php`): `resta` → −coste a la persona del evento; `suma` → +coste a su pareja. La usan `saldos.php` y `stats.php`. | Briefing: «la lógica del efecto vive en un único método de la clase Event» (regla 3). |
| 01/12 | Registro, login y alta desde admin usan la clase **`User`** (`models/user.php`): `getByEmail`, `verifyPassword`, `create` (hash bcrypt y código único `ABC1234`, reintentando si ya existe). | Briefing: clase User con hash, generación de código y `getByEmail`. |
| 01/12 | Sentencias preparadas (PDO) en todas las consultas, contraseñas con `password_hash`/`password_verify`, `session_regenerate_id()` al iniciar sesión. | Seguridad básica: inyección SQL, contraseñas y sesiones. |
| 01/12 | Cada endpoint comprueba que los datos son **de la pareja** (eventos, recargas) o **del usuario** (predefinidos); los `admin_*` comprueban `rol = superadmin`. | Control de acceso: nadie ve ni toca datos de otros. |
| 01/12 | Baja **lógica** de usuarios (`activo = 0`) y eventos **anulados** en vez de borrados. | Briefing: el historial se conserva. |
| 01/12 | El filtro «hasta» compara con `DATE(fecha)`. | `fecha` es `DATETIME`; así se incluye todo el último día. |
| 01/12 | Se elimina `admin/usuarios.php` (panel antiguo renderizado en servidor). | No funcionaba con la sesión actual y lo sustituye `admin.php`. |

## 5. Base de datos (detalle en `DB_DESIGN.md`)

| Fecha | Decisión | Motivo |
|---|---|---|
| Sprint 2 | Base `db_inter2` con 6 tablas: `usuarios`, `parejas`, `predefinidos`, `eventos`, `recargas`, `configuracion`. | Tablas del briefing. |
| Sprint 2 | `parejas.usuario_1_id` y `usuario_2_id` `UNIQUE` + `CHECK` de que sean distintos. | Briefing, regla 7: un usuario solo puede tener una pareja. |
| 01/12 | Datos de ejemplo con códigos válidos (`ANA0001`, `CAR0002`…) y contraseña del superadmin corregida (`Admin1234`). | Los anteriores (`USER-001`) no cumplían el formato y el hash del admin no correspondía a su contraseña. |

## 6. Repositorio y forma de trabajo

| Fecha | Decisión | Motivo |
|---|---|---|
| Sprint 1 | Ramas `feature/frontend`, `feature/backend` y `feature/ScrumMaster`; commits con prefijo de rol (`FE:`, `BE:`). | Briefing (estrategia de commits). |
| Sprint 4–5 | Las ramas se unen directamente en **`main`** mediante *pull requests*; `develop` no se usa. | Equipo pequeño y poco tiempo: menos pasos. |
| 01/12 | Toda la documentación en `docs/` (`API.md`, `ARCHITECTURE.md`, `DB_DESIGN.md`, `INSTALL.md`, `MEETINGS.md`, `FREYA.md`, `wireframes/`) y el `README.md` en la raíz. | Tenerlo todo en un solo sitio. |

## 7. Impedimentos y cómo se resolvieron

| Impedimento | Solución |
|---|---|
| El FE no podía conectar con la API: no había documentación de los campos JSON. | Se acordó un contrato FE ↔ BE (hoy `API.md`) y el BE adaptó los endpoints. |
| La primera API usaba `?accion=`, leía JSON y respondía `success` en lugar de `ok`. | Se revisó endpoint por endpoint y se reescribió según el contrato. |
| El código generado era `USR-XXXXX` y no se podía vincular. | Generación con la clase `User` (`ABC1234`). |
| Archivos vacíos del FE en la rama del BE (`login.php`, `app.php`…). | Se borraron de `feature/backend` para evitar conflictos al unir ramas. |
| Al unir el CSS de la landing se perdieron los estilos de la app. | Se rehízo `style.css`: estilos de la app + bloque de la landing al final. |
| La regla del efecto «suma» se aplicaba a la persona del evento en lugar de a su pareja. | Se corrigió usando `Evento::aplicarEfecto()` en saldos y estadísticas. |

## 8. Prueba de integración (01/12/2026)

Con MySQL real (`db_inter2`) y los datos de `db.sql`, se comprobó en móvil y escritorio:
login, registro, vincular con código nuevo, redirecciones, saldos, crear/editar/anular eventos,
«Ver anulados», filtros (persona, mes, fechas), ordenación, predefinidos, recargas, gráficas y
panel de admin (alta, edición, baja y parejas). Resultado: **todo correcto**.
