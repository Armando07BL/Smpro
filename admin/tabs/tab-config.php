<?php
/**
 * Pestaña Contenido / Correos - Configuración de Master Class, eventos y envío de correos
 */
?>
<div class="tab-pane fade <?= ($tabActiva === 'config') ? 'show active' : '' ?>" id="configuracion" role="tabpanel">
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-cog"></i> Configuración de Master Class y Calendario
                </div>
                <div class="card-body">
                    <div class="alert alert-light border mb-3">
                        Edita aqui solo la Master Class destacada que aparece en la pagina publica.
                    </div>
                    <form method="post" id="formMasterClass" class="needs-validation" novalidate>
                        <input type="hidden" id="configActionInput" name="accion" value="guardar_masterclass">
                        <div class="card border mb-3">
                            <div class="card-header">
                                <i class="fas fa-star"></i> Master Class
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Título Master Class *</label>
                                    <input type="text" class="form-control" name="masterClassTitle" value="<?= htmlspecialchars($masterClassConfig['title'] ?? '') ?>" required>
                                    <div class="invalid-feedback">Ingresa un título para la Master Class.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Descripción Master Class</label>
                                    <textarea class="form-control" name="masterClassDescription" rows="3"><?= htmlspecialchars($masterClassConfig['description'] ?? '') ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fecha Master Class *</label>
                                        <input type="date" class="form-control" name="masterClassDate" value="<?= htmlspecialchars($masterClassConfig['date'] ?? '') ?>" required>
                                        <div class="invalid-feedback">Selecciona la fecha de la Master Class.</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Horario Master Class *</label>
                                        <input type="time" class="form-control" name="masterClassTime" value="<?= htmlspecialchars($masterClassConfig['time'] ?? '') ?>" required>
                                        <div class="invalid-feedback">Selecciona la hora de la Master Class.</div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Duración</label>
                                        <input type="text" class="form-control" name="masterClassDuration" value="<?= htmlspecialchars($masterClassConfig['duration'] ?? '') ?>" placeholder="90 minutos">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Modalidad</label>
                                        <input type="text" class="form-control" name="masterClassModalidad" value="<?= htmlspecialchars($masterClassConfig['modalidad'] ?? '') ?>" placeholder="Zoom en vivo">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Link Zoom</label>
                                    <input type="url" class="form-control" name="masterClassZoomLink" value="<?= htmlspecialchars($masterClassConfig['zoom_link'] ?? '') ?>">
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">ID de reunión</label>
                                        <input type="text" class="form-control" name="masterClassMeetingId" value="<?= htmlspecialchars($masterClassConfig['meeting_id'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contraseña de reunión</label>
                                        <input type="text" class="form-control" name="masterClassMeetingPassword" value="<?= htmlspecialchars($masterClassConfig['meeting_password'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card border mb-3">
                            <div class="card-header">
                                <i class="fas fa-calendar-alt"></i> Eventos
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Eventos del calendario</label>
                                    <div class="alert alert-light border small">
                                        Puedes guardar los eventos del calendario por separado. Ya no necesitas completar la Master Class para agregar o editar eventos.
                                    </div>
                                    <div id="eventRows"></div>
                                    <button type="button" class="btn btn-outline-success btn-sm mt-2" onclick="agregarEventoRow()" <?= !$puedeGestionarConfiguracion ? 'disabled' : '' ?>><i class="fas fa-plus"></i> Agregar evento</button>
                                    <input type="hidden" id="cursosDataJson" name="cursosDataJson" value='<?= htmlspecialchars(json_encode($cursos, JSON_UNESCAPED_UNICODE)) ?>'>
                                    <input type="hidden" id="calendarEventsJson" name="calendarEventsJson" value='<?= htmlspecialchars(json_encode($calendarEventsConfig, JSON_UNESCAPED_UNICODE)) ?>'>
                                    <div class="d-flex gap-2 flex-wrap mt-3">
                                        <button type="submit" class="btn btn-success" onclick="prepararGuardadoMasterClass()" <?= !$puedeGestionarConfiguracion ? 'disabled' : '' ?>><i class="fas fa-save"></i> Guardar Master Class</button>
                                        <button type="submit" class="btn btn-warning" onclick="prepararGuardadoEventos()" <?= !$puedeGestionarConfiguracion ? 'disabled' : '' ?>><i class="fas fa-calendar-check"></i> Guardar eventos</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar configuración</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-envelope"></i> Enviar correo de confirmación manual
                </div>
                <div class="card-body">
                    <form method="post" id="formCorreoManual">
                        <input type="hidden" name="accion" value="enviar_correo_manual">
                        <div class="mb-3">
                            <label class="form-label">Nombre completo *</label>
                            <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correo electrónico *</label>
                            <input type="email" class="form-control" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Evento ya creado</label>
                            <select class="form-select" id="eventoManualSelect">
                                <option value="">Capturar manualmente...</option>
                                <?php foreach ($eventosCorreoManual as $index => $eventoCorreo): ?>
                                    <option value="<?= $index ?>"><?= htmlspecialchars(etiquetaTipoEvento($eventoCorreo['tipo']) . ' - ' . $eventoCorreo['titulo'] . ' - ' . $eventoCorreo['fecha'] . ' ' . $eventoCorreo['hora']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Si eliges uno, se llenan curso, fecha y hora automaticamente.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Curso / Master Class *</label>
                            <select class="form-select" name="tipo_inscripcion" id="tipoInscripcionSelect" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($opcionesInscripcionCorreo as $opcionCorreo): ?>
                                    <option value="<?= htmlspecialchars($opcionCorreo) ?>" <?= (($_POST['tipo_inscripcion'] ?? '') === $opcionCorreo) ? 'selected' : '' ?>><?= htmlspecialchars($opcionCorreo) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3" id="ofimaticaLevelSection" style="display: none;">
                            <label class="form-label">Nivel de Ofimática</label>
                            <select class="form-select" name="nivel_ofimatica" id="nivelOfimaticaSelect">
                                <option value="">Seleccione nivel</option>
                                <option value="Básico" <?= (($_POST['nivel_ofimatica'] ?? '') === 'Básico') ? 'selected' : '' ?>>Básico</option>
                                <option value="Intermedio" <?= (($_POST['nivel_ofimatica'] ?? '') === 'Intermedio') ? 'selected' : '' ?>>Intermedio</option>
                                <option value="Avanzado" <?= (($_POST['nivel_ofimatica'] ?? '') === 'Avanzado') ? 'selected' : '' ?>>Avanzado</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha *</label>
                                <input type="date" class="form-control" name="fecha_curso" value="<?= htmlspecialchars($_POST['fecha_curso'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hora *</label>
                                <input type="time" class="form-control" name="hora_curso" value="<?= htmlspecialchars($_POST['hora_curso'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div id="courseDurationFields" style="display: none;">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Duración total (horas)</label>
                                    <input type="number" class="form-control" name="duracion_total" min="1" value="<?= htmlspecialchars($_POST['duracion_total'] ?? '') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Número de secciones</label>
                                    <input type="number" class="form-control" name="numero_secciones" min="1" value="<?= htmlspecialchars($_POST['numero_secciones'] ?? '') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Horas por sección</label>
                                    <input type="number" class="form-control" name="horas_por_seccion" min="1" step="0.5" value="<?= htmlspecialchars($_POST['horas_por_seccion'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Link Zoom *</label>
                            <input type="url" class="form-control" name="link_zoom" value="<?= htmlspecialchars($_POST['link_zoom'] ?? '') ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ID de reunión *</label>
                                <input type="text" class="form-control" name="meeting_id" value="<?= htmlspecialchars($_POST['meeting_id'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contraseña *</label>
                                <input type="text" class="form-control" name="meeting_password" value="<?= htmlspecialchars($_POST['meeting_password'] ?? '') ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-info w-100"><i class="fas fa-paper-plane"></i> Enviar correo</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
