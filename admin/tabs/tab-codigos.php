<?php
/**
 * Pestaña Códigos - Administración de códigos de descuento
 */
?>
<div class="tab-pane fade <?= ($tabActiva === '' || $tabActiva === 'codigos') ? 'show active' : '' ?>" id="codigos" role="tabpanel">
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <i class="fas fa-plus-circle"></i> Crear/Editar Código
        </div>
        <div class="card-body">
            <form method="post" id="formCodigo">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id" id="codigoId">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Código *</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="codigo" id="codigoInput" required maxlength="50">
                            <button class="btn btn-outline-secondary" type="button" onclick="generarCodigoAleatorio()"><i class="fas fa-random"></i></button>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Socio *</label>
                        <select class="form-select" name="id_socio" id="socioSelect" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($socios as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Curso *</label>
                        <select class="form-select" name="id_curso" id="cursoSelect" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= $c['id'] ?>" data-tipo="<?= htmlspecialchars($c['tipo_nombre']) ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3" id="codigoNivelSection" style="display: none;">
                        <label class="form-label">Nivel con descuento *</label>
                        <select class="form-select" name="id_nivel_codigo" id="codigoNivelSelect">
                            <option value="">Seleccione nivel...</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Precio especial (opcional)</label>
                        <input type="number" step="0.01" class="form-control" name="precio_especial" id="precioEspecial" placeholder="Dejar vacío para usar precio del socio">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Link Stripe</label>
                        <input type="url" class="form-control" name="stripe_link_codigo" id="stripeLinkCodigo" placeholder="https://buy.stripe.com/...">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Fecha expiración</label>
                        <input type="datetime-local" class="form-control" name="fecha_expiracion" id="fechaExpiracion">
                    </div>
                    <div class="col-md-3 mb-3 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="activo" id="activoCheck" checked>
                            <label class="form-check-label" for="activoCheck">Activo</label>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                        <button type="button" class="btn btn-secondary ms-2" onclick="limpiarFormulario()">Cancelar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-secondary text-white">
            <i class="fas fa-list"></i> Listado de Códigos
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Socio</th>
                        <th>Curso</th>
                        <th>Precio especial</th>
                        <th>Link Stripe</th>
                        <th>Expira</th>
                        <th>Activo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($codigos as $cod): ?>
                    <tr>
                        <td><?= htmlspecialchars($cod['codigo']) ?></td>
                        <td><?= htmlspecialchars($cod['socio']) ?></td>
                        <td>
                            <?= htmlspecialchars($cod['curso']) ?>
                            <?php if (!empty($cod['nivel_nombre'])): ?>
                                <div><small class="text-muted">Nivel: <?= htmlspecialchars($cod['nivel_nombre']) ?></small></div>
                            <?php endif; ?>
                        </td>
                        <td><?= $cod['precio_especial'] ? '$' . number_format($cod['precio_especial'], 2) : '—' ?></td>
                        <td><?= !empty($cod['stripe_link']) ? '<a href="' . htmlspecialchars($cod['stripe_link']) . '" target="_blank" rel="noopener noreferrer">Ver link</a>' : '—' ?></td>
                        <td><?= $cod['fecha_expiracion'] ? date('d/m/Y H:i', strtotime($cod['fecha_expiracion'])) : 'Sin expiración' ?></td>
                        <td><?= $cod['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                        <td class="table-actions">
                            <i class="fas fa-edit text-primary" onclick="editarCodigo(<?= htmlspecialchars(json_encode($cod)) ?>)"></i>
                            <?php if ($puedeEliminarRegistros): ?>
                            <a href="?eliminar=<?= $cod['id'] ?>" onclick="return confirm('¿Eliminar código?')"><i class="fas fa-trash text-danger"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
