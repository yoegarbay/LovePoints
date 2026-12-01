# API.md — LovePoints

Contrato de cada endpoint (URL, método, parámetros y respuesta JSON).
Acordado entre FE y BE el 27/11/2026; actualizado el 01/12/2026 con la API definitiva.

## Reglas generales

- **Un archivo por endpoint** dentro de `/api/` (nombres del briefing).
- **Envío de datos**
  - `POST`: como formulario normal → el BE los lee en `$_POST`.
  - `GET`: parámetros en la URL → el BE los lee en `$_GET`.
- **Sesión:** cookie de sesión de PHP. El FE y la API están en el mismo dominio, así que
  `fetch` envía la cookie sin configurar nada.
- **Respuesta:** siempre JSON.
  - Correcta: `{ "ok": true, ... }`
  - Error: `{ "ok": false, "error": "Texto claro para el usuario" }` + código HTTP.
    El FE muestra `error` tal cual a través de Freya.
- **Códigos HTTP:** `200` bien · `201` creado · `400` datos mal · `401` sin sesión ·
  `403` sin permiso / sin pareja · `404` no existe · `405` método equivocado · `409` duplicado o conflicto.
- **Formatos:** fechas `AAAA-MM-DD` · números con punto (`12.5`) · `efecto`: `"resta"` | `"suma"` ·
  `rol`: `"usuario"` | `"superadmin"` · `anulado` / `activo`: `0` | `1`.
- Un campo opcional que llega vacío (`""`) se guarda como `NULL`.
- **Validaciones comunes:** contraseña de mínimo 4 caracteres y 1 mayúscula · código de pareja
  de 3 letras mayúsculas + 4 dígitos (`ABC1234`) · puntos (`coste`, `importe`) mayores que 0.

### Quién puede usar cada grupo

| Grupo | Requisito | Si no se cumple |
|---|---|---|
| `register`, `login`, `check_login` | Ninguno | — |
| `logout`, `mi_codigo`, `pareja_vincular`, `pareja_estado` | Sesión | `401` |
| Predefinidos, eventos, recargas, saldos, stats | Sesión **y** pareja | `401` / `403` |
| `admin_*` | Sesión con `rol = superadmin` | `401` / `403` |

---

## 1. Autenticación

### `POST /api/register.php`
Crea la cuenta, genera el código personal y **deja la sesión iniciada**.

| Campo | Obligatorio | Notas |
|---|---|---|
| `nombre` | Sí | |
| `email` | Sí | Formato válido y no repetido |
| `password` | Sí | Mínimo 4 caracteres y 1 mayúscula |
| `saldo_inicial` | No | Número; vacío = `NULL` (cuenta como 0) |

```json
{ "ok": true, "codigo": "TKA7787" }
```
Errores: `400` (datos), `409` («Ya existe una cuenta con ese email.»).

### `POST /api/login.php`
| Campo | Obligatorio |
|---|---|
| `email` | Sí |
| `password` | Sí |

```json
{ "ok": true, "tiene_pareja": false }
```
Errores: `401` («Email o contraseña incorrectos.»), `403` («Esta cuenta está dada de baja.»).

### `POST /api/logout.php`
Sin parámetros. Respuesta: `{ "ok": true }`.

### `GET /api/check_login.php`
Dice si hay sesión, si el usuario tiene pareja y quién es.

```json
{
  "ok": true,
  "sesion": true,
  "tiene_pareja": true,
  "usuario": { "id": 1, "nombre": "Ana Pérez", "email": "ana.perez@email.com", "codigo": "ANA0001", "rol": "usuario" }
}
```
Sin sesión: `{ "ok": true, "sesion": false, "tiene_pareja": false, "usuario": null }`.

### `GET /api/mi_codigo.php`
```json
{ "ok": true, "codigo": "ANA0001" }
```

---

## 2. Pareja

### `POST /api/pareja_vincular.php`
| Campo | Obligatorio | Notas |
|---|---|---|
| `codigo` | Sí | Código de la otra persona (`ABC1234`; se acepta en minúsculas) |

Respuesta: `{ "ok": true }`.
Errores: `400` (formato o tu propio código), `404` («No hay nadie con ese código.»),
`409` (tú o la otra persona ya tenéis pareja).

### `GET /api/pareja_estado.php`
La **otra** persona de la pareja, o `null`.
```json
{ "ok": true, "pareja": { "id": 2, "nombre": "Carlos Gómez", "codigo": "CAR0002" } }
```

---

## 3. Predefinidos (solo los del usuario con sesión)

| Endpoint | Recibe | Responde |
|---|---|---|
| `GET predefinidos_list.php` | — | `{ ok, predefinidos: [ { id, nombre, coste, efecto } ] }` |
| `GET predefinido_get.php` | `id` | `{ ok, predefinido }` |
| `POST predefinido_create.php` | `nombre`, `coste`, `efecto` | `{ ok, id }` (`201`) |
| `POST predefinido_update.php` | `id`, `nombre`, `coste`, `efecto` | `{ ok }` |
| `POST predefinido_delete.php` | `id` | `{ ok }` |

- El nombre es único por usuario → `409` «Ya tienes un predefinido con ese nombre.»
- Al borrar un predefinido, los eventos que lo usaban se quedan, con `predefinido_id = NULL`.

---

## 4. Eventos (de la pareja)

Un evento es **de una sola persona** (`usuario_id`). Su efecto en los saldos
(briefing, regla 3):

| `efecto` | Persona del evento | Su pareja |
|---|---|---|
| `resta` | −coste | — |
| `suma` | — | +coste |

| Endpoint | Recibe | Responde |
|---|---|---|
| `GET eventos_list.php` | filtros (ver abajo) | `{ ok, eventos: [ evento ] }` |
| `GET evento_get.php` | `id` | `{ ok, evento }` |
| `POST evento_create.php` | `usuario_id`, `nombre`, `coste`, `fecha`, `efecto`, `predefinido_id` (opcional) | `{ ok, id }` (`201`) |
| `POST evento_update.php` | `id` + los mismos campos | `{ ok }` |
| `POST evento_anular.php` | `id` | `{ ok }` |

`evento`:
```json
{
  "id": 7, "usuario_id": 2, "usuario_nombre": "Carlos Gómez", "registrado_por_id": 1,
  "predefinido_id": 1, "nombre": "Lavar los platos", "fecha": "2026-06-01 14:30:00",
  "coste": 5, "efecto": "resta", "anulado": 0
}
```

- `usuario_id` tiene que ser una de las dos personas de la pareja. `registrado_por_id` lo pone el BE.
- `fecha` se guarda como `DATETIME`: la app envía `AAAA-MM-DD` y recibe `AAAA-MM-DD hh:mm:ss`.
- Un evento anulado no se puede editar (`409`). Anular no se puede deshacer.

**Filtros de `eventos_list.php`** (todos opcionales):

| Parámetro | Efecto |
|---|---|
| `usuario` | Solo los eventos de esa persona |
| `efecto` | `resta` o `suma` |
| `desde`, `hasta` | Rango de fechas (`AAAA-MM-DD`, ambos incluidos) |
| `nombre` | El nombre contiene ese texto |
| `anulado` | Sin él → solo eventos **no** anulados. `anulado=1` → **todos** (también los anulados) |

El filtro «mes» lo convierte el FE en `desde`/`hasta`. La ordenación la hace el FE.

---

## 5. Recargas (de la pareja)

| Endpoint | Recibe | Responde |
|---|---|---|
| `GET recargas_list.php` | — | `{ ok, recargas: [ { id, usuario_id, usuario_nombre, importe, fecha, motivo } ] }` |
| `POST recarga_create.php` | `usuario_id`, `importe`, `fecha`, `motivo` (opcional) | `{ ok, id }` (`201`) |
| `POST recarga_delete.php` | `id` | `{ ok }` |

Una recarga **suma** el importe al saldo de esa persona.

---

## 6. Saldos y estadísticas (los calcula el BE)

### `GET /api/saldos.php`
```json
{ "ok": true, "saldos": [ { "usuario_id": 1, "nombre": "Ana Pérez", "saldo": 65 }, { "usuario_id": 2, "nombre": "Carlos Gómez", "saldo": 145 } ] }
```
`saldo = saldo_inicial + recargas − eventos suyos que restan + eventos de su pareja que suman`
(sin anulados; puede ser negativo).

### `GET /api/stats.php`
| Parámetro | Obligatorio | Valores |
|---|---|---|
| `granularidad` | No (por defecto `mes`) | `mes` \| `trimestre` \| `año` |
| `desde`, `hasta` | No | `AAAA-MM-DD` |

Puntos netos de cada persona por periodo, con la misma regla que el saldo (sin recargas ni anulados):
```json
{
  "ok": true,
  "periodos": ["2026-06"],
  "series": [
    { "usuario_id": 1, "nombre": "Ana Pérez",    "valores": [-10] },
    { "usuario_id": 2, "nombre": "Carlos Gómez", "valores": [-5] }
  ]
}
```
Etiquetas: mes `2026-11` · trimestre `2026-T4` · año `2026`.

---

## 7. Administración (solo `rol = superadmin`)

| Endpoint | Recibe | Responde |
|---|---|---|
| `GET admin_usuarios_list.php` | — | `{ ok, usuarios: [ { id, nombre, email, codigo, rol, activo, pareja_nombre } ] }` |
| `GET admin_usuario_get.php` | `id` | `{ ok, usuario }` |
| `POST admin_usuario_create.php` | `nombre`, `email`, `password`, `rol` | `{ ok, id }` (`201`) |
| `POST admin_usuario_update.php` | `id`, `nombre`, `email`, `rol`, `password` (vacía = no cambiarla) | `{ ok }` |
| `POST admin_usuario_baja.php` | `id` | `{ ok }` |
| `POST admin_pareja_set.php` | `usuario_1_id`, `usuario_2_id` | `{ ok }` |

- `pareja_nombre`: nombre de su pareja, o `null`.
- Baja **lógica** (`activo = 0`): el usuario no puede entrar, pero sus datos se conservan.
  El superadmin no puede darse de baja a sí mismo.
- `admin_pareja_set` deshace las parejas que tuvieran antes las dos personas y crea la nueva.
  Un superadmin no puede tener pareja.
