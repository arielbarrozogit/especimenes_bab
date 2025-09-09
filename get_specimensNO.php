<?php
header("Content-Type: application/json");

$host = "localhost";
$dbname = "nombre_de_tu_base";
$user = "usuario";
$pass = "contraseña";

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
  $por_pagina = 20;
  $inicio = ($pagina - 1) * $por_pagina;

  $filtros = [];
  $params = [];

  // Búsqueda global
  if (!empty($_GET['q'])) {
    $q = "%" . $_GET['q'] . "%";
    $filtros[] = "(herbarium_number LIKE ? OR family LIKE ? OR genus LIKE ? OR specie LIKE ? OR ScientificName LIKE ? OR colector_Prim LIKE ? OR Colector_Sec LIKE ? OR collector_number LIKE ? OR secondary_collector LIKE ? OR countryName LIKE ? OR nameRegionLevel1 LIKE ? OR nameRegionLevel2 LIKE ? OR nameOfTheTownClosest LIKE ? OR Data_Entry LIKE ?)";
    for ($i = 0; $i < 14; $i++) $params[] = $q;
  } else {
    // Filtros por campo
    $campos = ["nro_digitalizacion", "herbarium_number", "colector_Prim", "countryName", "nameRegionLevel1", "nameOfTheTownClosest", "date_year"];
    foreach ($campos as $campo) {
      if (!empty($_GET[$campo])) {
        $filtros[] = "$campo LIKE ?";
        $params[] = "%" . $_GET[$campo] . "%";
      }
    }
  }

  $where = count($filtros) ? "WHERE " . implode(" AND ", $filtros) : "";

  // Total de registros
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_specimenes $where");
  $stmt->execute($params);
  $total_registros = $stmt->fetchColumn();
  $total_paginas = ceil($total_registros / $por_pagina);

  // Datos paginados
  $stmt = $pdo->prepare("SELECT * FROM tb_specimenes $where ORDER BY fecha_actualizacion DESC LIMIT $inicio, $por_pagina");
  $stmt->execute($params);
  $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode([
    "datos" => $datos,
    "total_registros" => $total_registros,
    "total_paginas" => $total_paginas
  ]);
} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
