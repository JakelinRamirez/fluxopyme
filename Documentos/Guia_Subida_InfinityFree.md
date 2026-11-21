# Guía Paso a Paso para Subir **FluxoPyme** a InfinityFree (Hosting Gratuito)

Esta guía explica cómo publicar **FluxoPyme** en Internet de forma 100% gratuita con **InfinityFree** (PHP 8 + MySQL + SSL gratis + sin anuncios) para que la **Ing. Claudia Jacqueline Meléndez García** pueda ingresar desde cualquier navegador.

---

## Archivos ya preparados en tu carpeta `deploy_infinityfree/`

Todo lo necesario ya está empacado y limpio (sin credenciales locales):
- **`deploy_infinityfree/htdocs/`** → Archivos listos para subir a la carpeta `htdocs` del hosting (solo ~1.4 MB).
- **`deploy_infinityfree/fluxopyme_htdocs.zip`** → Los mismos archivos comprimidos en `.zip` por si prefieres subir y descomprimir desde el File Manager.
- **`deploy_infinityfree/fluxopyme_completo.sql`** → Base de datos completa con las 22 tablas, los 6 roles, parámetros de El Salvador y las 5 empresas demo listas para importar en phpMyAdmin.

---

## Paso 1 — Crear tu cuenta y sitio gratuito en InfinityFree (5 min)

1. Entra a **https://www.infinityfree.com/** y haz clic en **Sign Up Now** (regístrate con tu correo y verifícalo).
2. En el panel de InfinityFree, haz clic en **Create Account** (el plan **Free**, `$0`).
3. Elige **Subdomain** (subdominio gratuito):
   - Nombre sugerido: `fluxopyme` (o `fluxopyme-anf`, `fluxopyme-g2`)
   - Extensión: `.infinityfreeapp.com` (o `.epizy.com` / `.rf.gd`)
   - Haz clic en **Check Availability** y luego **Create Account**.
4. Espera ~1 minuto a que el estado cambie a **Active** y abre el **Control Panel (VistaPanel)**.

---

## Paso 2 — Crear la base de datos MySQL e importar los datos (3 min)

1. En el **Control Panel**, busca la sección **DATABASES** y abre **MySQL Databases**.
2. En **Create New Database**, escribe `fluxopyme` y pulsa **Create Database**.
3. **Anota los 4 datos exactos** que aparecen en la tabla de abajo (los usarás en el Paso 3):
   - **MySQL Hostname:** ej. `sql203.infinityfree.com`
   - **MySQL Database Name:** ej. `if0_38123456_fluxopyme`
   - **MySQL User Name:** ej. `if0_38123456`
   - **MySQL Password:** *(es tu contraseña del panel de cuenta de InfinityFree; puedes verla en **Client Area → Account Details → Show Password**)*
4. En la misma pantalla de **MySQL Databases**, haz clic en el botón **phpMyAdmin** al lado de tu base de datos nueva.
5. Dentro de **phpMyAdmin**:
   - Selecciona tu base de datos en el panel izquierdo.
   - Ve a la pestaña **Importar (Import)**.
   - Haz clic en **Elegir archivo** y selecciona **`deploy_infinityfree/fluxopyme_completo.sql`**.
   - Baja al final y pulsa **Importar / Continuar (Go)**.
   - Espera el mensaje verde confirmando que se importaron las 22 tablas.

---

## Paso 3 — Configurar las 4 credenciales de producción (1 min)

Abre el archivo **`deploy_infinityfree/htdocs/config/config.php`** (con Bloc de notas o VS Code) y reemplaza únicamente las líneas 32–36 con los 4 datos que anotaste en el Paso 2:

```php
    $db = [
        'host' => 'sql203.infinityfree.com',      // <-- Tu MySQL Hostname
        'port' => 3306,
        'name' => 'if0_38123456_fluxopyme',       // <-- Tu MySQL Database Name
        'user' => 'if0_38123456',                 // <-- Tu MySQL User Name
        'pass' => 'TU_CONTRASEÑA_DE_INFINITYFREE',// <-- Tu contraseña de cuenta
    ];
```

Guarda el archivo. *(Nota: si prefieres, puedes pegarme aquí esos 4 datos y yo te actualizo el archivo y el `.zip` automáticamente.)*

---

## Paso 4 — Subir los archivos al hosting (3 min)

Tienes **dos opciones** (la Opción A con FileZilla es la más rápida y confiable):

### Opción A — Con FileZilla FTP (Recomendada)
1. En el **Client Area** de InfinityFree abre **FTP Details** y copia: `FTP Hostname` (`ftpupload.net`), `FTP Username` (`if0_XXXXXXXX`) y `FTP Password`.
2. Abre **FileZilla** (si no lo tienes, descárgalo gratis de https://filezilla-project.org/ — versión *FileZilla Client*).
3. Conéctate arriba poniendo Servidor, Usuario, Contraseña y Puerto `21`.
4. En el panel derecho (servidor remoto), entra a la carpeta **`htdocs/`** (si hay un `index2.html` de bienvenida, bórralo).
5. En el panel izquierdo (tu PC), entra a **`Proyecto_SistemaFinanciero_Grupo2\deploy_infinityfree\htdocs\`**, selecciona **todo** (`Ctrl + A`, incluyendo `.htaccess`, `index.php` y todas las carpetas) y arrástralo hacia `htdocs/` a la derecha.
6. En ~20 segundos estarán subidos los 114 archivos.

### Opción B — Desde el navegador (File Manager de InfinityFree, sin instalar nada)
1. En el **Client Area** de InfinityFree haz clic en **File Manager**.
2. Entra a la carpeta **`htdocs/`** (elimina `index2.html` si existe).
3. Pulsa el botón de **Subir (Upload)** abajo a la izquierda → **Upload Folder** (o **Upload and Unzip** si subes `fluxopyme_htdocs.zip` después de editar `config/config.php`).
4. Asegúrate de que **`index.php`** y **`.htaccess`** queden directamente dentro de `htdocs/` (no dentro de una subcarpeta `htdocs/htdocs/`).

---

## Paso 5 — Activar HTTPS gratuito (SSL) (2 min)

1. En el **Client Area** de InfinityFree ve al menú superior **Free SSL Certificates** → **New SSL Certificate**.
2. Escribe tu subdominio (ej. `fluxopyme.infinityfreeapp.com`), elige **GoGetSSL** o **ZeroSSL** y sigue los 2 clics para crear el registro CNAME automático e instalar el certificado.
3. En unos minutos tu sitio abrirá con candado seguro **`https://tu-subdominio.infinityfreeapp.com/`**.

---

## Paso 6 — Verificación final en la URL pública

Abre tu enlace público en el navegador y verifica:
1. Carga la portada **FLUXOPYME** con los **5 integrantes del Grupo 02**.
2. Pulsa **Entrar al Sistema** e ingresa como **Administrador General** (`admin@fluxopyme.com` / `Admin2026!`).
3. Comprueba que cargan el **Dashboard** con sus 2 gráficos, el **Balance General** (cuadrado), **Estado de Resultados**, **Ratios**, **Comparador sectorial**, **Planillas** y la descarga en **Excel (`.xlsx`)**.
4. Prueba acceder a `https://tu-subdominio.infinityfreeapp.com/config/config.php` → debe devolver **403 Forbidden**.

---

## Credenciales para entregar a la docente

| Rol | Empresa | Correo | Contraseña |
| :--- | :--- | :--- | :--- |
| **Administrador General** | Todas las empresas (5) | `admin@fluxopyme.com` | `Admin2026!` |
| **Administrador de Empresa** | Ferretería El Constructor | `gerente@elconstructor.sv` | `Gerente2026!` |
| **Administrador de Empresa** | Soluciones Digitales Pipil | `gerente@pipil.sv` | `Gerente2026!` |
| **Contador** | Ferretería El Constructor | `contador@elconstructor.sv` | `Contador2026!` |
| **Analista financiero** | Ferretería El Constructor | `analista@elconstructor.sv` | `Analista2026!` |
| **Recursos Humanos** | Ferretería El Constructor | `rrhh@elconstructor.sv` | `Rrhh2026!` |
| **Consultor** *(solo lectura)* | Ferretería El Constructor | `consultor@elconstructor.sv` | `Consultor2026!` |
