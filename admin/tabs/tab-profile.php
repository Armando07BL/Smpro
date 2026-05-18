<?php
/**
 * Pestaña Perfil - Actualización de perfil del administrador actual
 */
$perfilActivo = ($tabActiva === 'perfil');
$adminUsuarioValue = htmlspecialchars($_POST['admin_usuario'] ?? $adminActual['usuario'] ?? '');
$adminCorreoValue = htmlspecialchars($_POST['admin_correo'] ?? $adminActual['correo'] ?? '');
$adminNombreValue = htmlspecialchars($_POST['admin_nombre'] ?? $adminActual['nombre'] ?? '');
$adminAvatarUrl = getAdminAvatarUrl($adminActual);
?>
<div class="tab-pane fade <?= $perfilActivo ? 'show active' : '' ?>" id="perfil" role="tabpanel">
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <i class="fas fa-user-circle"></i> Mi Perfil
                </div>
                <div class="card-body">
                    <?php if (!$puedeGestionarConfiguracion): ?>
                        <div class="alert alert-warning">
                            Puedes ver y actualizar tu perfil, pero solo los administradores con permisos de configuración pueden editar la configuración del sitio.
                        </div>
                    <?php endif; ?>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="guardar_perfil">
                        <div class="row">
                            <div class="col-md-4 text-center mb-4">
                                <img src="<?= $adminAvatarUrl ?>" alt="Avatar" class="img-fluid rounded-circle border" style="max-width: 180px;">
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Nombre completo</label>
                                    <input type="text" class="form-control" name="admin_nombre" value="<?= $adminNombreValue ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Usuario</label>
                                    <input type="text" class="form-control" name="admin_usuario" value="<?= $adminUsuarioValue ?>" required maxlength="50">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Correo electrónico</label>
                                    <input type="email" class="form-control" name="admin_correo" value="<?= $adminCorreoValue ?>" required maxlength="190">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Avatar</label>
                                    <input type="file" class="form-control" name="admin_avatar" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                                    <div class="form-text">Carga un nuevo avatar para tu perfil.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nueva contraseña</label>
                                    <input type="password" class="form-control" name="admin_password" minlength="6">
                                    <div class="form-text">Deja en blanco para conservar la contraseña actual.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirmar nueva contraseña</label>
                                    <input type="password" class="form-control" name="admin_confirm_password" minlength="6">
                                </div>
                                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar perfil</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
