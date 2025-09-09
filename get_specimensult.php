<?php
header('Content-Type: application/json');
$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Mapeo de campos del formulario a columnas de la base de datos
  $campos = [
    'nro_digitalizacion' => 'nro_digitalizacion',
    'herbario_number' => 'herbario_number',
    'colector_Prim' => 'colector_Prim',
    'countryName' => 'countryName',
    'nameRegionLevel1' => 'nameRegionLevel1',
    'nameOfTheTownClosest' => 'nameOfTheTownClosest',
    'date_year' => 'date_year'
  ];

  $where = [];
  $params = [];

  foreach ($campos as $getKey => $dbField) {
    if (isset($_GET[$getKey]) && trim($_GET[$getKey]) !== '') {
      $where[] = "$dbField LIKE :$dbField";
      $params[":$dbField"] = "%" . $_GET[$getKey] . "%";
    }
  }

  $pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
  $registros_por_pagina = 20;
  $offset = ($pagina - 1) * $registros_por_pagina;

  // Conteo total
  $sql_count = "SELECT COUNT(*) FROM mat_specimenes_bab";
  if (!empty($where)) {
    $sql_count .= " WHERE " . implode(" AND ", $where);
  }
  $stmt_count = $pdo->prepare($sql_count);
  $stmt_count->execute($params);
  $total_registros = $stmt_count->fetchColumn();
  $total_paginas = ceil($total_registros / $registros_por_pagina);

  // Datos paginados
  $sql = "SELECT family, genus, specie, colector_Prim, countryName, nameRegionLevel1, nameOfTheTownClosest, date_year, latDecimal, longDecimal 
          FROM mat_specimenes_bab";
  if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
  }
  $sql .= " LIMIT :limit OFFSET :offset";

  $stmt = $pdo->prepare($sql);
  foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
  }
  $stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
  $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
  $stmt->execute();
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