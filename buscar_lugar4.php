<?php
header('Content-Type: application/json');
$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  if (isset($_GET['campo'])) {
    $campo = $_GET['campo'];
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';

    if ($q === '') {
      echo json_encode([]);
      exit;
    }

    $tabla = '';
    $columna = '';

    switch ($campo) {
      case 'pais':
        $tabla = 'tb_country';
        $columna = 'countryName';
        break;
      case 'provincia':
        $tabla = 'tb_nivel1';
        $columna = 'nameRegionLevel1';
        break;
      case 'localidad':
        $tabla = 'tb_nivel2';
        $columna = 'nameOfTheTownClosest';
        break;
      case 'lugar':
        $tabla = 'tb_places';
        $columna = 'placeName';
        break;
      default:
        echo json_encode([]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT DISTINCT $columna FROM $tabla WHERE $columna LIKE :q ORDER BY $columna LIMIT 10");
    $stmt->execute([':q' => "%$q%"]);
    $resultados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($resultados);
    exit;
  }

  // Si se proporcionan todos los parámetros para obtener coordenadas
  if (isset($_GET['pais'], $_GET['provincia'], $_GET['localidad'], $_GET['lugar'])) {
    $stmt = $pdo->prepare("SELECT latDecimal, longDecimal FROM tb_places WHERE countryName = :pais AND nameRegionLevel1 = :provincia AND nameOfTheTownClosest = :localidad AND placeName = :lugar LIMIT 1");
    $stmt->execute([
      ':pais' => $_GET['pais'],
      ':provincia' => $_GET['provincia'],
      ':localidad' => $_GET['localidad'],
      ':lugar' => $_GET['lugar']
    ]);
    $coordenadas = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($coordenadas ? $coordenadas : []);
    exit;
  }

  echo json_encode([]);
} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
