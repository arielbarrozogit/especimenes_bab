<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pagina = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
    $por_pagina = 30;
    $offset = ($pagina - 1) * $por_pagina;

    // Obtener registros paginados
    $stmt = $pdo->prepare("SELECT family, genus, specie FROM mat_specimenes_bab LIMIT :offset, :por_pagina");
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':por_pagina', $por_pagina, PDO::PARAM_INT);
    $stmt->execute();
    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener total de registros
    $stmt_total = $pdo->query("SELECT COUNT(*) as total FROM mat_specimenes_bab");
    $total_fila = $stmt_total->fetch(PDO::FETCH_ASSOC);
    $total_paginas = ceil($total_fila['total'] / $por_pagina);

    echo json_encode([
    "datos" => $datos,
    "total_paginas" => $total_paginas,
    "total_registros" => $total_fila['total']
]);

} catch (PDOException $e) {
    echo json_encode(["error" => "Error de conexión: " . $e->getMessage()]);
}
?>
