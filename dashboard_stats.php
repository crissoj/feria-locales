<?php
require_once '../auth_check.php';
permitirSolo(['local']);

$stmt = $pdo->prepare("SELECT id FROM locales_puestos WHERE usuario_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$id_puesto = $stmt->fetchColumn();

// Productos más vistos del local (Viene del rastreador del Admin)
$populares = $pdo->prepare("SELECT nombre, vistas FROM productos WHERE id_puesto = ? ORDER BY vistas DESC LIMIT 5");
$populares->execute([$id_puesto]);
?>
<div class="container mt-4">
    <h4 class="fw-bold mb-4">Métricas de Rendimiento</h4>
    <div class="row">
        <div class="col-md-8">
            <div class="glass-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Productos que más interés generan (Vistas)</h6>
                <?php while($pop = $populares->fetch()): ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small"><?= $pop['nombre'] ?></span>
                            <span class="small fw-bold"><?= $pop['vistas'] ?> clics</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-info" style="width: <?= ($pop['vistas'] / 100) * 100 ?>%"></div>
                        </div>
                    </div>
                <?php endwhile; ?>
                <p class="text-muted small mt-3"><i class="fas fa-lightbulb text-warning"></i> Tip: Si un producto tiene muchas vistas pero pocas ventas, considera bajar el precio o mejorar la foto.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card p-4 text-center">
                <h1 class="display-4 fw-bold text-primary"><i class="fas fa-users"></i></h1>
                <h5 class="fw-bold">Mis Seguidores</h5>
                <?php
                $seguidores = $pdo->prepare("SELECT COUNT(*) FROM seguidores WHERE local_id = ?");
                $seguidores->execute([$id_puesto]);
                ?>
                <h2 class="fw-bold"><?= $seguidores->fetchColumn() ?></h2>
                <p class="text-muted small">Clientes que reciben tus notificaciones de stock.</p>
            </div>
        </div>
    </div>
</div>