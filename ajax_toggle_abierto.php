<?php
require_once '../auth_check.php';
permitirSolo(['local']);

// Permite al feriante abrir/cerrar su local fuera de horario JSON (Emergencias)
$stmt = $pdo->prepare("UPDATE locales_puestos SET abierto = NOT abierto WHERE usuario_id = ?");
$stmt->execute([$_SESSION['user_id']]);

$nuevo_estado = $pdo->prepare("SELECT abierto FROM locales_puestos WHERE usuario_id = ?");
$nuevo_estado->execute([$_SESSION['user_id']]);

echo json_encode(['abierto' => $nuevo_estado->fetchColumn()]);