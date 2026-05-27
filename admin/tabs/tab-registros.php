<?php
$totalMasterclassRegistrados = count($masterclassRegistrosDetalle);
$totalMasterclassAsistentes = count(array_filter($masterclassRegistrosDetalle, static function ($registro) {
    return !empty($registro['attended']);
}));
$totalMasterclassCertificados = count(array_filter($masterclassRegistrosDetalle, static function ($registro) {
    return !empty($registro['certificate_sent_at']);
}));
$totalCursosRegistrados = count($courseRegistrationsDetail);
$totalCursosPendientes = count(array_filter($courseRegistrationsDetail, static function ($registro) {
    return ($registro['status'] ?? '') === 'pending';
}));
$totalCursosPagados = count(array_filter($courseRegistrationsDetail, static function ($registro) {
    return !empty($registro['payment_confirmed']);
}));
$totalCursosConfirmados = count(array_filter($courseRegistrationsDetail, static function ($registro) {
    return !empty($registro['confirmation_sent_at']);
}));
$totalCursosCertificados = count(array_filter($courseRegistrationsDetail, static function ($registro) {
    return !empty($registro['certificate_sent_at']);
}));
?>
<div class="tab-pane fade <?= ($tabActiva === 'registros') ? 'show active' : '' ?>" id="registros" role="tabpanel">
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Masterclass registradas</div>
                    <div class="display-6 fw-bold"><?= $totalMasterclassRegistrados ?></div>
                    <div class="small text-success"><?= $totalMasterclassAsistentes ?> asistentes marcados</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Historial de masterclass</div>
                    <div class="display-6 fw-bold"><?= count($masterclassHistorial) ?></div>
                    <div class="small text-muted"><?= $totalMasterclassCertificados ?> certificados enviados</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Registros de cursos</div>
                    <div class="display-6 fw-bold"><?= $totalCursosRegistrados ?></div>
                    <div class="small text-warning"><?= $totalCursosPendientes ?> pendientes de fecha</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Automatizaciones</div>
                    <div class="display-6 fw-bold"><?= $totalCursosConfirmados ?></div>
                    <div class="small text-muted"><?= $totalCursosCertificados ?> certificados de cursos enviados</div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($certificatePreview): ?>
        <?php
        $previewUrl = 'certificate_file.php?type=' . urlencode($certificatePreview['type']) . '&id=' . (int) $certificatePreview['registration_id'];
        $previewExt = strtolower(pathinfo((string) $certificatePreview['certificate_file'], PATHINFO_EXTENSION));
        ?>
        <div class="card mb-4 border-success shadow-sm">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <span><i class="fas fa-envelope-open-text"></i> Vista previa de envío de certificado</span>
                <a href="index.php?tab=registros" class="btn btn-light btn-sm">Cerrar vista previa</a>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="border rounded p-3 h-100 bg-light">
                            <h6 class="mb-3">Datos del envío</h6>
                            <p class="mb-2"><strong>Participante:</strong> <?= htmlspecialchars($certificatePreview['participant']) ?></p>
                            <p class="mb-2"><strong>Correo:</strong> <?= htmlspecialchars($certificatePreview['email']) ?></p>
                            <p class="mb-3"><strong>Evento:</strong> <?= htmlspecialchars($certificatePreview['title']) ?></p>
                            <?php if (in_array($previewExt, ['png', 'jpg', 'jpeg'], true)): ?>
                                <img src="<?= htmlspecialchars($previewUrl) ?>" alt="Certificado" class="img-fluid rounded border">
                            <?php elseif ($previewExt === 'pdf'): ?>
                                <iframe src="<?= htmlspecialchars($previewUrl) ?>" class="w-100 border rounded" style="min-height: 420px;"></iframe>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($previewUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">Ver archivo adjunto</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <div class="border rounded p-3 bg-white h-100" style="overflow:auto; max-height: 620px;">
                            <?= $certificatePreview['email_html'] ?>
                        </div>
                        <div class="mt-3 d-flex gap-2">
                            <form method="post">
                                <input type="hidden" name="accion" value="<?= $certificatePreview['type'] === 'masterclass' ? 'send_masterclass_certificate' : 'send_course_certificate' ?>">
                                <input type="hidden" name="registrationId" value="<?= (int) $certificatePreview['registration_id'] ?>">
                                <button type="submit" class="btn btn-success"><i class="fas fa-paper-plane"></i> Confirmar envío</button>
                            </form>
                            <a href="index.php?tab=registros" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-file-export"></i> Seguimiento y Reportes</span>
            <span class="small">PDF y XLSX</span>
        </div>
        <div class="card-body">
            <form method="get" action="export_report.php" target="_blank" id="reportExportForm">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">Reporte</label>
                        <select class="form-select" name="scope" id="reportScopeSelect">
                            <option value="general">General</option>
                            <option value="masterclass">Masterclass</option>
                            <option value="courses">Cursos</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Modo</label>
                        <select class="form-select" name="mode" id="reportModeSelect">
                            <option value="complete">Completo</option>
                            <option value="custom">Personalizado</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Formato</label>
                        <select class="form-select" name="format">
                            <option value="pdf">PDF</option>
                            <option value="xlsx">XLSX</option>
                        </select>
                    </div>
                    <div class="col-md-3 report-filter-group" id="reportDateFromGroup">
                        <label class="form-label">Desde</label>
                        <input type="date" class="form-control report-filter-input" name="date_from" id="reportDateFromInput">
                    </div>
                    <div class="col-md-3 report-filter-group" id="reportDateToGroup">
                        <label class="form-label">Hasta</label>
                        <input type="date" class="form-control report-filter-input" name="date_to" id="reportDateToInput">
                    </div>
                    <div class="col-md-4 report-filter-group" id="reportMasterclassGroup">
                        <label class="form-label">Masterclass</label>
                        <select class="form-select report-filter-input" name="masterclass_ids[]" id="reportMasterclassSelect" multiple size="4">
                            <?php foreach ($masterclassHistorial as $masterclass): ?>
                                <option value="<?= (int) $masterclass['id'] ?>">
                                    <?= htmlspecialchars($masterclass['title']) ?><?= !empty($masterclass['event_date']) ? ' - ' . htmlspecialchars($masterclass['event_date']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 report-filter-group" id="reportCoursesGroup">
                        <label class="form-label">Cursos</label>
                        <select class="form-select report-filter-input" name="course_ids[]" id="reportCoursesSelect" multiple size="4">
                            <?php foreach ($cursos as $curso): ?>
                                <?php $cursoTieneNiveles = !empty($nivelesPorCursoMap[$curso['id']]); ?>
                                <option value="<?= (int) $curso['id'] ?>" data-has-levels="<?= $cursoTieneNiveles ? '1' : '0' ?>">
                                    <?= htmlspecialchars($curso['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 report-filter-group" id="reportLevelsGroup">
                        <label class="form-label">Niveles</label>
                        <select class="form-select report-filter-input" name="level_ids[]" id="reportLevelsSelect" multiple size="4">
                            <?php foreach ($niveles as $nivel): ?>
                                <option value="<?= (int) $nivel['id'] ?>"><?= htmlspecialchars($nivel['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="small text-muted report-filter-group" id="reportFiltersHelp">
                            En modo completo se genera un reporte global. En modo personalizado solo se muestran los filtros necesarios según el tipo de reporte elegido.
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-dark" <?= !$puedeGestionarReportes ? 'disabled' : '' ?>><i class="fas fa-download"></i> Exportar reporte</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-star"></i> Registro de Masterclass</span>
            <span class="small">Historial, asistencia y certificados</span>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-4">
                <table class="table table-sm table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Masterclass</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Registrados</th>
                            <th>Asistentes</th>
                            <th>Certificados</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($masterclassHistorial)): ?>
                            <tr><td colspan="6" class="text-center text-muted">Aun no hay historial de masterclass.</td></tr>
                        <?php else: ?>
                            <?php foreach ($masterclassHistorial as $masterclass): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($masterclass['title']) ?>
                                        <?php if (!empty($masterclass['is_current'])): ?>
                                            <span class="badge bg-primary ms-2">Actual</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($masterclass['event_date'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($masterclass['event_time'] ? substr($masterclass['event_time'], 0, 5) : '—') ?></td>
                                    <td><?= (int) $masterclass['registrados'] ?></td>
                                    <td><?= (int) $masterclass['asistentes'] ?></td>
                                    <td><?= (int) $masterclass['certificados_enviados'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Masterclass</th>
                            <th>Participante</th>
                            <th>Correo</th>
                            <th>Telefono</th>
                            <th>Asistencia</th>
                            <th>Certificado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($masterclassRegistrosDetalle)): ?>
                            <tr><td colspan="7" class="text-center text-muted">Aun no hay personas registradas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($masterclassRegistrosDetalle as $registro): ?>
                                <tr>
                                    <td><?= htmlspecialchars($registro['masterclass_title']) ?></td>
                                    <td><?= htmlspecialchars($registro['nombre']) ?></td>
                                    <td><?= htmlspecialchars($registro['correo']) ?></td>
                                    <td><?= htmlspecialchars($registro['telefono']) ?></td>
                                    <td><?= !empty($registro['attended']) ? '<span class="badge bg-success">Asistió</span>' : '<span class="badge bg-secondary">Pendiente</span>' ?></td>
                                    <td>
                                        <?php if (!empty($registro['certificate_file'])): ?>
                                            <span class="badge bg-info text-dark">Cargado</span>
                                            <?php if (!empty($registro['certificate_sent_at'])): ?>
                                                <div class="small text-success mt-1"><i class="fas fa-check-circle"></i> Enviado</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">Sin archivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width: 300px;">
                                        <div class="d-flex flex-column gap-2">
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="accion" value="toggle_masterclass_attendance">
                                                <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                <input type="hidden" name="nuevo_valor" value="<?= !empty($registro['attended']) ? '0' : '1' ?>">
                                                <button type="submit" class="btn btn-sm <?= !empty($registro['attended']) ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                                                    <?= !empty($registro['attended']) ? 'Marcar no asistió' : 'Marcar asistencia' ?>
                                                </button>
                                            </form>

                                            <?php if (!empty($registro['attended'])): ?>
                                                <form method="post" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                                                    <input type="hidden" name="accion" value="upload_masterclass_certificate">
                                                    <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                    <input type="file" name="certificate_file" class="form-control form-control-sm" accept=".pdf,.png,.jpg,.jpeg" required>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary"><?= !empty($registro['certificate_file']) ? 'Reemplazar' : 'Subir' ?></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (!empty($registro['certificate_file'])): ?>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <a href="certificate_file.php?type=masterclass&id=<?= (int) $registro['id'] ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark">Ver archivo</a>
                                                    <a href="index.php?tab=registros&preview_cert_type=masterclass&preview_cert_id=<?= (int) $registro['id'] ?>" class="btn btn-sm btn-outline-info">Vista previa</a>
                                                    <?php if (empty($registro['certificate_sent_at'])): ?>
                                                        <form method="post" class="d-inline">
                                                            <input type="hidden" name="accion" value="send_masterclass_certificate">
                                                            <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-success">Enviar certificado</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="accion" value="delete_masterclass_certificate">
                                                        <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Quitar archivo</button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($puedeEliminarRegistros): ?>
                                                <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este registro de masterclass?')">
                                                    <input type="hidden" name="accion" value="delete_masterclass_registration">
                                                    <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar registro</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
            <span><i class="fas fa-book"></i> Registro de Cursos</span>
            <span class="small">Pagos, asistencia, confirmaciones y certificados</span>
        </div>
        <div class="card-body">
            <div class="alert alert-info small mb-4">
                Marca un registro como <strong>Pagado</strong> solo después de verificar el cobro en Stripe. Al confirmar el pago, el sistema creará el usuario en Moodle, lo matriculará en el curso y enviará un correo con acceso al LMS.
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Participante</th>
                            <th>Correo</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Pago</th>
                            <th>Asistencia</th>
                            <th>Certificado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($courseRegistrationsDetail)): ?>
                            <tr><td colspan="9" class="text-center text-muted">Aun no hay registros de cursos.</td></tr>
                        <?php else: ?>
                            <?php foreach ($courseRegistrationsDetail as $registro): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($registro['course_name']) ?>
                                        <?php if (!empty($registro['level_name'])): ?>
                                            <div class="small text-muted">Nivel <?= htmlspecialchars($registro['level_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($registro['nombre']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($registro['correo']) ?>
                                        <?php if (!empty($registro['confirmation_sent_at'])): ?>
                                            <div class="small text-success"><i class="fas fa-check-circle"></i> Confirmación enviada</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($registro['event_date'])): ?>
                                            <?= htmlspecialchars($registro['event_date']) ?>
                                            <div class="small text-muted"><?= htmlspecialchars(substr((string) $registro['event_time'], 0, 5)) ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">Sin fecha</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($registro['status'] ?? '') === 'pending'): ?>
                                            <span class="badge bg-secondary">Pendiente</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary">Programado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= !empty($registro['payment_confirmed']) ? '<span class="badge bg-success">Pagado</span>' : '<span class="badge bg-warning text-dark">No pagado</span>' ?></td>
                                    <td><?= !empty($registro['attended']) ? '<span class="badge bg-success">Asistió</span>' : '<span class="badge bg-secondary">Pendiente</span>' ?></td>
                                    <td>
                                        <?php if (!empty($registro['certificate_file'])): ?>
                                            <span class="badge bg-info text-dark">Cargado</span>
                                            <?php if (!empty($registro['certificate_sent_at'])): ?>
                                                <div class="small text-success mt-1"><i class="fas fa-check-circle"></i> Enviado</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">Sin archivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width: 320px;">
                                        <div class="d-flex flex-column gap-2">
                                            <div class="d-flex flex-wrap gap-2">
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="accion" value="toggle_course_payment">
                                                    <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                    <input type="hidden" name="nuevo_valor" value="<?= !empty($registro['payment_confirmed']) ? '0' : '1' ?>">
                                                    <button type="submit" class="btn btn-sm <?= !empty($registro['payment_confirmed']) ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                                                        <?= !empty($registro['payment_confirmed']) ? 'Marcar no pagado' : 'Confirmar pago' ?>
                                                    </button>
                                                </form>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="accion" value="toggle_course_attendance">
                                                    <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                    <input type="hidden" name="nuevo_valor" value="<?= !empty($registro['attended']) ? '0' : '1' ?>">
                                                    <button type="submit" class="btn btn-sm <?= !empty($registro['attended']) ? 'btn-outline-secondary' : 'btn-outline-primary' ?>">
                                                        <?= !empty($registro['attended']) ? 'Quitar asistencia' : 'Marcar asistencia' ?>
                                                    </button>
                                                </form>
                                            </div>

                                            <?php if (!empty($registro['attended'])): ?>
                                                <form method="post" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                                                    <input type="hidden" name="accion" value="upload_course_certificate">
                                                    <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                    <input type="file" name="certificate_file" class="form-control form-control-sm" accept=".pdf,.png,.jpg,.jpeg" required>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary"><?= !empty($registro['certificate_file']) ? 'Reemplazar' : 'Subir' ?></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (!empty($registro['certificate_file'])): ?>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <a href="certificate_file.php?type=course&id=<?= (int) $registro['id'] ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark">Ver archivo</a>
                                                    <a href="index.php?tab=registros&preview_cert_type=course&preview_cert_id=<?= (int) $registro['id'] ?>" class="btn btn-sm btn-outline-info">Vista previa</a>
                                                    <?php if (empty($registro['certificate_sent_at'])): ?>
                                                        <form method="post" class="d-inline">
                                                            <input type="hidden" name="accion" value="send_course_certificate">
                                                            <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-success">Enviar certificado</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="accion" value="delete_course_certificate">
                                                        <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Quitar archivo</button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($puedeEliminarRegistros): ?>
                                                <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este registro de curso?')">
                                                    <input type="hidden" name="accion" value="delete_course_registration">
                                                    <input type="hidden" name="registrationId" value="<?= (int) $registro['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar registro</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
