<?php
// 1. Forzar visualización de errores (esto quita la pantalla blanca)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. Verificar la ruta del include (Ajusta según tu carpeta real de Git)
require_once('../includes/db.php'); 
require_once('../includes/funciones.php');
require_once '../config.php';

// Seguridad: Solo vendedores
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'vendedor') {
    header("Location: ../index.php"); 
    exit();
}

$uid = $_SESSION['user_id'];

// 1. Obtener datos actuales del puesto y usuario
$stmt = $pdo->prepare("SELECT p.*, u.telefono, u.email FROM locales_puestos p JOIN usuarios u ON p.usuario_id = u.id WHERE p.usuario_id = ?");
$stmt->execute([$uid]);
$puesto = $stmt->fetch();


// 2. Procesar Actualización
if (isset($_POST['save_config'])) {

    $nombre = limpiar($_POST['nombre_fantasia']);
    $lat = $_POST['lat'];
    $lng = $_POST['lng'];
    $direccion = limpiar($_POST['direccion']);
    $tel = limpiar($_POST['telefono']);
    $horarios = json_encode($_POST['horario']); 

    // Manejo de Imagen
    $nombre_archivo = $puesto['logo']; // Mantener el actual por defecto
    if (!empty($_FILES['logo']['name'])) {
        $ruta = "../assets/img/puestos/";
        if (!file_exists($ruta)) { mkdir($ruta, 0777, true); }
        
        $nombre_archivo = time() . "_" . $_FILES['logo']['name'];
        move_uploaded_file($_FILES['logo']['tmp_name'], $ruta . $nombre_archivo);
    }

    // SQL Corregido: horarios_json y uso de placeholders para todo
    $sql_p = "UPDATE locales_puestos SET 
                nombre_fantasia = ?, 
                lat = ?, 
                lng = ?, 
                direccion = ?, 
                horarios_json = ?, 
                logo = ? 
              WHERE usuario_id = ?";
    
    try {
        $stmt_upd = $pdo->prepare($sql_p);
        // Pasamos todos los valores en el orden correcto de los "?"
        $stmt_upd->execute([$nombre, $lat, $lng, $direccion, $horarios, $nombre_archivo, $uid]);

        // Actualizar Teléfono en usuarios
        $pdo->prepare("UPDATE usuarios SET telefono = ? WHERE id = ?")->execute([$tel, $uid]);

        header("Location: config_puesto.php?status=ok");
        exit();
    } catch (PDOException $e) {
        // Si hay error, ahora sí lo veremos
        die("Error en la base de datos: " . $e->getMessage());
    }
}
include '../includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="container mt-4 mb-5">
    <?php if(isset($_GET['status'])): ?>
        <div class="alert alert-success rounded-pill shadow-sm animate__animated animate__fadeIn mb-4">
            <i class="fas fa-check-circle me-2"></i> ¡Configuración actualizada correctamente!
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            
            <div class="col-md-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h5 class="fw-bold mb-4 text-primary"><i class="fas fa-id-card me-2"></i>Perfil del Puesto</h5>
                    
                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block">
                            <img src="../assets/img/puestos/<?= $puesto['logo'] ?: 'default_store.png' ?>" 
                                 class="rounded-4 shadow-sm border" style="width: 140px; height: 140px; object-fit: cover;" id="imgPreview">
                            <label for="logoInput" class="btn btn-primary position-absolute bottom-0 end-0 rounded-circle shadow">
                                <i class="fas fa-pencil-alt"></i>
                            </label>
                            <input type="file" name="logo" id="logoInput" hidden onchange="previewImage(event)">
                        </div>
                        <p class="text-muted small mt-2">Foto o Logo del Negocio</p>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">Nombre Público del Puesto</label>
                        <input type="text" name="nombre_fantasia" class="form-control rounded-pill bg-light border-0 px-3" value="<?= $puesto['nombre_fantasia'] ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">WhatsApp de Gestión</label>
                        <input type="text" name="telefono" class="form-control rounded-pill bg-light border-0 px-3" value="<?= $puesto['telefono'] ?>" placeholder="Ej: 2804123456">
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-clock text-primary me-2"></i>Horarios de Atención</h6>
                    <p class="text-muted small">Define a qué hora abres y cierras cada día.</p>
                    <hr class="opacity-25">
                    
                    <?php 
                    $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                    $h_saved = json_decode($puesto['horarios_json'] ?? '{}', true) ?: [];
                    foreach($dias as $dia): ?>
                        <div class="d-flex align-items-center mb-2">
                            <span class="small fw-bold w-25"><?= $dia ?></span>
                            <div class="d-flex align-items-center w-75">
                                <input type="time" name="horario[<?= $dia ?>][open]" class="form-control form-control-sm rounded-pill border-0 bg-light px-2" value="<?= $h_saved[$dia]['open'] ?? '09:00' ?>">
                                <span class="mx-2 small">a</span>
                                <input type="time" name="horario[<?= $dia ?>][close]" class="form-control form-control-sm rounded-pill border-0 bg-light px-2" value="<?= $h_saved[$dia]['close'] ?? '20:00' ?>">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column">
                    <h5 class="fw-bold mb-2 text-primary"><i class="fas fa-map-marked-alt me-2"></i>Ubicación en Feria</h5>
                    <p class="text-muted small">Arrastra el marcador hasta tu posición exacta en el predio.</p>
                    
                    <div id="map" style="height: 350px;" class="rounded-4 shadow-sm border mb-3"></div>
                    
                    <input type="hidden" name="lat" id="lat" value="<?= $puesto['lat'] ?: '-43.248' ?>">
                    <input type="hidden" name="lng" id="lng" value="<?= $puesto['lng'] ?: '-65.305' ?>">

                    <div class="bg-light rounded-4 p-4 mt-2">
                        <label class="fw-bold text-dark mb-2 small"><i class="fas fa-map-signs me-1"></i>Referencia escrita para el cliente</label>
                        <textarea name="direccion" id="direccionInput" rows="2" 
                                  class="form-control border-0 shadow-sm rounded-3 mb-3" 
                                  placeholder="Ej: Pasillo A, Puesto 14, frente al patio de comidas..." required><?= $puesto['direccion'] ?></textarea>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="checkConfirm" required <?= !empty($puesto['direccion']) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-bold text-primary" for="checkConfirm">
                                Confirmo que mi ubicación y referencia son exactas.
                            </label>
                        </div>
                    </div>

                    <div class="mt-auto pt-4">
                        <button type="submit" name="save_config" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow">
                            <i class="fas fa-save me-2"></i>GUARDAR CAMBIOS
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    // Inicializar Mapa
    var latInit = parseFloat(document.getElementById('lat').value);
    var lngInit = parseFloat(document.getElementById('lng').value);

    var map = L.map('map').setView([latInit, lngInit], 17);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(map);

    // Marcador Arrastrable
    var marker = L.marker([latInit, lngInit], {
        draggable: true
    }).addTo(map);

    // Actualizar inputs al mover el marcador
    marker.on('dragend', function(e) {
        var pos = marker.getLatLng();
        document.getElementById('lat').value = pos.lat;
        document.getElementById('lng').value = pos.lng;
    });

    // Preview de Imagen antes de subir
    function previewImage(event) {
        var reader = new FileReader();
        reader.onload = function(){
            document.getElementById('imgPreview').src = reader.result;
        }
        reader.readAsDataURL(event.target.files[0]);
    }
</script>

<style>
    body { background: #f4f6f9; }
    .card { transition: all 0.3s ease; }
    #map { z-index: 1; }
    .form-control:focus { box-shadow: none; border: 1px solid #6366f1; }
</style>

<?php include '../includes/footer.php'; ?>