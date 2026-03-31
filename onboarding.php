<?php
require_once 'config.php';
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$rol = $_SESSION['rol'];
$nombre_pila = explode(' ', $_SESSION['nombre'])[0];

include 'includes/header.php';
?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            
            <div class="onboarding-card shadow-lg animate__animated animate__fadeInUp">
                
                <?php if($rol == 'vendedor'): ?>
                    <div class="text-center p-4">
                        <div class="icon-circle bg-primary-subtle text-primary mb-4 mx-auto">
                            <i class="fas fa-store fa-2x"></i>
                        </div>
                        <h2 class="fw-bold mb-3">¡Bienvenido, Feriante!</h2>
                        <p class="text-muted mb-4 px-lg-4">Tu puesto digital ya está creado. Ahora solo falta que lo pongas a punto para recibir pedidos por WhatsApp.</p>
                        
                        <div class="steps-guide text-start mb-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="step-num me-3">1</div>
                                <span class="small fw-bold">Configurá tu ubicación en el mapa de la feria.</span>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="step-num me-3">2</div>
                                <span class="small fw-bold">Cargá tus productos con precios actualizados.</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="step-num me-3">3</div>
                                <span class="small fw-bold">¡Recibí notificaciones de compras en tiempo real!</span>
                            </div>
                        </div>

                        <div class="d-grid gap-3">
                            <a href="<?= BASE_URL ?>locales/config_puesto.php" class="btn btn-primary btn-lg rounded-pill py-3 fw-bold shadow">
                                CONFIGURAR MI PUESTO <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                            <a href="<?= BASE_URL ?>locales/comandera.php" class="btn btn-light rounded-pill py-2 text-muted small">Ir directo a la Comandera</a>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="text-center p-4">
                        <div class="icon-circle bg-success-subtle text-success mb-4 mx-auto">
                            <i class="fas fa-shopping-basket fa-2x"></i>
                        </div>
                        <h2 class="fw-bold mb-3">¡Hola, <?= $nombre_pila ?>!</h2>
                        <p class="text-muted mb-4 px-lg-4">Ya podés recorrer los puestos de Trelew desde tu celu. Mirá cómo funciona tu <b>Bolsón de Feria</b>:</p>
                        
                        <div class="row mb-4">
                            <div class="col-4">
                                <i class="fas fa-search d-block mb-2 text-primary"></i>
                                <span class="x-small fw-bold">Explorá</span>
                            </div>
                            <div class="col-4">
                                <i class="fas fa-percent d-block mb-2 text-warning"></i>
                                <span class="x-small fw-bold">Ahorrá</span>
                            </div>
                            <div class="col-4">
                                <i class="fas fa-qrcode d-block mb-2 text-success"></i>
                                <span class="x-small fw-bold">Retirá</span>
                            </div>
                        </div>

                        <div class="alert alert-warning border-0 rounded-4 py-3 mb-4">
                            <small class="fw-bold d-block mb-1"><i class="fas fa-star me-2"></i> TIP DE AHORRO</small>
                            <span class="small">Si sumás 3 productos del mismo puesto, ¡tenés un 10% OFF automático!</span>
                        </div>

                        <div class="d-grid">
                            <a href="<?= BASE_URL ?>index.php" class="btn btn-primary btn-lg rounded-pill py-3 fw-bold shadow">
                                EMPEZAR A COMPRAR <i class="fas fa-shopping-cart ms-2"></i>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
            
        </div>
    </div>
</div>

<style>
    body { background: #f0f2f5; }
    .onboarding-card { 
        background: white; 
        border-radius: 40px; 
        border: none; 
        overflow: hidden; 
    }
    .icon-circle {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .step-num {
        width: 24px;
        height: 24px;
        background: #6366f1;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
        flex-shrink: 0;
    }
    .x-small { font-size: 11px; text-transform: uppercase; color: #666; letter-spacing: 0.5px; }
</style>

<?php include 'includes/footer.php'; ?>