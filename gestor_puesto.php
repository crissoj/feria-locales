<?php
require_once '../auth_check.php';
permitirSolo(['local']);

// Obtener datos del puesto del usuario logueado
$stmt = $pdo->prepare("SELECT * FROM locales_puestos WHERE usuario_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$mi_puesto = $stmt->fetch();

// Métricas rápidas del puesto
$pedidos_pendientes = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE id_puesto = {$mi_puesto['id']} AND estado = 'pendiente'")->fetchColumn();
$total_ventas_mes = $pdo->query("SELECT SUM(total) FROM pedidos WHERE id_puesto = {$mi_puesto['id']} AND estado = 'entregado'")->fetchColumn();

include '../includes/header.php';
?>
<div class="container mt-4">
    <div class="row">
        <div class="col-md-3">
            <div class="glass-card p-4 mb-4 text-center">
                <img src="../uploads/locales/<?= $mi_puesto['logo'] ?>" class="rounded-circle mb-3 border border-3 border-primary" width="100" height="100" style="object-fit: cover;">
                <h5 class="fw-bold"><?= $mi_puesto['nombre_fantasia'] ?></h5>
                <span class="badge bg-<?= $mi_puesto['reputacion'] == 'oro' ? 'warning' : 'secondary' ?> mb-3">
                    Nivel <?= strtoupper($mi_puesto['reputacion']) ?>
                </span>
                <hr>
                <div class="list-group list-group-flush text-start">
                    <a href="comandera.php" class="list-group-item list-group-item-action border-0"><i class="fas fa-receipt me-2"></i> Comandera <span class="badge bg-danger float-end"><?= $pedidos_pendientes ?></span></a>
                    <a href="inventario.php" class="list-group-item list-group-item-action border-0"><i class="fas fa-boxes me-2"></i> Inventario</a>
                    <a href="dashboard_stats.php" class="list-group-item list-group-item-action border-0"><i class="fas fa-chart-bar me-2"></i> Mis Estadísticas</a>
                    <a href="editar_perfil.php" class="list-group-item list-group-item-action border-0"><i class="fas fa-store me-2"></i> Configurar Puesto</a>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="glass-card p-4 bg-primary text-white">
                        <h6>Ventas acumuladas</h6>
                        <h2 class="fw-bold">$<?= number_format($total_ventas_mes, 0) ?></h2>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="glass-card p-4 bg-dark text-white">
                        <h6>Vistas de tu puesto</h6>
                        <h2 class="fw-bold"><?= $mi_puesto['vistas_totales'] ?> <small class="fs-6 text-muted">clics</small></h2>
                    </div>
                </div>
            </div>

            <div class="glass-card p-4">
                <h6 class="fw-bold mb-3"><i class="fas fa-envelope-open-text text-primary"></i> Comunicados de la Feria</h6>
                <?php
                $mensajes = $pdo->prepare("SELECT * FROM mensajes WHERE tipo_destino IN ('todos', 'locales') OR destinatario_id = ? ORDER BY fecha DESC LIMIT 3");
                $mensajes->execute([$_SESSION['user_id']]);
                while($m = $mensajes->fetch()): ?>
                    <div class="alert alert-light border-start border-primary border-4 mb-2">
                        <small class="text-muted d-block"><?= date('d/m/Y H:i', strtotime($m['fecha'])) ?></small>
                        <strong><?= $m['asunto'] ?></strong>
                        <p class="mb-0 small"><?= $m['mensaje'] ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>