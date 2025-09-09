<?php
header('Content-Type: application/json');

// Datos de conexión (pueden extraerse de index.php)
$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Obtener parámetros
  $pais = isset($_GET['pais']) ? trim($_GET['pais']) : '';
  $provincia = isset($_GET['provincia']) ? trim($_GET['provincia']) : '';
  $localidad = isset($_GET['localidad']) ? trim($_GET['localidad']) : '';
  $lugar = isset($_GET['lugar']) ? trim($_GET['lugar']) : '';

  if ($pais === '' || $provincia === '' || $localidad === '' || $lugar === '') {
    echo json_encode(["error" => "Faltan parámetros"]);
    exit;
  }

  // Consulta exacta en tb_places
  $sql = "SELECT latDecimal, longDecimal FROM tb_places 
          WHERE countryName = :pais 
            AND nameRegionLevel1 = :provincia 
            AND nameOfTheTownClosest = :localidad 
            AND placeName = :lugar 
          LIMIT 1";

  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(':pais', $pais);
  $stmt->bindParam(':provincia', $provincia);
  $stmt->bindParam(':localidad', $localidad);
  $stmt->bindParam(':lugar', $lugar);
  $stmt->execute();

  $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($resultado) {
    echo json_encode([
      "latitud" => $resultado['latDecimal'],
      "longitud" => $resultado['longDecimal']
    ]);
  } else {
    echo json_encode(["error" => "No se encontró el lugar"]);
  }

} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>