<?php
header('Content-Type: application/json');

// Datos de conexión (tomados del index original)
$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Validar número de digitalización único
  if (!isset($_POST['nro_digitalizacion']) || !preg_match('/^BAB\d{5}$/', $_POST['nro_digitalizacion'])) {
    echo json_encode(["error" => "Número de digitalización inválido o no presente."]);
    exit;
  }

  $stmt = $pdo->prepare("SELECT COUNT(*) FROM mat_specimenes_bab WHERE nro_digitalizacion = ?");
  $stmt->execute([$_POST['nro_digitalizacion']]);
  if ($stmt->fetchColumn() > 0) {
    echo json_encode(["error" => "El número de digitalización ya existe."]);
    exit;
  }

  // Validar número de herbario único si está presente
  if (isset($_POST['herbarium_number']) && $_POST['herbarium_number'] !== '') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM mat_specimenes_bab WHERE herbarium_number = ?");
    $stmt->execute([$_POST['herbarium_number']]);
    if ($stmt->fetchColumn() > 0) {
      echo json_encode(["error" => "El número de herbario ya existe."]);
      exit;
    }
  }

  // Preparar inserción
  $campos = [
    'idGBCollection','id_taxon','id_place','herbarium_number','herbarium_letter',
    'id_primary_collector','id_secondary_collector','secondary_collector','collector_number',
    'collector_letter','original_date','complete_date','date_month_year','date_year',
    'observations','type_of_material','barcode_especimen','illustration','specimen_situation',
    'accessibillity','catalogNumber','GlobalUniqueIdentifier','number_of_determinations',
    'borrado','id_proyecto','id_institucion','prefixAccNo','accNumber','suffixAccNo',
    'Data_Entry','Edited_by','duplicate','specimen_prestado','nro_digitalizacion'
  ];

  $valores = [];
  $placeholders = [];

  foreach ($campos as $campo) {
    $valores[$campo] = isset($_POST[$campo]) ? $_POST[$campo] : null;
    $placeholders[] = ':' . $campo;
  }

  $sql = "INSERT INTO mat_specimenes_bab (" . implode(',', array_keys($valores)) . ", Create_Date) VALUES (" . implode(',', $placeholders) . ", current_timestamp())";
  $stmt = $pdo->prepare($sql);

  foreach ($valores as $campo => $valor) {
    $stmt->bindValue(':' . $campo, $valor);
  }

  $stmt->execute();

  echo json_encode(["success" => "Especimen insertado correctamente."]);

} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>