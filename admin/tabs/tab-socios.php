<?php
/**
 * Pestaña Socios - Gestión de socios comerciales
 */
?>
<div class="tab-pane fade <?= ($tabActiva === 'socios') ? 'show active' : '' ?>" id="socios" role="tabpanel">
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-users"></i> Gestionar Socios
                </div>
                <div class="card-body">
                    <form method="post" id="formSocio">
                        <input type="hidden" name="accion" value="guardar_socio">
                        <input type="hidden" name="socioId" id="socioId">
                        <div class="mb-3">
                            <label class="form-label">Nombre del socio *</label>
                            <input type="text" class="form-control" name="nombre" id="socioNombre" required maxlength="100">
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="activo_socio" id="activoSocioCheck" checked>
                            <label class="form-check-label" for="activoSocioCheck">Activo</label>
                        </div>
                        <div class="mb-3 d-flex gap-2">
                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" class="btn btn-secondary" onclick="limpiarFormularioSocio()">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <i class="fas fa-list"></i> Lista de Socios
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Activo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($todosSocios as $socio): ?>
                            <tr>
                                <td><?= htmlspecialchars($socio['nombre']) ?></td>
                                <td><?= $socio['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                <td class="table-actions">
                                    <i class="fas fa-edit text-primary" onclick='editarSocio(<?= htmlspecialchars(json_encode($socio)) ?>)'></i>
                                    <?php if ($puedeEliminarRegistros): ?>
                                    <a href="?eliminar_socio=<?= $socio['id'] ?>" onclick="return confirm('¿Desactivar este socio?')" title="Desactivar socio"><i class="fas fa-ban text-warning"></i></a>
                                    <a href="?eliminar_socio_completo=<?= $socio['id'] ?>" onclick="return confirm('¿Eliminar este socio por completo? Se eliminarán sus relaciones de precios y códigos asociados.')" title="Eliminar socio"><i class="fas fa-user-slash text-danger"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Nueva sección: Asociar Socio con Curso -->
    <div class="card mb-4 mt-4">
        <div class="card-header bg-info text-white">
            <i class="fas fa-link"></i> Asociar Socio con Curso
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                Aquí puedes asociar un socio con un curso. Esta asociación permite que el socio pueda vender ese curso específico.
            </div>
            <form method="post" id="formAsociarSocioCurso">
                <input type="hidden" name="accion" value="asociar_socio_curso">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Socio *</label>
                        <select class="form-select" name="asociar_id_socio" id="asociarSocioSelect" required>
                            <option value="">Seleccione socio...</option>
                            <?php foreach ($socios as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Curso *</label>
                        <select class="form-select" name="asociar_id_curso" id="asociarCursoSelect" required>
                            <option value="">Seleccione curso...</option>
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-info"><i class="fas fa-plus-circle"></i> Asociar</button>
            </form>
        </div>
    </div>

    <!-- Listado Socios y Cursos -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <i class="fas fa-table"></i> Listado Socios y Cursos Asociados
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Socio</th>
                        <th>Curso</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Obtener asociaciones socio-curso básicas (sin precios)
                    $stmtAsociaciones = $pdo->query(
                        "SELECT DISTINCT sc.id_socio, sc.id_curso, s.nombre AS socio_nombre, cu.nombre AS curso_nombre
                        FROM socio_curso sc
                        JOIN socios s ON sc.id_socio = s.id
                        JOIN cursos cu ON sc.id_curso = cu.id
                        ORDER BY s.nombre, cu.nombre"
                    );
                    $asociaciones = $stmtAsociaciones->fetchAll();
                    if (empty($asociaciones)): 
                    ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted">No hay asociaciones. Crea una usando el formulario anterior.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($asociaciones as $asoc): ?>
                    <tr>
                        <td><?= htmlspecialchars($asoc['socio_nombre']) ?></td>
                        <td><?= htmlspecialchars($asoc['curso_nombre']) ?></td>
                        <td class="table-actions">
                            <?php if ($puedeEliminarRegistros): ?>
                            <a href="?desasociar_socio=<?= $asoc['id_socio'] ?>&desasociar_curso=<?= $asoc['id_curso'] ?>" onclick="return confirm('¿Desasociar este socio del curso?')" title="Desasociar"><i class="fas fa-trash text-danger"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
