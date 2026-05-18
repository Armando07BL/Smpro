# Cambios Implementados - SmPro Platform v2.0

**Fecha**: 18 de Mayo de 2026  
**Versión**: 2.0  
**Estado**: ✅ Completado

---

## 📋 RESUMEN DE CAMBIOS

Se han implementado todos los cambios solicitados para mejorar la gestión de cursos y su integración con Moodle:

### 1. ✅ BASE DE DATOS - Cambios Estructurales

**Archivo**: `u274804667_dbsmpro_updated.sql`

#### Nuevas Columnas en tabla `cursos`:
- `imagen_archivo` VARCHAR(255) - Almacena el nombre del archivo de imagen
- `imagen_url` VARCHAR(500) - Almacena la URL completa de la imagen

#### Nuevas Columnas en tabla `curso_nivel`:
- `moodle_course_id` INT NULL - ID del curso en Moodle para cada nivel específico
- Índice: `idx_curso_nivel_moodle_course_id`

#### Nuevas Columnas en tabla `course_registrations`:
- `moodle_course_id` INT NULL - Almacena el ID del curso específico de Moodle al que se registró el estudiante
- Índice: `idx_course_regs_moodle_course_id`

**Directiva de Migración**: El SQL incluye directivas `ALTER TABLE` al inicio que migran la BD actual sin perder datos.

---

### 2. ✅ LÓGICA DE MOODLE - Cursos por Nivel

**Archivo Modificado**: `admin/platform.php`

#### Nuevas Funciones:

##### `storeCoursImage($file)`
- Almacena imágenes de cursos en `/img/curso_images/`
- Formatos soportados: JPG, PNG, WEBP, GIF
- Tamaño máximo: 5MB
- Retorna: `['success' => true, 'filename' => '...', 'url' => '...']`

##### `syncCourseByLevelToMoodle($pdo, $courseId)`
- **Crea múltiples cursos en Moodle** (uno por cada nivel)
- Nombre en Moodle: "Nombre del Curso - Nivel" (ej: "Ofimática - Básico")
- Guarda el ID de Moodle en tabla `curso_nivel` para cada nivel
- Retorna información de todos los cursos creados

##### `getMoodleCourseIdForRegistration($pdo, $courseId, $levelId)`
- Obtiene el ID correcto de Moodle para un registro
- **Diferencia entre cursos normales y por nivel**:
  - Cursos normales: Usa `cursos.moodle_course_id`
  - Cursos por nivel: Usa `curso_nivel.moodle_course_id` del nivel específico

#### Función Actualizada:

##### `syncCourseRegistrationToMoodle($pdo, $registrationId)`
- Ahora usa `getMoodleCourseIdForRegistration()` para obtener el curso correcto
- Guarda `moodle_course_id` en `course_registrations` además de `moodle_user_id`
- **Garantiza que estudiantes se registren en el curso de su nivel específico**

---

### 3. ✅ INTERFAZ DE ADMINISTRACIÓN - Formulario de Cursos

**Archivo Modificado**: `admin/tabs/tab-cursos.php`

#### Cambios en el Formulario:

1. **Se quitó**: Selector de Iconos FontAwesome
2. **Se agregó**: Upload de Imágenes
   - Input type="file" con aceptación: JPEG, PNG, WEBP, GIF
   - Preview de imagen antes de guardar
   - Campo hidden para mantener imagen actual al editar

3. **Campo de Imagen Visible Siempre**
   - ✅ Se muestra tanto en Cursos Normales como en Cursos por Nivel
   - No se oculta según el tipo de curso

#### Cambios en Listados:

**Cursos Normales**:
- ❌ Removida columna "Icono"
- ✅ Agregada columna "Imagen" con thumbnail 40x40px
- Si no hay imagen: Muestra placeholder gris

**Cursos por Nivel**:
- ❌ Removida columna "Icono"
- ✅ Agregada columna "Imagen" con thumbnail 40x40px
- Si no hay imagen: Muestra placeholder gris

---

### 4. ✅ PROCESAMIENTO DE FORMULARIO

**Archivo Modificado**: `admin/index.php`

#### Acción: `guardar_curso`

**Nuevas Funcionalidades**:

1. **Procesamiento de Imagen**:
   ```php
   if (!empty($_FILES['curso_imagen'])) {
       $imageResult = storeCoursImage($_FILES['curso_imagen']);
       $imagen_archivo = $imageResult['filename'];
       $imagen_url = $imageResult['url'];
   }
   ```

2. **Guardado en BD**:
   - Inserta/Actualiza `imagen_archivo` e `imagen_url` en tabla `cursos`

3. **Sincronización Inteligente con Moodle**:
   ```php
   if ($id_tipo == 2) {
       // Curso por Nivel: Crea 3 cursos en Moodle (uno por nivel)
       $syncResult = syncCourseByLevelToMoodle($pdo, $id);
   } else {
       // Curso Normal: Crea 1 curso en Moodle
       $syncResult = syncCourseToMoodle($pdo, $id);
   }
   ```

#### Funciones JavaScript Actualizadas:

- `editarCurso()`: Ahora carga y muestra preview de imagen
- `limpiarFormularioCurso()`: Limpia imagen y preview
- `toggleIconoCurso()`: **LA SECCIÓN DE IMAGEN YA NO SE OCULTA**
- `previewImagenCurso()`: Nueva función para preview en tiempo real

---

### 5. ✅ PÁGINA PÚBLICA - Registro de Cursos

**Archivo Modificado**: `payment_js_improved.js`

#### Función: `renderizarCursosEnDOM()`

**Cambios**:

1. **Cursos Normales**:
   - ❌ Se removió: `curso-icon-circle` con icono FontAwesome
   - ✅ Se agregó: Imagen con altura 200px (object-fit: cover)
   - Fallback: Si no hay imagen, muestra el icono (para retrocompatibilidad)

2. **Cursos por Nivel**:
   - ❌ Se removió: `curso-icon-circle` con icono FontAwesome
   - ✅ Se agregó: Imagen con altura 150px en columna izquierda
   - Fallback: Si no hay imagen, muestra el icono

---

## 📂 ARCHIVOS MODIFICADOS

```
✅ e:\Smpro\u274804667_dbsmpro_updated.sql       (SQL actualizado)
✅ e:\Smpro\admin\platform.php                   (Funciones Moodle)
✅ e:\Smpro\admin\tabs\tab-cursos.php            (Formulario)
✅ e:\Smpro\admin\index.php                      (Procesamiento)
✅ e:\Smpro\payment_js_improved.js               (UI Pública)
```

---

## 🚀 INSTRUCCIONES DE IMPLEMENTACIÓN

### PASO 1: Actualizar Base de Datos

```sql
-- 1. Hacer backup de la BD actual
-- 2. Importar u274804667_dbsmpro_updated.sql
-- 3. Ejecutar:
ALTER TABLE `cursos` ADD COLUMN `imagen_archivo` VARCHAR(255) NULL;
ALTER TABLE `cursos` ADD COLUMN `imagen_url` VARCHAR(500) NULL;
ALTER TABLE `curso_nivel` ADD COLUMN `moodle_course_id` INT NULL;
ALTER TABLE `curso_nivel` ADD INDEX `idx_curso_nivel_moodle_course_id` (`moodle_course_id`);
ALTER TABLE `course_registrations` ADD COLUMN `moodle_course_id` INT NULL;
ALTER TABLE `course_registrations` ADD INDEX `idx_course_regs_moodle_course_id` (`moodle_course_id`);
```

### PASO 2: Crear Directorio para Imágenes

```bash
mkdir -p /img/curso_images
chmod 755 /img/curso_images
```

### PASO 3: Sincronizar Cursos Existentes

```php
// En admin/index.php o en un script de migración:
$stmt = $pdo->query("SELECT id, id_tipo FROM cursos WHERE id_tipo = 2");
$cursos = $stmt->fetchAll();

foreach ($cursos as $curso) {
    syncCourseByLevelToMoodle($pdo, $curso['id']);
}
```

### PASO 4: Probar Funcionalidades

1. **Crear Curso Normal**:
   - Ir a Admin → Cursos
   - Seleccionar tipo "Curso Normal"
   - Subir imagen
   - Guardar
   - ✅ Debe crear 1 curso en Moodle

2. **Crear Curso por Nivel**:
   - Seleccionar tipo "Curso por Nivel"
   - Subir imagen (VISIBLE)
   - Guardar
   - Agregar precios por nivel
   - ✅ Debe crear 3 cursos en Moodle (Básico, Intermedio, Avanzado)

3. **Verificar en Página Pública**:
   - Ir a registro_cursos.html
   - Verificar que se muestren imágenes en lugar de iconos

---

## 🎯 CAMBIOS EN FUNCIONALIDAD

### Flujo Anterior
```
1. Crear Curso → 1 curso en Moodle (todos los estudiantes juntos)
2. Registrar usuario → Se registra en el único curso de Moodle
```

### Flujo Nuevo
```
1. Crear Curso Tipo "Por Nivel"
   ├─ Subir IMAGEN
   └─ Crear en Moodle: 3 cursos (Ofimática-Básico, Ofimática-Intermedio, Ofimática-Avanzado)

2. Configurar Precios por Nivel
   └─ Cada nivel apunta a su curso específico en Moodle

3. Registrar Usuario
   ├─ Selecciona: Curso + Nivel
   ├─ Paga
   ├─ Admin marca como "pagado"
   └─ Se registra en el curso de SU NIVEL en Moodle (no mezclado con otros niveles)
```

---

## 📊 ESTRUCTURA DE DATOS

### Tabla `cursos`
```sql
id | nombre | id_tipo | imagen_archivo | imagen_url | moodle_course_id
1  | Python | 2       | curso_123.jpg  | /img/...   | NULL
```

### Tabla `curso_nivel`
```sql
id_curso | id_nivel | precio | stripe_link | moodle_course_id
1        | 1        | 900    | https://... | 42  (Moodle ID para Básico)
1        | 2        | 1700   | https://... | 43  (Moodle ID para Intermedio)
1        | 3        | 2200   | https://... | 44  (Moodle ID para Avanzado)
```

### Tabla `course_registrations`
```sql
id | course_id | level_id | nombre | moodle_user_id | moodle_course_id
1  | 5         | 1        | Juan   | 100            | 42 (curso_nivel.moodle_course_id)
```

---

## ✨ BENEFICIOS

✅ **Mejor Organización**: Estudiantes de diferentes niveles en cursos separados en Moodle  
✅ **Imágenes Profesionales**: Reemplaza iconos con imágenes de alta calidad  
✅ **Automático**: Sincronización automática de 3 cursos al crear curso por nivel  
✅ **Retrocompatible**: Iconos siguen funcionando como fallback si no hay imagen  
✅ **Admin-Friendly**: Interfaz clara para subir imágenes  
✅ **SEO**: Las imágenes mejoran la presentación pública del sitio  

---

## ⚠️ NOTAS IMPORTANTES

1. **Las imágenes son únicas por curso** - La misma imagen aparece en todos los niveles del curso
2. **Sincronización Moodle Automática** - Se ejecuta al guardar el curso
3. **Compatible con Códigos de Socio** - El sistema de códigos sigue funcionando normal
4. **No Afecta Cursos Existentes** - Los cursos anteriores mantienen sus iconos

---

## 📝 PRÓXIMOS PASOS SUGERIDOS

1. ✅ Hacer backup completo antes de aplicar cambios
2. ✅ Importar SQL actualizado
3. ✅ Crear directorio `/img/curso_images`
4. ✅ Sincronizar cursos existentes (opcional)
5. ✅ Probar flujo completo de registro
6. ✅ Verificar sincronización con Moodle

---

## 🔗 REFERENCIAS

- **Moodle API**: `core_course_create_courses`, `core_course_update_courses`
- **BD**: `curso_nivel.moodle_course_id` (nueva columna crítica)
- **Imagen**: Max 5MB, formatos: JPG, PNG, WEBP, GIF

---

**Implementado por**: GitHub Copilot  
**Última Actualización**: 18 de Mayo de 2026

