<?php
require_once '../config.php';
if($_SESSION['rol'] != 'vendedor') { header("Location: ../index.php"); exit(); }

$uid = $_SESSION['user_id'];
$puesto_q = $pdo->prepare("SELECT id FROM locales_puestos WHERE usuario_id = ?");
$puesto_q->execute([$uid]);
$id_puesto = $puesto_q->fetchColumn();

// --- LÓGICA DE AGREGAR ---
if(isset($_POST['add_producto'])) {
    $nom = limpiar($_POST['nombre']);
    $pre = $_POST['precio'];
    $cat = $_POST['id_categoria'];
    $desc = limpiar($_POST['descripcion']);
    $stock = (int)$_POST['stock'];
    $disp = isset($_POST['disponible']) ? 1 : 0;
    $img_principal = "prod_default.png";

    // 1. Imagen Principal
    if(!empty($_FILES['imagen']['name'])) {
        $img_principal = time() . "_" . $_FILES['imagen']['name'];
        move_uploaded_file($_FILES['imagen']['tmp_name'], "../assets/img/productos/" . $img_principal);
    }
    
    // 2. Insertar Producto con nuevos campos
    $ins = $pdo->prepare("INSERT INTO productos (id_puesto, id_categoria, nombre, precio, descripcion, imagen, stock, disponible) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([$id_puesto, $cat, $nom, $pre, $desc, $img_principal, $stock, $disp]);
    $id_nuevo_prod = $pdo->lastInsertId();

    // 3. Múltiples Imágenes Adicionales
    if (!empty($_FILES['imagenes_extra']['name'][0])) {
        foreach ($_FILES['imagenes_extra']['name'] as $key => $val) {
            if(!empty($_FILES['imagenes_extra']['name'][$key])) {
                $nombre_extra = time() . "_extra_" . $_FILES['imagenes_extra']['name'][$key];
                if(move_uploaded_file($_FILES['imagenes_extra']['tmp_name'][$key], "../assets/img/productos/" . $nombre_extra)) {
                    $ins_img = $pdo->prepare("INSERT INTO producto_imagenes (producto_id, ruta_imagen) VALUES (?, ?)");
                    $ins_img->execute([$id_nuevo_prod, $nombre_extra]);
                }
            }
        }
    }

    header("Location: mis_productos.php?ok=1");
    exit();
}

// --- LÓGICA DE EDITAR ---
if(isset($_POST['edit_producto'])) {
    $id_prod = $_POST['id_prod'];
    $nom = limpiar($_POST['nombre']);
    $pre = $_POST['precio'];
    $cat = $_POST['id_categoria'];
    $stock = (int)$_POST['stock'];
    $disp = isset($_POST['disponible']) ? 1 : 0;
    
    if(!empty($_FILES['imagen']['name'])) {
        $img = time() . "_" . $_FILES['imagen']['name'];
        move_uploaded_file($_FILES['imagen']['tmp_name'], "../assets/img/productos/" . $img);
        $upd = $pdo->prepare("UPDATE productos SET nombre=?, precio=?, id_categoria=?, imagen=?, stock=?, disponible=? WHERE id=? AND id_puesto=?");
        $upd->execute([$nom, $pre, $cat, $img, $stock, $disp, $id_prod, $id_puesto]);
    } else {
        $upd = $pdo->prepare("UPDATE productos SET nombre=?, precio=?, id_categoria=?, stock=?, disponible=? WHERE id=? AND id_puesto=?");
        $upd->execute([$nom, $pre, $cat, $stock, $disp, $id_prod, $id_puesto]);
    }
    header("Location: mis_productos.php?edit_ok=1");
    exit();
}

// --- LÓGICA DE ELIMINAR ---
if(isset($_GET['del'])) {
    $pdo->prepare("DELETE FROM productos WHERE id = ? AND id_puesto = ?")->execute([$_GET['del'], $id_puesto]);
    header("Location: mis_productos.php");
    exit();
}

include '../includes/header.php';
?>

<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold">Gestión de Productos</h3>
        <button class="btn btn-primary rounded-pill px-4 shadow" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="fas fa-plus me-2"></i> Nuevo Producto
        </button>
    </div>

    <?php if(isset($_GET['ok'])) echo "<div class='alert alert-success rounded-pill small py-2 animate__animated animate__fadeIn'>Producto publicado con éxito.</div>"; ?>
    <?php if(isset($_GET['edit_ok'])) echo "<div class='alert alert-success rounded-pill small py-2 animate__animated animate__fadeIn'>Producto actualizado correctamente.</div>"; ?>

    <div class="row">
        <?php
        $prods = $pdo->prepare("SELECT p.*, c.nombre as cat FROM productos p LEFT JOIN categorias c ON p.id_categoria = c.id WHERE p.id_puesto = ? ORDER BY p.id DESC");
        $prods->execute([$id_puesto]);
        while($pr = $prods->fetch()):
            $agotado = ($pr['stock'] <= 0 || $pr['disponible'] == 0);
        ?>
        <div class="col-6 col-md-3 mb-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 <?= $agotado ? 'opacity-75' : '' ?>">
                <div class="position-relative">
                    <img src="../assets/img/productos/<?= $pr['imagen'] ?>" class="card-img-top" style="height: 140px; object-fit: cover;">
                    <?php if($agotado): ?>
                        <span class="position-absolute top-50 start-50 translate-middle badge rounded-pill bg-danger shadow">SIN STOCK / PAUSADO</span>
                    <?php endif; ?>
                    <div class="position-absolute top-0 end-0 p-2">
                        <button onclick="prepararEdicion(<?= $pr['id'] ?>, '<?= addslashes($pr['nombre']) ?>', <?= $pr['precio'] ?>, <?= $pr['id_categoria'] ?>, <?= $pr['stock'] ?>, <?= $pr['disponible'] ?>)" class="btn btn-white btn-sm rounded-circle shadow-sm"><i class="fas fa-edit text-primary"></i></button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <small class="text-muted d-block mb-1 text-uppercase" style="font-size: 10px;"><?= $pr['cat'] ?></small>
                    <h6 class="fw-bold mb-1 text-truncate"><?= $pr['nombre'] ?></h6>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <div>
                            <span class="text-primary fw-bold d-block">$<?= number_format($pr['precio'], 0) ?></span>
                            <small class="text-muted" style="font-size: 11px;">Stock: <?= $pr['stock'] ?></small>
                        </div>
                        <a href="?del=<?= $pr['id'] ?>" class="btn btn-link btn-sm text-danger p-0" onclick="return confirm('¿Borrar?')"><i class="fas fa-trash-alt"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content border-0 rounded-5 p-4" method="POST" enctype="multipart/form-data">
            <h4 class="fw-bold mb-4 text-center">Nuevo Producto</h4>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="small fw-bold">Foto Principal</label>
                    <input type="file" name="imagen" class="form-control rounded-pill" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="small fw-bold">Fotos Adicionales (Galería)</label>
                    <input type="file" name="imagenes_extra[]" class="form-control rounded-pill" multiple>
                </div>
            </div>

            <div class="mb-3">
                <label class="small fw-bold">Nombre del Producto</label>
                <input type="text" name="nombre" class="form-control rounded-pill" required>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="small fw-bold">Precio ($)</label>
                    <input type="number" name="precio" class="form-control rounded-pill" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="small fw-bold">Stock Inicial</label>
                    <input type="number" name="stock" class="form-control rounded-pill" value="1" min="0" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="small fw-bold">Categoría</label>
                    <select name="id_categoria" class="form-select rounded-pill">
                        <?php
                        $cs = $pdo->query("SELECT * FROM categorias");
                        while($c = $cs->fetch()) echo "<option value='{$c['id']}'>{$c['nombre']}</option>";
                        ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="disponible" id="add_disp" checked>
                    <label class="form-check-label fw-bold" for="add_disp">Producto disponible para la venta</label>
                </div>
            </div>

            <div class="mb-4">
                <label class="small fw-bold">Descripción</label>
                <textarea name="descripcion" class="form-control rounded-4" rows="2"></textarea>
            </div>

            <button type="submit" name="add_producto" class="btn btn-primary w-100 rounded-pill py-3 fw-bold shadow">PUBLICAR PRODUCTO</button>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 rounded-5 p-4" method="POST" enctype="multipart/form-data">
            <h4 class="fw-bold mb-4 text-center text-primary">Editar Producto</h4>
            <input type="hidden" name="id_prod" id="edit_id">
            
            <div class="mb-3">
                <label class="small fw-bold">Cambiar Foto Principal (Opcional)</label>
                <input type="file" name="imagen" class="form-control rounded-pill">
            </div>

            <div class="mb-3">
                <label class="small fw-bold">Nombre</label>
                <input type="text" name="nombre" id="edit_nombre" class="form-control rounded-pill" required>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="small fw-bold">Precio ($)</label>
                    <input type="number" name="precio" id="edit_precio" class="form-control rounded-pill" required>
                </div>
                <div class="col-6 mb-3">
                    <label class="small fw-bold">Stock</label>
                    <input type="number" name="stock" id="edit_stock" class="form-control rounded-pill" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="small fw-bold">Categoría</label>
                <select name="id_categoria" id="edit_categoria" class="form-select rounded-pill">
                    <?php
                    $cs2 = $pdo->query("SELECT * FROM categorias");
                    while($c2 = $cs2->fetch()) echo "<option value='{$c2['id']}'>{$c2['nombre']}</option>";
                    ?>
                </select>
            </div>

            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="disponible" id="edit_disponible">
                    <label class="form-check-label fw-bold" for="edit_disponible">Disponible</label>
                </div>
            </div>

            <button type="submit" name="edit_producto" class="btn btn-dark w-100 rounded-pill py-3 fw-bold mt-2 shadow">GUARDAR CAMBIOS</button>
        </form>
    </div>
</div>

<script>
function prepararEdicion(id, nombre, precio, categoria, stock, disponible) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nombre').value = nombre;
    document.getElementById('edit_precio').value = precio;
    document.getElementById('edit_categoria').value = categoria;
    document.getElementById('edit_stock').value = stock;
    document.getElementById('edit_disponible').checked = (disponible == 1);
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php include '../includes/footer.php'; ?>