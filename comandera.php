<?php
require_once '../config.php';

// 1. SEGURIDAD: Solo vendedores
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'vendedor') {
    header("Location: ../index.php");
    exit();
}

$uid = $_SESSION['user_id'];

// 2. OBTENER EL ID DEL PUESTO
$stmt_p = $pdo->prepare("SELECT id, nombre_fantasia FROM locales_puestos WHERE usuario_id = ?");
$stmt_p->execute([$uid]);
$puesto = $stmt_p->fetch();

if (!$puesto) {
    echo "No tienes un puesto asignado.";
    exit();
}

$id_puesto = $puesto['id'];

// 3. PROCESAR ENTREGA (Cambio de estado)
if (isset($_GET['cambiar_estado']) && isset($_GET['id_pedido'])) {
    $nuevo_estado = $_GET['cambiar_estado'];
    $id_ped = $_GET['id_pedido'];
    $upd = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ? AND id_puesto = ?");
    $upd->execute([$nuevo_estado, $id_ped, $id_puesto]);
    
    // Mantenemos el filtro visual al recargar
    $ver = $_GET['ver'] ?? '';
    header("Location: comandera.php?msj=ok&ver=$ver");
    exit();
}

include '../includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-receipt text-primary me-2"></i>Comandera Digital</h2>
            <p class="text-muted small">Gestionando: <strong class="text-dark"><?= $puesto['nombre_fantasia'] ?></strong></p>
        </div>
        <div class="col-md-6 text-md-end">
            <div class="input-group shadow-sm rounded-pill overflow-hidden border">
                <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="tokenSearch" class="form-control border-0 py-2" placeholder="Buscar por TOKEN o Nombre..." onkeyup="filtrarTokens()">
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div class="btn-group p-1 bg-white shadow-sm rounded-pill">
            <a href="comandera.php" class="btn <?= !isset($_GET['ver']) || $_GET['ver'] == '' ? 'btn-primary' : 'btn-light' ?> rounded-pill px-4 border-0">Todos</a>
            <a href="?ver=pendiente" class="btn <?= ($_GET['ver'] ?? '') == 'pendiente' ? 'btn-warning text-dark fw-bold' : 'btn-light' ?> rounded-pill px-4 border-0">Pendientes</a>
            <a href="?ver=entregado" class="btn <?= ($_GET['ver'] ?? '') == 'entregado' ? 'btn-success text-white' : 'btn-light' ?> rounded-pill px-4 border-0">Entregados</a>
        </div>
        <div class="small fw-bold text-success animate__animated animate__pulse animate__infinite">
             <i class="fas fa-circle me-1" style="font-size: 8px;"></i> VIVO
        </div>
    </div>

    <div class="row g-4" id="contenedor-pedidos">
        <?php
        $filtro_estado = $_GET['ver'] ?? null;
        
        // SQL: Usamos usuario_id para el JOIN y priorizamos pendientes
        $sql = "SELECT p.*, u.nombre as cliente_nombre 
                FROM pedidos p 
                JOIN usuarios u ON p.usuario_id = u.id 
                WHERE p.id_puesto = ?";
        
        if ($filtro_estado) $sql .= " AND p.estado = '$filtro_estado'";
        $sql .= " ORDER BY (p.estado = 'pendiente') DESC, p.fecha DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_puesto]);
        $pedidos = $stmt->fetchAll();

        if (empty($pedidos)): ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-box-open fa-4x text-muted opacity-25 mb-3"></i>
                <h5 class="text-muted">No hay movimientos en esta sección.</h5>
            </div>
        <?php endif;

        foreach ($pedidos as $ped):
            $es_pendiente = ($ped['estado'] == 'pendiente');
            // Cálculo de tiempo
            $minutos = round((time() - strtotime($ped['fecha'])) / 60);
        ?>
        <div class="col-md-6 col-xl-4 pedido-card animate__animated animate__fadeIn" 
             data-token="<?= strtolower($ped['token']) ?>" 
             data-nombre="<?= strtolower($ped['cliente_nombre']) ?>">
            
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 <?= $es_pendiente ? 'border-start border-warning border-5' : 'opacity-75 bg-light' ?>">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="d-block small <?= ($minutos > 10 && $es_pendiente) ? 'text-danger fw-bold' : 'text-muted' ?>">
                                <i class="far fa-clock"></i> Hace <?= $minutos ?> min
                            </span>
                            <h5 class="fw-bold mb-0 mt-1"><?= $ped['cliente_nombre'] ?></h5>
                        </div>
                        <span class="badge <?= $es_pendiente ? 'bg-warning text-dark pulse-yellow' : 'bg-success' ?> rounded-pill px-3 py-2">
                            <?= strtoupper($ped['estado']) ?>
                        </span>
                    </div>

                    <div class="bg-white border rounded-4 p-3 mb-3 shadow-sm">
                        <?php
                        // Detalle del pedido: usamos pedido_detalle
                        $det = $pdo->prepare("SELECT d.*, pr.nombre FROM pedido_detalle d JOIN productos pr ON d.id_producto = pr.id WHERE d.id_pedido = ?");
                        $det->execute([$ped['id']]);
                        while($item = $det->fetch()): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">
                                    <span class="text-primary me-1"><?= $item['cantidad'] ?>x</span> <?= $item['nombre'] ?>
                                </span>
                                <span class="small text-muted">$<?= number_format($item['precio_unitario'] * $item['cantidad'], 0, ',', '.') ?></span>
                            </div>
                        <?php endwhile; ?>
                        <hr class="my-2 opacity-25">
                        <div class="d-flex justify-content-between fw-bold small text-dark">
                            <span>TOTAL A COBRAR</span>
                            <span>$<?= number_format($ped['total'], 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between bg-dark text-white p-3 rounded-4 shadow">
                        <div>
                            <small class="d-block opacity-50 fw-bold" style="font-size: 9px;">TOKEN CLIENTE</small>
                            <h3 class="fw-bold mb-0 font-monospace text-warning"><?= $ped['token'] ?></h3>
                        </div>
                        
                        <?php if($es_pendiente): ?>
                            <a href="?cambiar_estado=entregado&id_pedido=<?= $ped['id'] ?>&ver=<?= $filtro_estado ?>" class="btn btn-success rounded-pill fw-bold px-4 shadow-sm border-0 py-2">
                                ENTREGAR <i class="fas fa-check-circle ms-1"></i>
                            </a>
                        <?php else: ?>
                            <div class="text-center me-2">
                                <i class="fas fa-check-double fa-2x text-success"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
    body { background: #f0f2f5; }
    .font-monospace { font-family: 'Courier New', Courier, monospace; letter-spacing: 2px; }
    .pulse-yellow { animation: pulse-y 2s infinite; }
    @keyframes pulse-y {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); box-shadow: 0 0 10px rgba(255, 193, 7, 0.5); }
        100% { transform: scale(1); }
    }
    .pedido-card { transition: transform 0.2s; }
    .pedido-card:hover { transform: translateY(-5px); }
</style>

<script>
    // Buscador en Tiempo Real
    function filtrarTokens() {
        let input = document.getElementById('tokenSearch').value.toLowerCase();
        let cards = document.getElementsByClassName('pedido-card');
        for (let card of cards) {
            let token = card.getAttribute('data-token');
            let nombre = card.getAttribute('data-nombre');
            card.style.display = (token.includes(input) || nombre.includes(input)) ? "" : "none";
        }
    }

    // Refresco cada 30 seg para ver nuevos pedidos
    setInterval(() => { location.reload(); }, 30000);
</script>

<?php include '../includes/footer.php'; ?>