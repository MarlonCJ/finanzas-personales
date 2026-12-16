# Finanzas Personales

Aplicación web instalable (PWA) para gestión de finanzas personales construida con **Laravel 13**, **PHP 8.4**, **Tailwind CSS v4** y **Alpine.js**.

## Módulos incluidos
- **Autenticación y Perfil:** registro con categorías base automáticas, login con protección contra fuerza bruta y gestión de perfil/contraseña.
- **Cuentas y Categorías:** efectivo, bancos, billeteras digitales, tarjetas de crédito (con cupo/corte), categorías y subcategorías.
- **Movimientos y Transferencias:** ingresos, gastos y transferencias entre cuentas propias con precisión `DECIMAL(15,2)`, `DB::transaction()` + `lockForUpdate()`, comprobantes en disco privado e importación/exportación CSV segura.
- **Dashboard, Presupuestos, Recurrentes y Metas:** KPIs mensuales, presupuestos con roll-up de subcategorías y alertas, pagos recurrentes automáticos (`php artisan finance:process-recurring`) y metas de ahorro con transferencia vinculada.
- **Configuración del Sistema:** tema Claro/Oscuro/Sistema, 7 colores de acento en vivo, densidad compacta, modo privacidad, avatar privado y tutorial interactivo de 6 pasos.
- **Google Calendar, Google Drive y Portabilidad Total:** configuración OAuth 2.0 directamente desde `/integraciones` (credenciales cifradas AES-256), eventos de gastos/festividades en Google Calendar, reportes Excel (`.xlsx`) de 4 hojas y **copia de seguridad completa + restauración (`.json` con SHA-256)** tanto en local como desde Google Drive.

---

## Instalación en PC local

### Opción A — Modo portable sin MySQL (SQLite)
```powershell
composer install
npm install && npm run build
copy .env.example .env
php artisan key:generate
php artisan finance:prepare-portable
```
En `.env` configura `DB_CONNECTION=sqlite` (comentando las líneas `DB_HOST`/`DB_DATABASE`), luego ejecuta:
```powershell
php artisan migrate --seed
php artisan serve
```

### Opción B — Con MySQL (XAMPP)
Crea la base de datos `finanzas` en MySQL, verifica `DB_CONNECTION=mysql` en `.env` y ejecuta:
```powershell
php artisan migrate --seed
php artisan serve
```

---

## Instalación como App en Escritorio y Móvil (PWA)
La plataforma incluye `manifest.webmanifest`, íconos y `Service Worker` seguro (sin cachear datos financieros privados):
- **Windows / Mac (Chrome o Edge):** abre la aplicación y pulsa **«Instalar aplicación»** en el menú lateral (o el ícono de instalación en la barra de direcciones).
- **Android (Chrome):** abre la URL → menú `⋮` → **Instalar aplicación**.
- **iPhone / iPad (Safari):** botón **Compartir** → **Añadir a pantalla de inicio**.

*(Para acceso desde celular en tu red Wi-Fi local, puedes iniciar con `php artisan serve --host=0.0.0.0 --port=8000` o publicarla en un servidor HTTPS).*

---

## Instalación fácil con Asistente Gráfico (Windows, macOS y Linux)

Cualquier persona puede instalar la aplicación sin editar archivos técnicos usando el **Asistente Gráfico de Instalación (`/instalar`)** desde la carpeta `instaladores/`:
- **Windows:** doble clic en `instaladores/windows/instalar-windows.bat`.
- **macOS:** ejecuta `chmod +x instaladores/macos/instalar-macos.sh && ./instaladores/macos/instalar-macos.sh`.
- **Linux:** ejecuta `chmod +x instaladores/linux/instalar-linux.sh && ./instaladores/linux/instalar-linux.sh`.
- **Android:** instala el APK ubicado en `instaladores/android/FinanzasPersonales.apk`.

El asistente verifica los requisitos del equipo, permite elegir **SQLite Portable (sin MySQL)** o MySQL, crea la cuenta principal, aplica tu tema/color e incluso permite restaurar una copia `.json` de otro PC. Una vez instalado, `/instalar` se bloquea automáticamente mediante `storage/app/installed.lock`.

---

## Empaquetar como instalador ejecutable nativo (`.exe`, `.dmg`, `.AppImage`)
Este proyecto es 100% compatible con **NativePHP Desktop** (Laravel 13 + PHP embebido + SQLite) para generar ejecutables que se instalan sin PHP ni XAMPP:
```powershell
composer require nativephp/desktop
php artisan native:install
php artisan native:run
```
Para generar los instaladores finales por sistema operativo:
```powershell
php artisan native:build win x64     # Instalador .exe para Windows
php artisan native:build mac arm64   # Instalador .dmg para macOS
php artisan native:build linux x64   # Instalador .AppImage para Linux
```

---

## Pruebas automatizadas
```powershell
php artisan test
```
