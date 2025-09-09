<?php
header('Content-Type: application/json');
$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Autocompletado por campo
  if (isset($_GET['campo']) && isset($_GET['q'])) {
    $campo = $_GET['campo'];
    $q = trim($_GET['q']);
    $pais = isset($_GET['pais']) ? trim($_GET['pais']) : '';

    $resultados = [];

    if ($campo === 'pais') {
      $stmt = $pdo->prepare("SELECT DISTINCT countryName FROM tb_country WHERE countryName LIKE :q ORDER BY countryName ASC LIMIT 10");
      $stmt->execute([':q' => "%$q%"]);
      $resultados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    elseif ($campo === 'provincia') {
      if ($pais !== '') {
        $stmt = $pdo->prepare("SELECT DISTINCT nameRegionLevel1 FROM tb_nivel1 WHERE countryName = :pais AND nameRegionLevel1 LIKE :q ORDER BY nameRegionLevel1 ASC LIMIT 10");
        $stmt->execute([':pais' => $pais, ':q' => "%$q%"]);
      } else {
        $stmt = $pdo->prepare("SELECT DISTINCT nameRegionLevel1 FROM tb_nivel1 WHERE nameRegionLevel1 LIKE :q ORDER BY nameRegionLevel1 ASC LIMIT 10");
        $stmt->execute([':q' => "%$q%"]);
      }
      $resultados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    elseif ($campo === 'localidad') {
      if ($pais !== '') {
        $stmt = $pdo->prepare("SELECT DISTINCT nameOfTheTownClosest FROM tb_nivel2 WHERE countryName = :pais AND nameOfTheTownClosest LIKE :q ORDER BY nameOfTheTownClosest ASC LIMIT 10");
        $stmt->execute([':pais' => $pais, ':q' => "%$q%"]);
      } else {
        $stmt = $pdo->prepare("SELECT DISTINCT nameOfTheTownClosest FROM tb_nivel2 WHERE nameOfTheTownClosest LIKE :q ORDER BY nameOfTheTownClosest ASC LIMIT 10");
        $stmt->execute([':q' => "%$q%"]);
      }
      $resultados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    elseif ($campo === 'lugar') {
      $stmt = $pdo->prepare("SELECT DISTINCT placeName FROM tb_places WHERE placeName LIKE :q ORDER BY placeName ASC LIMIT 10");
      $stmt->execute([':q' => "%$q%"]);
      $resultados = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    echo json_encode($resultados);
    exit;
  }

  // Coordenadas por país, provincia, localidad y lugar
  if (isset($_GET['pais'], $_GET['provincia'], $_GET['localidad'], $_GET['lugar'])) {
    $stmt = $pdo->prepare("SELECT latDecimal, longDecimal FROM tb_places WHERE countryName = :pais AND nameRegionLevel1 = :provincia AND nameOfTheTownClosest = :localidad AND placeName = :lugar LIMIT 1");
    $stmt->execute([
      ':pais' => $_GET['pais'],
      ':provincia' => $_GET['provincia'],
      ':localidad' => $_GET['localidad'],
      ':lugar' => $_GET['lugar']
    ]);
    $coordenadas = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($coordenadas ?: []);
    exit;
  }

  // Si faltan parámetros
  echo json_encode([]);
} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>