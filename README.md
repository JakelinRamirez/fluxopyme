# FluxoPyme — Sistema de Gestión y Análisis Financiero

**Universidad de El Salvador** · **Análisis Financiero (ANF115)** · **Grupo 02**  
**Docente:** Ing. Claudia Jacqueline Meléndez García

## Integrantes
- Jakelin Johana Ramírez Hernández (`RH21014`)
- Santiago Tadeo Del Pinal Chávez (`DP19004`)
- David Josué Vásquez Pérez (`VP20002`)
- Stefany Lisseth Hernández Nunfio (`HN21006`)
- Jaime Eduardo Vigil Cardona (`VC18049`)

---

## Ejecución local en XAMPP

1. Inicie **Apache** y **MySQL** en el Panel de Control de XAMPP.
2. Abra en su navegador: **http://localhost/fluxopyme/**
3. El enlace simbólico `C:\xampp\htdocs\fluxopyme` apunta directamente a `app_fluxopyme/`.
4. La configuración local de base de datos se encuentra en `app_fluxopyme/config/config.local.php` (base de datos `fluxopyme`).

### Usuarios del sistema (entorno de pruebas)
| Rol | Empresa asignada | Correo | Contraseña |
| :--- | :--- | :--- | :--- |
| **Administrador General** | Todas las empresas (5) | `admin@fluxopyme.com` | `Admin2026!` |
| **Administrador de Empresa** | Ferretería El Constructor | `gerente@elconstructor.sv` | `Gerente2026!` |
| **Administrador de Empresa** | Soluciones Digitales Pipil | `gerente@pipil.sv` | `Gerente2026!` |
| **Contador** | Ferretería El Constructor | `contador@elconstructor.sv` | `Contador2026!` |
| **Analista financiero** | Ferretería El Constructor | `analista@elconstructor.sv` | `Analista2026!` |
| **Recursos Humanos** | Ferretería El Constructor | `rrhh@elconstructor.sv` | `Rrhh2026!` |
| **Consultor** *(solo lectura)* | Ferretería El Constructor | `consultor@elconstructor.sv` | `Consultor2026!` |

### Regenerar datos y ejecutar pruebas automatizadas
```powershell
C:\xampp\php\php.exe tools\generar_seed.php
C:\xampp\php\php.exe tests\run.php
C:\xampp\php\php.exe tests\http_smoke.php
```
