<?php
require_once 'config.php';
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$uid = $_SESSION['user_id'];
$user = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$user->execute([$uid]);
$u = $user->fetch();

// Si es vendedor, traemos los datos de su local
$puesto = null;
if($u['rol'] == 'vendedor') {
    $stmt = $pdo->prepare("SELECT * FROM locales_puestos WHERE usuario_id = ?");
    $stmt->execute([$uid]);
    $puesto = $stmt->fetch();
}

include 'includes/header.php';

// PROCESAR ACTUALIZACIÓN
if(isset($_POST['update_profile'])) {
    $nuevo_nombre = limpiar($_POST['nombre']);
    $nuevo_tel = limpiar($_POST['telefono']);
    
    // Actualizar Usuario
    $pdo->prepare("UPDATE usuarios SET nombre = ?, telefono = ? WHERE id = ?")
        ->execute([$nuevo_nombre, $nuevo_tel, $uid]);
    
    $_SESSION['nombre'] = $nuevo_nombre; // Actualizar sesión

    // Si es vendedor, actualizar datos del local
    if($u['rol'] == 'vendedor' && $puesto) {
        $nombre_fantasia = limpiar($_POST['nombre_fantasia']);
        $wa_ventas = limpiar($_POST['wa_ventas']);
        $pdo->prepare("UPDATE locales_puestos SET nombre_fantasia = ?, telefono = ? WHERE id = ?")
            ->execute([$nombre_fantasia, $wa_ventas, $puesto['id']]);
    }

    echo "<script>alert('Datos actualizados!'); window.location='index.php';</script>";
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="glass-card p-5 shadow-lg rounded-5 animate__animated animate__fadeIn">
                <h3 class="fw-bold mb-4">Configuración de Cuenta</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold">Tu Nombre Real</label>
                            <input type="text" name="nombre" class="form-control rounded-pill" value="<?= $u['nombre'] ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold">WhatsApp Personal</label>
                            <input type="number" name="telefono" class="form-control rounded-pill" value="<?= $u['telefono'] ?>" required>
                        </div>

                        <?php if($u['rol'] == 'vendedor'): ?>
                        <div class="col-12 mt-4">
                            <div class="p-4 bg-light rounded-4">
                                <h6 class="fw-bold text-primary"><i class="fas fa-store me-2"></i> Datos del Puesto</h6>
                                <hr>
                                <div class="mb-3">
                                    <label class="small fw-bold">Nombre de Fantasía (Cómo te ven los clientes)</label>
                                    <input type="text" name="nombre_fantasia" class="form-control rounded-pill" value="<?= $puesto['nombre_fantasia'] ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="small fw-bold">WhatsApp para Recibir Pedidos</label>
                                    <input type="number" name="wa_ventas" class="form-control rounded-pill" value="<?= $puesto['telefono'] ?>">
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="col-12 mt-5">
                            <button type="submit" name="update_profile" class="btn btn-primary w-100 rounded-pill py-3 fw-bold">
                                GUARDAR CAMBIOS
                            </button>
                            <a href="index.php" class="btn btn-link w-100 text-muted mt-2">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>