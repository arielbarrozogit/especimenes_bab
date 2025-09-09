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
    'date_year' => 'date_year',
    'data_entry' => 'Data_Entry',
    'create_date' => 'Create_Date'
  ];

  $where = [];
  $params = [];

  foreach ($campos as $getKey => $dbField) {
    if (isset($_GET[$getKey]) && trim($_GET[$getKey]) !== '') {
      $where[] = "$dbField LIKE :$getKey";
      $params[":$getKey"] = "%" . $_GET[$getKey] . "%";
    }
  }

  // Búsqueda global
  if (isset($_GET['busqueda_global']) && trim($_GET['busqueda_global']) !== '') {
    $global = $_GET['busqueda_global'];
    $global_conditions = [];
    foreach ($campos as $dbField) {
      $global_conditions[] = "$dbField LIKE :global";
    }
    $where[] = "(" . implode(" OR ", $global_conditions) . ")";
    $params[":global"] = "%" . $global . "%";
  }

  $pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
  $registros_por_pagina = 20;
  $offset = ($pagina - 1) * $registros_por_pagina;

  // Validación de ordenamiento
  $orden = isset($_GET['orden']) && in_array($_GET['orden'], array_keys($campos)) ? $campos[$_GET['orden']] : 'family';
  $direccion = isset($_GET['direccion']) && in_array(strtoupper($_GET['direccion']), ['ASC', 'DESC']) ? strtoupper($_GET['direccion']) : 'ASC';

  // Conteo total
  $sql_count = "SELECT COUNT(*) FROM mat_specimenes_bab";
  if (!empty($where)) {
    $sql_count .= " WHERE " . implode(" AND ", $where);
  }
  $stmt_count = $pdo->prepare($sql_count);
  $stmt_count->execute($params);
  $total_registros = $stmt_count->fetchColumn();
  $total_paginas = ceil($total_registros / $registros_por_pagina);

  // Datos paginados con alias
  $sql = "SELECT 
            family, 
            genus, 
            specie, 
            colector_Prim, 
            countryName, 
            nameRegionLevel1, 
            nameOfTheTownClosest, 
            date_year, 
            latDecimal, 
            longDecimal,
            nro_digitalizacion AS nro_digitalizacion,
            herbarium_number AS herbario_number,
            Data_Entry AS data_entry,
            Create_Date AS create_date
          FROM mat_specimenes_bab";
  if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
  }
  $sql .= " ORDER BY $orden $direccion LIMIT :limit OFFSET :offset";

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
