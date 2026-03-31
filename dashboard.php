<?php
require_once '../config.php';

// Si no hay sesión, al login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Seguridad de rol
if ($_SESSION['rol'] == 'comprador' || $_SESSION['rol'] == 'cliente') {
    header("Location: ../perfil.php");
    exit();
}

$uid = $_SESSION['user_id'];
// Usamos prepared statements para mayor seguridad
$stmt_puesto = $pdo->prepare("SELECT * FROM locales_puestos WHERE usuario_id = ?");
$stmt_puesto->execute([$uid]);
$puesto = $stmt_puesto->fetch();
$pid = $puesto['id'];

// --- ESTADÍSTICAS DINÁMICAS ---

// 1. Ventas de hoy
$stmt_ventas = $pdo->prepare("SELECT SUM(total) FROM pedidos WHERE id_puesto = ? AND DATE(fecha) = CURDATE() AND estado = 'entregado'");
$stmt_ventas->execute([$pid]);
$ventas_hoy = $stmt_ventas->fetchColumn() ?: 0;

// 2. Pedidos pendientes
$stmt_pend = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE id_puesto = ? AND estado = 'pendiente'");
$stmt_pend->execute([$pid]);
$pedidos_pend = $stmt_pend->fetchColumn();

// 3. Productos AGOTADOS (Stock en 0)
$stmt_agotados = $pdo->prepare("SELECT COUNT(*) FROM productos WHERE id_puesto = ? AND stock <= 0");
$stmt_agotados->execute([$pid]);
$total_agotados = $stmt_agotados->fetchColumn();

// 4. Productos PAUSADOS (Disponibilidad desactivada)
$stmt_pausados = $pdo->prepare("SELECT COUNT(*) FROM productos WHERE id_puesto = ? AND disponible = 0");
$stmt_pausados->execute([$pid]);
$total_pausados = $stmt_pausados->fetchColumn();

include '../includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Panel: <?= $puesto['nombre_fantasia'] ?></h3>
            <p class="text-muted small">Resumen de actividad de hoy</p>
        </div>
        <a href="mis_productos.php" class="btn btn-primary rounded-pill shadow-sm"><i class="fas fa-box-open me-2"></i> Mis Productos</a>
    </div>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-success text-white h-100">
                <small class="opacity-75">Ventas Hoy</small>
                <h2 class="fw-bold mb-0">$<?= number_format($ventas_hoy, 0) ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-warning h-100">
                <small class="text-dark opacity-75">Pedidos Pendientes</small>
                <h2 class="fw-bold mb-0 text-dark"><?= $pedidos_pend ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white border h-100">
                <small class="text-muted">Sin Stock (Agotados)</small>
                <h2 class="fw-bold mb-0 text-danger"><?= $total_agotados ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-light border h-100">
                <small class="text-muted">Pausados / Ocultos</small>
                <h2 class="fw-bold mb-0 text-secondary"><?= $total_pausados ?></h2>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6 mb-3">
            <div class="list-group shadow-sm rounded-4 overflow-hidden border-0">
                <a href="comandera.php" class="list-group-item list-group-item-action p-4 border-0">
                    <div class="d-flex w-100 justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1 fw-bold text-primary"><i class="fas fa-receipt me-2"></i> Ir a la Comandera</h5>
                            <p class="mb-0 small text-muted">Entregá pedidos y validá tokens.</p>
                        </div>
                        <i class="fas fa-chevron-right opacity-25"></i>
                    </div>
                </a>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="list-group shadow-sm rounded-4 overflow-hidden border-0">
                <a href="config_puesto.php" class="list-group-item list-group-item-action p-4 border-0">
                    <div class="d-flex w-100 justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1 fw-bold text-info"><i class="fas fa-store me-2"></i> Mi Puesto</h5>
                            <p class="mb-0 small text-muted">Mapa, horarios y datos públicos.</p>
                        </div>
                        <i class="fas fa-chevron-right opacity-25"></i>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <?php if($total_agotados > 0): ?>
    <div class="alert alert-danger rounded-4 shadow-sm mt-2 animate__animated animate__shakeX">
        <i class="fas fa-exclamation-triangle me-2"></i> 
        Tienes <strong><?= $total_agotados ?></strong> productos sin stock físico. Los clientes no pueden verlos en tu menú.
        <a href="mis_productos.php" class="alert-link ms-2">Reponer ahora</a>
    </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>