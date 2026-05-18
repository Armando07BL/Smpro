<?php
/**
 * Pestaña Administradores - Gestión de usuarios administradores
 */
?>
<div class="tab-pane fade <?= ($tabActiva === 'admin') ? 'show active' : '' ?>" id="administradores" role="tabpanel">
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-user-plus"></i> Crear Administrador
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data" id="formAdmin">
                        <input type="hidden" name="accion" value="guardar_admin">
                        <input type="hidden" name="adminId" id="adminId">
                        <div class="mb-3">
                            <label class="form-label">Usuario *</label>
                            <input type="text" class="form-control" name="admin_usuario" id="adminUsuario" required maxlength="50">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correo electrónico *</label>
                            <input type="email" class="form-control" name="admin_correo" id="adminCorreo" required maxlength="190">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" class="form-control" name="admin_nombre" id="adminNombre" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Avatar (opcional)</label>
                            <input type="file" class="form-control" name="admin_avatar" id="adminAvatar" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                            <div class="form-text">Si no se carga imagen, se asignará la imagen predeterminada.</div>
                        </div>
                        <div class="mb-3 form-check">
                            <input class="form-check-input" type="checkbox" name="generar_password" id="generarPasswordCheck" onchange="toggleRandomPassword()">
                            <label class="form-check-label" for="generarPasswordCheck">Generar contraseña aleatoria</label>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contraseña <span id="requiredPassword">*</span></label>
                            <input type="password" class="form-control" name="admin_password" id="adminPassword" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmar contraseña</label>
                            <input type="password" class="form-control" name="admin_confirm_password" id="adminConfirmPassword" minlength="6">
                        </div>
                        <div class="mb-3 alert alert-secondary py-2">
                            <div class="fw-semibold" id="adminRoleBadge">Se creará como administrador secundario</div>
                            <div class="small text-muted">El administrador principal es único y corresponde al ID 1. Los administradores nuevos siempre se crean como secundarios.</div>
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="admin_activo" id="adminActivoCheck" checked>
                            <label class="form-check-label" for="adminActivoCheck">Activo</label>
                        </div>
                        <div class="mb-3 d-flex gap-2">
                            <button type="submit" class="btn btn-success" <?= !$puedeGestionarAdmins ? 'disabled' : '' ?>><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" class="btn btn-secondary" onclick="limpiarFormularioAdmin()">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <i class="fas fa-users"></i> Administradores
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Avatar</th>
                                <th>Usuario</th>
                                <th>Correo</th>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Activo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($administradores as $admin): ?>
                            <tr>
                                <td>
                                    <img src="<?= getAdminAvatarUrl($admin) ?>" alt="Avatar" width="32" height="32" class="rounded-circle">
                                </td>
                                <td><?= htmlspecialchars($admin['usuario']) ?></td>
                                <td><?= htmlspecialchars($admin['correo'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($admin['nombre'] ?? '—') ?></td>
                                <td>
                                    <?php if ((int) $admin['id'] === 1): ?>
                                        <span class="badge bg-dark">Principal</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark">Secundario</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $admin['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                                <td class="table-actions">
                                    <i class="fas fa-edit text-primary" onclick="editarAdmin(this.dataset.admin)" data-admin="<?= htmlspecialchars(json_encode($admin, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"></i>
                                <?php if ((int) $admin['id'] !== 1): ?>
                                <form method="post" style="display:inline; margin-left: 8px;">
                                    <input type="hidden" name="accion" value="toggle_admin_activo">
                                    <input type="hidden" name="adminId" value="<?= $admin['id'] ?>">
                                    <input type="hidden" name="nuevo_activo" value="<?= $admin['activo'] ? '0' : '1' ?>">
                                    <button type="submit" class="btn btn-link text-<?= $admin['activo'] ? 'secondary' : 'success' ?> p-0" title="<?= $admin['activo'] ? 'Desactivar' : 'Activar' ?>">
                                        <i class="fas <?= $admin['activo'] ? 'fa-toggle-off' : 'fa-toggle-on' ?>"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <?php if ($admin['id'] != 1): // No permitir eliminar el admin principal ?>
                                <form method="post" style="display:inline; margin-left: 8px;" onsubmit="return confirm('¿Eliminar este administrador?')">
                                    <input type="hidden" name="accion" value="eliminar_admin">
                                    <input type="hidden" name="adminId" value="<?= $admin['id'] ?>">
                                    <button type="submit" class="btn btn-link text-danger p-0"><i class="fas fa-trash"></i> Eliminar</button>
                                </form>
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
</div>
