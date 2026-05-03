<?php
/**
 * Pestaña Cursos - Gestión de cursos y precios por nivel
 */
$iconosCursoDisponibles = [
    'fa-book',
    'fa-graduation-cap',
    'fa-laptop-code',
    'fa-desktop',
    'fa-mobile-alt',
    'fa-tablet-alt',
    'fa-tools',
    'fa-shield-alt',
    'fa-user-circle',
    'fa-users',
    'fa-briefcase',
    'fa-chart-line',
    'fa-chart-bar',
    'fa-lightbulb',
    'fa-robot',
    'fa-microchip',
    'fa-globe',
    'fa-language',
    'fa-headset',
    'fa-comments',
    'fa-bullhorn',
    'fa-camera',
    'fa-video',
    'fa-pen-fancy',
    'fa-paint-brush',
    'fa-calculator',
    'fa-file-excel',
    'fa-file-word',
    'fa-file-powerpoint',
    'fa-keyboard',
];
?>
<div class="tab-pane fade <?= ($tabActiva === 'cursos') ? 'show active' : '' ?>" id="cursos" role="tabpanel">
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-book"></i> Crear/Editar Curso
                </div>
                <div class="card-body">
                    <form method="post" id="formCurso">
                        <input type="hidden" name="accion" value="guardar_curso">
                        <input type="hidden" name="cursoId" id="cursoId">
                        <div class="mb-3">
                            <label class="form-label">Nombre del curso *</label>
                            <input type="text" class="form-control" name="curso_nombre" id="cursoNombre" required maxlength="200">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" name="curso_descripcion" id="cursoDescripcion" rows="2" placeholder="Descripción breve del curso"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tipo de curso *</label>
                            <select class="form-select" name="curso_tipo" id="cursoTipo" required onchange="toggleIconoCurso(); toggleNivelesSection()">
                                <option value="1">Curso Normal (individual)</option>
                                <option value="2">Curso por Nivel (Básico, Intermedio, Avanzado)</option>
                            </select>
                            <small class="text-muted">Los cursos "por nivel" se mostrarán con selector de nivel en la página pública.</small>
                        </div>
                        <div class="mb-3" id="iconoSection">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0" for="cursoIconoSelectorToggle" style="cursor:pointer;" onclick="toggleSelectorIconosCurso()">
                                    Icono FontAwesome
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="cursoIconoSelectorToggle" onclick="toggleSelectorIconosCurso()">
                                    Elegir icono
                                </button>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text"><i id="iconoPreview" class="fas fa-book"></i></span>
                                <input type="text" class="form-control" name="curso_icono" id="cursoIcono" placeholder="fa-book" value="fa-book">
                            </div>
                            <small class="text-muted d-block mt-2">Puedes escribir el código manualmente o elegirlo desde la lista visual.</small>
                            <div id="cursoIconoSelectorPanel" class="border rounded p-3 mt-3" style="display:none; background:#f8fafc;">
                                <div class="mb-3">
                                    <input type="text" class="form-control" id="cursoIconoFiltro" placeholder="Buscar icono..." oninput="filtrarIconosCurso()">
                                </div>
                                <div class="d-flex flex-wrap gap-2" id="cursoIconoOptions">
                                    <?php foreach ($iconosCursoDisponibles as $iconoCurso): ?>
                                        <button
                                            type="button"
                                            class="btn btn-light btn-sm curso-icon-option"
                                            data-icon="<?= htmlspecialchars($iconoCurso) ?>"
                                            data-icon-label="<?= htmlspecialchars($iconoCurso) ?>"
                                            onclick="seleccionarIconoCurso('<?= htmlspecialchars($iconoCurso, ENT_QUOTES, 'UTF-8') ?>')"
                                            title="<?= htmlspecialchars($iconoCurso) ?>"
                                        >
                                            <i class="fas <?= htmlspecialchars($iconoCurso) ?>"></i>
                                            <span><?= htmlspecialchars($iconoCurso) ?></span>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3" id="cursoPrecioSection">
                            <label class="form-label">Precio normal (MXN)</label>
                            <input type="number" step="0.01" class="form-control" name="curso_precio" id="cursoPrecio" placeholder="Precio directo del curso">
                        </div>
                        <div class="mb-3" id="cursoStripeSection">
                            <label class="form-label">Link Stripe (curso normal)</label>
                            <input type="url" class="form-control" name="curso_stripe_link" id="cursoStripeLink" placeholder="https://buy.stripe.com/...">
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="curso_activo" id="cursoActivoCheck" checked>
                            <label class="form-check-label" for="cursoActivoCheck">Activo</label>
                        </div>
                        <div class="mb-3 d-flex gap-2">
                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" class="btn btn-secondary" onclick="limpiarFormularioCurso()">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sección para gestionar precios por nivel -->
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark">
                    <i class="fas fa-tags"></i> Precios por Nivel
                </div>
                <div class="card-body">
                    <form method="post" id="formPrecioNivel">
                        <input type="hidden" name="accion" value="guardar_precio_nivel">
                        <input type="hidden" name="cursoNivelOriginal" id="cursoNivelOriginal">
                        <div class="mb-3">
                            <label class="form-label">Curso por Nivel *</label>
                            <select class="form-select" name="id_curso_nivel" id="cursoNivelSelect" required onchange="cargarNivelesDisponibles()">
                                <option value="">Seleccione un curso...</option>
                                <?php foreach ($cursosPorNivel as $cn): ?>
                                    <option value="<?= $cn['id'] ?>"><?= htmlspecialchars($cn['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nivel *</label>
                            <select class="form-select" name="id_nivel" id="nivelSelect" required>
                                <option value="">Seleccione nivel...</option>
                                <?php foreach ($niveles as $n): ?>
                                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Precio (MXN) *</label>
                            <input type="number" step="0.01" class="form-control" name="precio_nivel" id="precioNivelInput" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Link Stripe *</label>
                            <input type="url" class="form-control" name="stripe_link_nivel" id="stripeLinkNivel" placeholder="https://buy.stripe.com/..." required>
                        </div>
                        <div class="mb-3 d-flex gap-2">
                            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Guardar Precio</button>
                            <button type="button" class="btn btn-secondary" onclick="limpiarFormularioPrecioNivel()">Limpiar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Cursos Normales -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list"></i> Cursos Normales
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Icono</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Precio</th>
                        <th>Stripe</th>
                        <th>Activo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cursosNormales)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No hay cursos normales. Crea uno usando el formulario.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($cursosNormales as $curso): ?>
                    <tr>
                        <td><i class="fas <?= htmlspecialchars($curso['icono'] ?? 'fa-book') ?> fa-lg"></i></td>
                        <td><?= htmlspecialchars($curso['nombre']) ?></td>
                        <td><?= htmlspecialchars($curso['descripcion'] ?? '—') ?></td>
                        <td>
                            <?php if ($curso['precio'] !== null): ?>
                                <?= '$' . number_format($curso['precio'], 2) ?>
                            <?php elseif (isset($cursoPrecioPorSocio[$curso['id']])): ?>
                                <?= '$' . number_format($cursoPrecioPorSocio[$curso['id']]['precio'], 2) ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($curso['stripe_link'])): ?>
                                <a href="<?= htmlspecialchars($curso['stripe_link']) ?>" target="_blank" rel="noopener noreferrer">Ver link</a>
                            <?php elseif (isset($cursoPrecioPorSocio[$curso['id']]) && !empty($cursoPrecioPorSocio[$curso['id']]['stripe_link'])): ?>
                                <a href="<?= htmlspecialchars($cursoPrecioPorSocio[$curso['id']]['stripe_link']) ?>" target="_blank" rel="noopener noreferrer">Ver link</a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= $curso['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                        <td class="table-actions">
                            <i class="fas fa-edit text-primary" onclick="editarCurso(this.dataset.curso)" data-curso="<?= htmlspecialchars(json_encode($curso, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></i>
                            <?php if ($puedeEliminarRegistros): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar este curso?')">
                                <input type="hidden" name="accion" value="eliminar_curso">
                                <input type="hidden" name="cursoId" value="<?= $curso['id'] ?>">
                                <button type="submit" class="btn btn-link text-danger p-0"><i class="fas fa-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Cursos por Nivel -->
    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <i class="fas fa-layer-group"></i> Cursos por Nivel
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Icono</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Precios</th>
                        <th>Activo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cursosPorNivel)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No hay cursos por nivel. Crea uno usando el formulario.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($cursosPorNivel as $curso): ?>
                    <tr>
                        <td><i class="fas <?= htmlspecialchars($curso['icono'] ?? 'fa-book') ?> fa-lg"></i></td>
                        <td><?= htmlspecialchars($curso['nombre']) ?></td>
                        <td><?= htmlspecialchars($curso['descripcion'] ?? '—') ?></td>
                        <td>
                            <?php 
                            // Mostrar precios por nivel
                            $preciosCurso = array_filter($preciosPorNivel, function($p) use ($curso) { 
                                return $p['id_curso'] == $curso['id']; 
                            });
                            foreach ($preciosCurso as $pc): ?>
                                <div class="d-inline-block me-1 mb-1">
                                    <span class="badge bg-success me-1"><?= $pc['nivel_nombre'] ?>: $<?= number_format($pc['precio'], 0) ?></span>
                                    <?php if (!empty($pc['stripe_link'])): ?>
                                        <a class="badge bg-info text-dark" href="<?= htmlspecialchars($pc['stripe_link']) ?>" target="_blank" rel="noopener noreferrer">Link Stripe</a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                        </td>
                        <td><?= $curso['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                        <td class="table-actions">
                            <i class="fas fa-edit text-primary" onclick="editarCurso(this.dataset.curso)" data-curso="<?= htmlspecialchars(json_encode($curso, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></i>
                            <i class="fas fa-tags text-warning" onclick="editarPreciosNivel(<?= $curso['id'] ?>)" title="Editar precios por nivel"></i>
                            <?php if ($puedeEliminarRegistros): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar este curso?')">
                                <input type="hidden" name="accion" value="eliminar_curso">
                                <input type="hidden" name="cursoId" value="<?= $curso['id'] ?>">
                                <button type="submit" class="btn btn-link text-danger p-0"><i class="fas fa-trash"></i></button>
                            </form>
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
