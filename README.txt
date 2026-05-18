SmPro Dashboard - Documentación de Proyecto

1. Visión General
-----------------
SmPro es una plataforma web administrada desde un panel interno (`admin/`) para gestionar cursos, socios, registros y automatizaciones, con integración opcional hacia un LMS Moodle y envío de correos vía PHPMailer.

2. Estructura Principal del Proyecto
-----------------------------------
Raíz:
- `index.html`: Página frontal de la aplicación.
- `registro_cursos.html`: Formulario público para registro a cursos.
- `thankyou.html`: Página de agradecimiento tras inscripciones/acciones.
- `site_config.json`: Configuración estática de MasterClass y calendario de eventos.
- `u274804667_dbsmpro.sql`: Dump de base de datos con esquema actual.
- `css/`: Estilos globales y SCSS.
- `img/`: Imágenes de la aplicación; también guarda avatars subidos.
- `PHPMailer/` y `PHPMailer/src/`: Librería PHPMailer local para envío de correos.
- `private/certificates/`: Directorio reservado para certificados.

Archivos de API y formularios públicos:
- `EnviarForm.php`: Procesa envíos de formularios desde el sitio.
- `notificar_compra.php`: Notificaciones de compra / pago.
- `obtener_configuracion_sitio.php`: Devuelve configuración del sitio.
- `obtener_cursos.php`: Lista de cursos disponibles.
- `obtener_socios.php`: Lista de socios / aliados.
- `obtener_codigo_disponible.php`: Información de códigos disponibles.
- `validar_codigo.php`: Valida códigos promocionales / de socio.
- `masterclass.php`: Página o API relacionada con masterclasses.

Carpeta `admin/`:
- `config.php`: Configuración principal de base de datos, ajustes por defecto y constantes de Moodle / cron.
- `platform.php`: Helper de plataforma, migración automática de tablas, Moodle sync, creación de tokens, permisos y utilidades.
- `index.php`: Panel administrativo principal, controlador de acciones, carga de tabs y lógica de CRUD central.
- `login.php`: Login de administración con soporte por `usuario` o `correo` y bloqueo de cuentas.
- `logout.php`: Cierre de sesión.
- `security_alert.php`: Flujo de alerta de seguridad y bloqueo temporal de administrador.
- `reset_password.php`: Flujo de restablecimiento de contraseña (existente en proyecto).
- `site_content.php`: Funciones y lógica de contenido de sitio, automatizaciones y eventos.
- `automation_runner.php`: Runner de automatizaciones vía CLI/cron o web, con opción de clave segura.
- `certificate_file.php`: Gestión de archivos de certificados.
- `export_report.php`: Exportación de reportes.
- `create_admin.php`: Creación de administrador (posible pagina o endpoint separado).

Carpeta `admin/tabs/`:
- `tab-admin.php`: Manejo de administradores, roles, avatares y creación/edición.
- `tab-cursos.php`: Gestión de cursos y sincronización con Moodle.
- `tab-codigos.php`: Control de códigos promocionales / códigos de socio.
- `tab-config.php`: Configuración general del sitio.
- `tab-socios.php`: Gestión de socios comerciales.
- `tab-registros.php`: Gestión de registros de cursos / masterclasses.
- `tab-profile.php`: Perfil del administrador, edición y foto de perfil.

3. Funcionalidades Principales
------------------------------
A. Autenticación y seguridad
- Login de administradores por nombre de usuario o correo.
- Bloqueo de cuentas y tokens de seguridad para restablecer contraseña.
- Control de permisos por rol: admin principal y administrador secundario.
- Perfil de admin con avatar y edición de contraseña.

B. Administración de contenido
- Creación / edición / eliminación de socios.
- Gestión de códigos, cursos, niveles y registros de usuarios.
- Configuración de MasterClass y eventos de calendario.
- Exportación de reportes y generación de certificados.

C. Integración con Moodle
- `admin/config.php` define:
  - `MOODLE_SITE_URL`
  - `MOODLE_API_TOKEN`
  - `MOODLE_API_PATH`
  - `MOODLE_COURSE_CATEGORY_ID`
- `admin/platform.php` y `admin/index.php` contienen funciones para:
  - crear/actualizar cursos en Moodle
  - buscar o crear usuarios Moodle
  - enrolar estudiantes en cursos Moodle
  - sincronizar registros de curso hacia Moodle
- Importante: sustituir `MOODLE_API_TOKEN` por el token webservice real.

D. Envío de correos
- PHPMailer local configurado en `admin/index.php`.
- Envía correos de restablecimiento, alertas de seguridad y notificaciones de inscripción.
- Soporte SMTP con autenticación y fallback a STARTTLS si falla el primer intento.

E. Automatizaciones
- `admin/automation_runner.php` ejecuta tareas periódicas y envíos programados.
- Permite ejecución CLI/cron o web con `key` de seguridad.
- Registra actividad en `admin/automation.log`.

4. Base de datos y tablas clave
-------------------------------
Tablas protegidas por migración automática en `admin/platform.php`:
- `admin_roles`
- `masterclass_history`
- `masterclass_registrations`
- `course_registrations`
- `event_reminder_logs`

Columnas agregadas a tablas existentes:
- `usuarios_admin`: `role_id`, `can_manage_*`, `correo`, `avatar_url`, `is_blocked`, `created_at`, `updated_at`, `last_login_at`, `password_reset_token`, `password_reset_expires_at`, `security_alert_token`, `security_alert_expires_at`
- `site_events`: campos de Zoom, duración, notas internas, etc.
- `cursos`: `moodle_course_id`
- `course_registrations`: `moodle_user_id`

Notas:
- `ensurePlatformTables()` crea y ajusta estructuras automáticamente cuando se conecta a la DB.
- Existen índices y llaves foráneas para mejorar integridad y desempeño.

5. Estado de la revisión de código
----------------------------------
- Se ejecutó `php -l` sobre los 41 archivos PHP del proyecto.
- Resultado: "No syntax errors detected" en todos los archivos.
- Esto confirma que no hay errores de sintaxis PHP en el proyecto actual.

6. Observaciones importantes / posibles problemas
------------------------------------------------
- `admin/index.php` contiene un posible error lógico en `enviarCorreoPHPMailer()`:
  - En la rama `elseif ($error === '')` se usa `$error` sin inicializar cuando `smtpConfig['port']` no es 465.
  - Esto puede provocar un aviso/runtime notice o impedir la lógica de fallback.
- `admin/config.php` tiene valores de Moodle por defecto y debe actualizarse con datos reales.
- `MOODLE_API_TOKEN` esté vacío por defecto; se debe configurar antes de usar la integración Moodle.
- La revisión es de estructura y sintaxis; no se probó la ejecución completa ni la importación del SQL.

7. Configuración inicial recomendada
-----------------------------------
1. Ajustar DB en `admin/config.php`:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
2. Configurar Moodle en `admin/config.php`:
   - `MOODLE_SITE_URL`
   - `MOODLE_API_TOKEN`
   - `MOODLE_API_PATH` (normalmente `/webservice/rest/server.php`)
   - `MOODLE_COURSE_CATEGORY_ID`
3. Definir clave opcional de cron:
   - `CRON_RUN_KEY` o variable de entorno `SMPRO_CRON_KEY`
4. Verificar la ruta de PHPMailer local y permisos de `img/admin_avatars`.

8. Recomendaciones de uso
--------------------------
- Admin principal debe ser el primer usuario de `usuarios_admin`.
- Usar `login.php` para acceder al panel.
- Ejecutar `admin/automation_runner.php?key=TU_CLAVE` o desde CLI con `--key=TU_CLAVE`.
- Para pruebas de Moodle, sincronizar primero un curso y luego una inscripción.

9. Archivos clave para modificar
--------------------------------
- `admin/config.php`: configuración general y credenciales.
- `admin/index.php`: lógica principal del panel y funciones de correo.
- `admin/platform.php`: migración de DB, Moodle sync y utilidades.
- `site_config.json`: contenido de MasterClass y eventos.
- `admin/automation_runner.php`: ejecución de tareas periódicas.

10. Contacto interno de la app
-----------------------------
- Workflow de admin:
  - `login.php` → `index.php` con tabs → `tab-*.php` para cada sección.
- Workflow de seguridad:
  - `security_alert.php` y `reset_password.php`.
- Workflow Moodle:
  - `admin/config.php` (credenciales) → `admin/platform.php` (`callMoodleApi`, `syncCourseToMoodle`, `syncCourseRegistrationToMoodle`).

---
Versión de revisión: 2026-05-17
Revisión realizada: validación de sintaxis PHP y análisis de estructura de archivos.
