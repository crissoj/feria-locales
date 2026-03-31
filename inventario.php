<?php
require_once '../auth_check.php';
permitirSolo(['local']);

$stmt = $pdo->prepare("SELECT id FROM locales_puestos WHERE usuario_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$id_puesto = $stmt->fetchColumn();

if(isset($_POST['save_prod'])){
    $nom = limpiar($_POST['nombre']);
    $pre = floatval($_POST['precio']);
    $sto = intval($_POST['stock']);
    $cat = intval($_POST['categoria']);
    
    // Lógica simple de upload (mejorar en producción)
    $img = "prod_default.png";
    if($_FILES['foto']['name']){
        $img = time()."_".$_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/productos/".$img);
    }

    $pdo->prepare("INSERT INTO productos (id_puesto, id_categoria, nombre, precio, stock, imagen) VALUES (?,?,?,?,?,?)")
        ->execute([$id_puesto, $cat, $nom, $pre, $sto, $img]);
}

include '../includes/header.php';
?>
<div class="container mt-4">
    <div class="row">
        <div class="col-md-4">
            <div class="glass-card p-4">
                <h5 class="fw-bold mb-3">Nuevo Producto</h5>
                <form method="POST" enctype="multipart/form-data">
                    <input type="text" name="nombre" class="form-control mb-2" placeholder="Nombre del producto" required>
                    <input type="number" name="precio" class="form-control mb-2" placeholder="Precio $" required>
                    <input type="number" name="stock" class="form-control mb-2" placeholder="Stock inicial" required>
                    <select name="categoria" class="form-select mb-2">
                        <?php 
                        $cats = $pdo->query("SELECT * FROM categorias");
                        while($c = $cats->fetch()) echo "<option value='{$c['id']}'>{$c['nombre']}</option>";
                        ?>
                    </select>
                    <input type="file" name="foto" class="form-control mb-3">
                    <button type="submit" name="save_prod" class="btn btn-primary w-100">Cargar a la Tienda</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="glass-card p-4">
                <h5 class="fw-bold mb-3">Mi Stock Actual</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $mis_p = $pdo->prepare("SELECT * FROM productos WHERE id_puesto = ?");
                            $mis_p->execute([$id_puesto]);
                            while($mp = $mis_p->fetch()): ?>
                            <tr class="<?= $mp['stock'] <= 5 ? 'table-danger' : '' ?>">
                                <td><img src="../uploads/productos/<?= $mp['imagen'] ?>" width="40" height="40" class="rounded"></td>
                                <td><?= $mp['nombre'] ?></td>
                                <td class="fw-bold">$<?= $mp['precio'] ?></td>
                                <td><?= $mp['stock'] ?> pzas</td>
                                <td><button class="btn btn-sm btn-light border"><i class="fas fa-edit"></i></button></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>