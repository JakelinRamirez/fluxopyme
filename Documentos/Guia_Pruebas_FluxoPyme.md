# Guía y Matriz de Pruebas (Testing QA) — **FluxoPyme**

**Universidad de El Salvador · Análisis Financiero (ANF115) · Grupo 2**  
**Entorno de prueba local:** `http://localhost/fluxopyme/` (XAMPP — PHP 8 + MariaDB)

Esta guía te indica **exactamente qué probar paso a paso** en el sistema antes de subirlo al hosting gratuito, y además sirve como **matriz formal de evidencias de pruebas** para el **Criterio 8 de la rúbrica** (pruebas de registros, cálculos, permisos y reportes).

---

## 1. Preparación y Accesos de Prueba

Antes de comenzar, asegúrate de que **Apache** y **MySQL** estén activos en XAMPP y abre `http://localhost/fluxopyme/`.

### Usuarios disponibles (ingresar desde `Entrar al Sistema`)
| ID | Rol | Empresa | Correo | Contraseña | Propósito en pruebas |
| :-: | :--- | :--- | :--- | :--- | :--- |
| U1 | **Administrador General** | Todas (5) | `admin@fluxopyme.com` | `Admin2026!` | Acceso global: empresas, usuarios, roles, parámetros, respaldo |
| U2 | **Administrador de Empresa** | Ferretería El Constructor | `gerente@elconstructor.sv` | `Gerente2026!` | Administra su empresa y crea contadores/analistas/consultores solo para su empresa |
| U3 | **Administrador de Empresa** | Soluciones Digitales Pipil | `gerente@pipil.sv` | `Gerente2026!` | Verifica aislamiento total entre empresas distintas |
| U4 | **Contador** | Ferretería El Constructor | `contador@elconstructor.sv` | `Contador2026!` | Ingresos/gastos, catálogo, saldos, estados y cierre de períodos |
| U5 | **Analista financiero** | Ferretería El Constructor | `analista@elconstructor.sv` | `Analista2026!` | Análisis horizontal/vertical, 9 ratios, comparador, presupuestos y proyecciones |
| U6 | **Recursos Humanos** | Ferretería El Constructor | `rrhh@elconstructor.sv` | `Rrhh2026!` | Empleados y planillas (sin acceso a estados ni usuarios) |
| U7 | **Consultor** | Ferretería El Constructor | `consultor@elconstructor.sv` | `Consultor2026!` | Solo lectura en su empresa (sin selector de empresas ni botones de edición) |

### Empresas cargadas por defecto
- **Sector Comercio (3):** *Ferretería El Constructor*, *Distribuidora Cuscatlán*, *Agroservicios Los Volcanes* (ideal para probar `comparacion()` con 2 competidoras).
- **Sector Servicios (2):** *Soluciones Digitales Pipil*, *Clínica Sonrisa Salvadoreña* (ideal para probar aviso de muestra reducida con 1 competidora).

---

## 2. Lista de Verificación Paso a Paso (Manual)

### Bloque A — Seguridad, Autenticación y Roles (RBAC) — *Criterio 6*
- [ ] **CP-01 Login fallido:** Intenta ingresar con `admin@fluxopyme.com` y contraseña incorrecta (`123456`).  
  *Esperado:* Mensaje de error indicando intentos restantes (sin revelar detalles técnicos).
- [ ] **CP-02 Login exitoso:** Haz clic en el usuario **Administrador** en el recuadro demo y pulsa *Iniciar sesión*.  
  *Esperado:* Redirige al **Panel financiero**, muestra el menú completo y la empresa activa en la barra superior.
- [ ] **CP-03 Permisos por rol (Consultor):** Cierra sesión e ingresa como **Consultor** (`consultor@fluxopyme.com`).  
  *Esperado:*
  - El menú lateral **oculta** *Usuarios*, *Roles*, *Empresas (crear)*, *Respaldo*, *Empleados* y *Planillas*.
  - En *Ingresos y gastos* **no aparecen** botones de *Nuevo ingreso*, *Editar* ni *Anular*.
  - Si escribes manualmente en el navegador `http://localhost/fluxopyme/index.php?r=usuario/index`, el sistema responde con página **403 Acceso denegado**.
- [ ] **CP-04 Permisos por rol (RR. HH.):** Ingresa como **Recursos Humanos** (`rrhh@fluxopyme.com`).  
  *Esperado:* Ve *Panel financiero*, *Empleados* y *Planillas*, pero si intenta entrar a `index.php?r=balance/index` recibe **403**.
- [ ] **CP-05 Protección de archivos internos:** Abre en una pestaña `http://localhost/fluxopyme/config/config.php`.  
  *Esperado:* El servidor bloquea el acceso con **403 Forbidden** (regla `.htaccess`).
- [ ] **CP-06 Cambio de contraseña:** En *Mi perfil* (esquina superior derecha), intenta poner una contraseña débil (`1234`).  
  *Esperado:* Rechaza indicando mínimo 8 caracteres con letras y números.

---

### Bloque B — Multi-Empresa y Períodos Fiscales
- [ ] **CP-07 Selector de empresa activa:** Como *Administrador*, cambia la empresa en el selector morado de la barra superior (ej. de *Agroservicios Los Volcanes* a *Ferretería El Constructor*).  
  *Esperado:* Todos los montos del Dashboard, movimientos, estados y empleados cambian de inmediato a la empresa elegida.
- [ ] **CP-08 Registrar una nueva empresa:** Ve a *Empresas → Nueva empresa*. Crea una empresa ficticia (ej. `Café Cuscatleco, S.A. de C.V.`, NIT `0614-101022-109-3`, Sector *Comercio*, Capital `$25,000`).  
  *Esperado:*
  - Se guarda sin errores y se selecciona como empresa activa.
  - Al entrar a *Catálogo de cuentas*, ya tiene las **59 cuentas** copiadas de la plantilla.
  - Al entrar a *Categorías*, ya tiene las **18 categorías base**.
  - Al entrar a *Períodos fiscales*, ya tiene abierto el período **2026**.
- [ ] **CP-09 Criterio 5 (División por cero cuando Ingresos = $0):** Con la empresa recién creada (sin movimientos), ve al *Panel financiero*.  
  *Esperado:* Ingresos `$0.00`, Gastos `$0.00`, Resultado `$0.00` y **% Gastos sobre ingresos = `N/D`** (sin error de división por cero). Luego registra solo un gasto de `$100.00` y verifica que `% Gastos` siga mostrando **`N/D`** (solo se calcula cuando ingresos > 0).
- [ ] **CP-10 Período cerrado:** Vuelve a *Ferretería El Constructor* y entra a *Períodos fiscales*. Observa que `2024` y `2025` están `CERRADO` y `2026` está `ABIERTO`. Intenta registrar un movimiento en *Ingresos y gastos* con fecha `2025-06-15`.  
  *Esperado:* El sistema lo rechaza indicando que la fecha no pertenece a un período fiscal abierto.

---

### Bloque C — Módulos Base: Categorías, Ingresos/Gastos, Dashboard y Reportes — *Criterios 4 y 5*
- [ ] **CP-11 Validación de monto y categoría:** En *Ingresos y gastos → Nuevo ingreso*, intenta guardar con monto `0` o `-50`.  
  *Esperado:* Error de validación (`El monto debe ser mayor que 0`). Además, al cambiar entre *Ingreso* y *Gasto*, el listado de categorías se filtra automáticamente.
- [ ] **CP-12 Alta, edición y anulación de movimiento:**
  1. Registra un **Ingreso** de `$1,500.00` con fecha `2026-11-18`, categoría *Ventas de mercadería*, comprobante `CCF-TEST-01`.
  2. Comprueba que aparece en el listado y suma al KPI de Ingresos.
  3. Edítalo a `$1,800.00` y guarda.
  4. Anúlalo con el botón rojo `X` (confirma en el diálogo).
  *Esperado:* El registro queda en estado `Anulado` (visible al filtrar por *Anulados*), deja de sumar en los KPIs y queda registrado en *Auditoría*.
- [ ] **CP-13 Filtros de transacciones:** Filtra por Tipo = *Gasto*, rango `2026-01-01` a `2026-03-31` y busca la palabra `"Alquiler"`.  
  *Esperado:* La tabla y las tarjetas superiores de resumen reflejan únicamente los gastos de alquiler del primer trimestre.
- [ ] **CP-14 Categorías:** Ve a *Categorías → Nueva categoría*, crea una categoría *Gasto* vinculada a una cuenta `5.*`. Intenta crear otra con el mismo nombre y tipo.  
  *Esperado:* Bloquea duplicados y exige cuenta contable del grupo correspondiente (`4.*` para ingreso, `5.*` para gasto).
- [ ] **CP-15 Reportes (Gráfico, PDF y CSV):** Ve a *Reportes*, selecciona `2026-01-01` a `2026-11-30` y genera el informe.
  1. Haz clic en **Imprimir / PDF** → verifica que abre la vista limpia membretada con NIT, NRC, razón social y totales listos para *Guardar como PDF*.
  2. Haz clic en **Exportar CSV** → abre el archivo en Excel y verifica tildes correctas (UTF-8 BOM) y totales al final.

---

### Bloque D — Contabilidad: Catálogo Jerárquico, Saldos, Balance General y Estado de Resultados
- [ ] **CP-16 Catálogo jerárquico:** Ve a *Catálogo de cuentas*. Verifica los 5 grupos (`1` Activos, `2` Pasivos, `3` Patrimonio, `4` Ingresos, `5` Costos y Gastos) con sangría padre-hijo y naturaleza `DEUDORA`/`ACREEDORA`. Crea una subcuenta `1.1.07` bajo `1.1 ACTIVO CORRIENTE`.  
  *Esperado:* Se inserta ordenada dentro de Activo Corriente. Si intentas crear `2.1.99` eligiendo como padre `1.1`, rechaza el código.
- [ ] **CP-17 Balance General cuadrado:** Ve a *Balance General* (empresa *Ferretería El Constructor*, año `2025`).  
  *Esperado:* Muestra alerta verde **`BALANCE CUADRADO`** comprobando `Activo = Pasivo + Patrimonio`, con subtotales jerárquicos y contra-cuentas (*Depreciación acumulada*, *Estimación incobrables*) restando correctamente.
- [ ] **CP-18 Detección de descuadre en Balance:** Ve a *Saldos por período*, elige el año abierto `2026`, ingresa `$10,000.00` en `1.1.01 Efectivo` y `$4,000.00` en `3.1.01 Capital social`, y guarda.  
  *Esperado:* Muestra alerta advirtiendo una **diferencia de `$6,000.00`**. Si luego agregas `$6,000.00` en `2.1.01 Proveedores` y guardas, el Balance 2026 pasa a **`BALANCE CUADRADO`**.
- [ ] **CP-19 Consolidar transacciones en Estado de Resultados:** En *Saldos por período* (`2026`), pulsa **Consolidar desde ingresos/gastos**.  
  *Esperado:* Las cuentas `4.*` y `5.*` se llenan automáticamente con los totales reales de las transacciones de 2026. Al ir a *Estado de Resultados (2026)*, se calculan automáticamente *Utilidad bruta*, *Utilidad operativa*, *Utilidad antes de impuestos*, *Reserva legal (7%)*, *ISR (25% o 30%)* y *Utilidad neta*.
- [ ] **CP-20 Estado de Resultados (2025) e Impresión:** Revisa *Estado de Resultados* para `2025` y prueba el botón **Imprimir / PDF**.

---

### Bloque E — Análisis Horizontal, Vertical, 9 Ratios y Comparador Sectorial `comparacion()`
- [ ] **CP-21 Análisis Horizontal:** Ve a *Análisis horizontal* (`2024` vs `2025`).  
  *Esperado:* En las pestañas *Balance General* y *Estado de Resultados* muestra los valores de 2024, 2025, variación absoluta `Δ US$`, variación porcentual `% Δ` y etiqueta de tendencia (*Aumento*, *Disminución* o *Estable*).
- [ ] **CP-22 Análisis Vertical:** Ve a *Análisis vertical* (`2025`).  
  *Esperado:*
  - En Balance General: `1 ACTIVO = 100.00 %`, `2 PASIVO = 100.00 %`, `3 PATRIMONIO = 100.00 %`, y cada cuenta muestra su barra y peso relativo sobre su grupo.
  - En Estado de Resultados: `Ventas netas = 100.00 %` y cada línea muestra su porcentaje sobre ventas.
  - Se renderizan ambos gráficos de barras.
- [ ] **CP-23 Los 9 Ratios Financieros:** Ve a *Ratios financieros* (`2025`).  
  *Esperado:* Muestra exactamente los **9 indicadores** agrupados en:
  1. *Liquidez:* Razón circulante y Prueba ácida.
  2. *Endeudamiento:* Grado de endeudamiento y Endeudamiento patrimonial.
  3. *Eficiencia:* Rotación de inventarios (con días) y Rotación de cuentas por cobrar (con días), con aviso de uso de saldo promedio 2024–2025.
  4. *Rentabilidad:* ROE, ROA y Margen sobre ventas.
  - Cada tarjeta tiene semáforo (verde/amarillo/rojo), fórmula, interpretación y gráfico de evolución histórica 2024–2025.
- [ ] **CP-24 Comparador sectorial `comparacion()` (exclusión de la empresa evaluada):**
  1. Estando en *Ferretería El Constructor* (Sector *Comercio*), entra a *Comparador sectorial* (`2025`).  
     *Esperado:* En el encabezado de empresas promediadas aparecen **solo** *Agroservicios Los Volcanes* y *Distribuidora Cuscatlán* (**NO** aparece *Ferretería El Constructor*). Se muestra el gráfico de barras comparativo y la evaluación (*Mejor que el sector / En línea / Por debajo*), respetando que en *Endeudamiento* menor es mejor.
  2. Cambia a *Soluciones Digitales Pipil* (Sector *Servicios*) y abre *Comparador sectorial* (`2025`).  
     *Esperado:* Compara únicamente contra *Clínica Sonrisa Salvadoreña* y muestra el aviso informativo de **muestra reducida (1 competidora)**.

---

### Bloque F — Empleados, Planillas, Presupuestos y Proyecciones
- [ ] **CP-25 Empleados:** Ve a *Empleados*, crea un nuevo empleado con DUI `04567891-2` y salario `$850.00`. Intenta crear otro con el mismo DUI.  
  *Esperado:* Crea el primero y bloquea el DUI duplicado.
- [ ] **CP-26 Planillas (El Salvador):** Ve a *Planillas*:
  1. Abre la planilla de **Octubre 2026** (*APROBADA*) → verifica que no tiene botón de eliminar ni modificar, y prueba **Imprimir / PDF**.
  2. Abre **Noviembre 2026** (*BORRADOR*) → verifica en un empleado con salario `> $1,000` que el **ISSS laboral** tenga tope exacto en **`$30.00`** (`3% × $1,000`), **AFP laboral** sea `7.25%`, la **Renta** siga el Decreto N.° 10 sobre `Salario - ISSS - AFP` y aparezcan *ISSS patronal (7.5%)*, *AFP patronal (8.75%)* e *INSAFORP (1%)* por tener ≥ 10 empleados.
  3. Genera la planilla de **Diciembre 2026**, revísala y apruébala (o elimina el borrador).
- [ ] **CP-27 Presupuestos vs. Real:** Ve a *Presupuestos → vs. Real* en el *Presupuesto Maestro 2026*.  
  *Esperado:* Muestra gráfico mensual de gasto presupuestado vs. gasto real, tabla por cuenta con `% Ejecución` y badge rojo **`Excedido`** si algún gasto real superó lo presupuestado. Prueba editar un monto mensual con el botón *Repartir anual*.
- [ ] **CP-28 Proyecciones financieras:** Ve a *Proyecciones*, abre las 2 existentes (*Porcentaje* y *Tendencia lineal*) y crea una nueva a 4 años.  
  *Esperado:* Muestra gráfico de líneas con histórico + 3 escenarios (**Pesimista**, **Base**, **Optimista**) y tablas detalladas por escenario.

---

### Bloque G — Parámetros, Auditoría, Respaldo y Usabilidad — *Criterio 6*
- [ ] **CP-29 Parámetros legales:** Ve a *Parámetros legales* y revisa las 15 tasas y la tabla de renta mensual.
- [ ] **CP-30 Bitácora de auditoría:** Ve a *Auditoría* y filtra por módulo *Transacciones* o *Seguridad*.  
  *Esperado:* Aparecen registrados todos los inicios de sesión, intentos fallidos, altas, ediciones y anulaciones que acabas de hacer, con usuario, fecha/hora e IP.
- [ ] **CP-31 Respaldo SQL:** Ve a *Respaldo* y pulsa **Descargar respaldo SQL**.  
  *Esperado:* Se descarga un archivo `respaldo_fluxopyme_YYYYMMDD_HHMMSS.sql` no vacío con todas las sentencias `CREATE TABLE` e `INSERT INTO`.
- [ ] **CP-32 Diseño y Responsividad:** Reduce el ancho de la ventana del navegador (o usa `F12 → Vista móvil`).  
  *Esperado:* El menú lateral se colapsa en botón hamburguesa, las tablas tienen scroll horizontal limpio y se mantiene la estética morada formal y tecnológica.
- [ ] **CP-33 Datos institucionales:** Abre el menú del usuario (arriba a la derecha) → *Acerca de*.  
  *Esperado:* Muestra Universidad de El Salvador, ANF115, Ing. Claudia Jacqueline Meléndez García, Grupo 2 y los integrantes con sus carnets.

---

## 3. Pruebas Automatizadas Incluidas

Puedes ejecutar en cualquier momento desde PowerShell las pruebas automáticas del proyecto:

```powershell
# 31 pruebas unitarias de cálculos financieros, balances, ratios, comparacion(), planillas y backup
C:\xampp\php\php.exe tests\run.php

# 40 rutas HTTP autenticadas + aislamiento multi-empresa + protección .htaccess + RBAC 403
C:\xampp\php\php.exe tests\http_smoke.php
```

---

## 4. Matriz Resumen de Evidencias (Lista para el Informe Final — Criterio 8)

| ID | Módulo | Caso de prueba | Resultado esperado | Estado |
| :-: | :--- | :--- | :--- | :-: |
| CP-01 | Seguridad | Login con contraseña inválida | Rechazo seguro + conteo de intentos | [ ] |
| CP-03 | RBAC | Consultor accede a `usuario/index` | Bloqueado con HTTP 403 | [ ] |
| CP-05 | Seguridad | Acceso directo a `config/config.php` | Bloqueado con HTTP 403 por `.htaccess` | [ ] |
| CP-08 | Multi-empresa | Crear nueva empresa | Crea catálogo (59 cuentas), categorías (18) y período | [ ] |
| CP-09 | Dashboard | Empresa con Ingresos = `$0.00` | `% Gastos` muestra `N/D` sin error | [ ] |
| CP-10 | Períodos | Registrar gasto en período cerrado (`2025`) | Validación rechaza la fecha | [ ] |
| CP-11 | Transacciones | Registrar monto `<= 0` | Validación rechaza el monto | [ ] |
| CP-12 | Transacciones | Ciclo completo crear → editar → anular | Totales actualizados + trazabilidad en auditoría | [ ] |
| CP-15 | Reportes | Exportar período a PDF (impresión) y CSV | Membrete fiscal completo y CSV válido en Excel | [ ] |
| CP-17 | Balance General | Ecuación patrimonial `2025` | `Activo = Pasivo + Patrimonio` (`Cuadrado`) | [ ] |
| CP-18 | Balance General | Saldo descuadrado en `2026` | Alerta muestra diferencia exacta en US$ | [ ] |
| CP-19 | Resultados | Consolidar transacciones `2026` | Calcula utilidad bruta, operativa, reserva 7%, ISR y neta | [ ] |
| CP-21 | Análisis Horiz. | Comparativa `2024` vs `2025` | Calcula `Δ US$`, `% Δ` y tendencia cuenta por cuenta | [ ] |
| CP-22 | Análisis Vert. | Peso porcentual `2025` | Grupos suman 100% y ER sobre ventas netas | [ ] |
| CP-23 | Ratios | Cálculo de los 9 indicadores | Liquidez (2), Endeudamiento (2), Eficiencia (2), Rentabilidad (3) | [ ] |
| CP-24 | Comparador | `comparacion()` en Comercio y Servicios | Promedia competidoras excluyendo a la empresa evaluada | [ ] |
| CP-26 | Planillas | Cálculo salarial El Salvador | ISSS tope `$30`, AFP `7.25%`, Renta Decreto 10, aportes patronales | [ ] |
| CP-27 | Presupuestos | Comparativo Presupuesto vs. Real | Variaciones y alertas en gastos excedidos | [ ] |
| CP-28 | Proyecciones | Proyección 3 años (Porcentaje y Tendencia) | Gráfico y tablas con escenarios Pesimista, Base y Optimista | [ ] |
| CP-31 | Respaldo | Descargar respaldo `.sql` en PHP puro | Descarga SQL completo restaurable en phpMyAdmin | [ ] |

> **Nota para restaurar los datos demo después de probar:** Si durante tus pruebas creas empresas, saldos o movimientos de prueba y quieres dejar la base de datos limpia otra vez antes de subirla al hosting, ejecuta:
> ```powershell
> C:\xampp\php\php.exe tools\generar_seed.php
> ```
