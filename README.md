# LovePoints

Aplicación web para que una **pareja** lleve la cuenta de sus *LovePoints*: registrad los
eventos del día a día, mirad los saldos de los dos y comparad por mes, trimestre o año.
Los LovePoints son una unidad interna de la aplicación, **no dinero real**.

Proyecto académico basado en el briefing «FamilyCoinsApp», hecho por un equipo de tres:
Front-End (FE), Back-End (BE) y Scrum Master (SM).

## Cómo funciona

1. **Crea tu cuenta** y recibe tu código personal (3 letras y 4 números, por ejemplo `ABC1234`).
2. **Vincula a tu pareja** escribiendo su código.
3. **Registra eventos**. Cada evento es de una persona:
   - **Resta**: se le quitan los puntos a esa persona (lo habitual).
   - **Suma**: se le dan los puntos a su pareja (cuenta a favor del otro).
4. Mira los **saldos**, la **tabla de eventos** (con filtros y ordenación) y las **gráficas**.

También hay **predefinidos** (eventos que se repiten, a un toque), **recargas** (sumar puntos
a una persona) y un **panel de administración** para el superadmin.

## Requisitos

- Apache + PHP 8 (por ejemplo, Laragon en Windows o LAMP en Linux).
- MySQL 8 (o MariaDB) y phpMyAdmin.
- Conexión a internet en el navegador para las gráficas (Chart.js se carga desde cdnjs).

## Instalación rápida (Laragon)

1. Copia el proyecto en `C:\laragon\www\LovePoints` (o clónalo con Git).
2. En phpMyAdmin, **Importar** → `db.sql`. Crea la base `db_inter2` con datos de ejemplo.
   (Si la base ya existe, bórrala antes: `DROP DATABASE db_inter2;`.)
3. Revisa `config/database.php` (por defecto: `root`, sin contraseña, base `db_inter2`).
4. Abre `http://localhost/lovepoints/`.

Instalación completa en un servidor Kubuntu: [`docs/INSTALL.md`](docs/INSTALL.md).

## Cuentas de prueba

| Usuario | Email | Contraseña |
|---|---|---|
| Ana Pérez (pareja de Carlos) | `ana.perez@email.com` | `password` |
| Carlos Gómez (pareja de Ana) | `carlos.gomez@email.com` | `password` |
| Elena Ruiz (pareja de David) | `elena.ruiz@email.com` | `password` |
| David Ortolá (pareja de Elena) | `david.ortola@email.com` | `password` |
| Super Admin | `admin@familycoins.local` | `Admin1234` |

## Estructura

```
├── index.php                      Landing pública
├── login.php · registro.php       Acceso
├── vincular.php                   Vincular pareja
├── app.php                        Pantalla principal
├── admin.php                      Panel de administración
├── api/                           Un archivo PHP por endpoint (JSON)
├── models/                        Clases de datos (User, Evento…)
├── config/database.php            Conexión a la base de datos
├── assets/                        CSS, JavaScript e imágenes
├── db.sql                         Base de datos con datos de ejemplo
└── docs/                          Documentación
```

## Documentación

| Documento | Contenido |
|---|---|
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Arquitectura, carpetas, flujo y regla de negocio |
| [`docs/API.md`](docs/API.md) | Contrato de cada endpoint |
| [`docs/DB_DESIGN.md`](docs/DB_DESIGN.md) | Tablas, campos y relaciones |
| [`docs/INSTALL.md`](docs/INSTALL.md) | Instalación del servidor LAMP en Kubuntu |
| [`docs/MEETINGS.md`](docs/MEETINGS.md) | Decisiones técnicas e impedimentos |
| [`docs/FREYA.md`](docs/FREYA.md) | Freya, la asistente de la interfaz |
| [`docs/wireframes/`](docs/wireframes/) | Bocetos de las pantallas |

## Ramas y commits

- `main`: versión entregable. `feature/frontend`, `feature/backend` y `feature/ScrumMaster`: trabajo de cada rol.
- Commits con prefijo de rol: `FE: …`, `BE: …`, `SM: …`.
