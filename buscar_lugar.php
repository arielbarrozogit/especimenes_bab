<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
  $pdo = new PDO("mysql:host=localhost;dbname=dbesp_bab;charset=utf8", "root", "");
  $campo = $_GET['campo'] ?? '';
  $q = $_GET['q'] ?? '';

  function fetchSuggestions($pdo, $sql, $params) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }

  switch ($campo) {
    case 'pais':
      echo json_encode(fetchSuggestions($pdo, "SELECT name FROM tb_country WHERE name LIKE ? LIMIT 10", ["%$q%"]));
      break;

    case 'provincia':
      $pais = $_GET['pais'] ?? '';
      echo json_encode(fetchSuggestions($pdo,
        "SELECT name FROM tb_nivel1 WHERE name LIKE ? AND idCountry = (SELECT idCountry FROM tb_country WHERE name = ? LIMIT 1) LIMIT 10",
        ["%$q%", $pais]
      ));
      break;

    case 'localidad':
      $pais = $_GET['pais'] ?? '';
      $provincia = $_GET['provincia'] ?? '';
      echo json_encode(fetchSuggestions($pdo,
        "SELECT name FROM tb_nivel2 WHERE name LIKE ? AND idRegionLevel1 = (
           SELECT idRegionLevel1 FROM tb_nivel1 WHERE name = ? AND idCountry = (
             SELECT idCountry FROM tb_country WHERE name = ? LIMIT 1
           ) LIMIT 1
         ) LIMIT 10",
        ["%$q%", $provincia, $pais]
      ));
      break;

    case 'lugar':
      $pais = $_GET['pais'] ?? '';
      $provincia = $_GET['provincia'] ?? '';
      $localidad = $_GET['localidad'] ?? '';
      echo json_encode(fetchSuggestions($pdo,
        "SELECT nameOfTheTownClosest FROM tb_places WHERE nameOfTheTownClosest LIKE ? AND idRegionLevel2 = (
           SELECT idRegionLevel2 FROM tb_nivel2 WHERE name = ? AND idRegionLevel1 = (
             SELECT idRegionLevel1 FROM tb_nivel1 WHERE name = ? AND idCountry = (
               SELECT idCountry FROM tb_country WHERE name = ? LIMIT 1
             ) LIMIT 1
           ) LIMIT 1
         ) LIMIT 10",
        ["%$q%", $localidad, $provincia, $pais]
      ));
      break;

    case 'coordenadas':
      $pais = $_GET['pais'] ?? '';
      $provincia = $_GET['provincia'] ?? '';
      $localidad = $_GET['localidad'] ?? '';
      $lugar = $_GET['lugar'] ?? '';

      $stmt = $pdo->prepare(
        "SELECT latDecimal, longDecimal, latDegrees, latMinutes, latSeconds, latHemisphere,
                longDegrees, longMinutes, longSeconds, longHemisphere, altitude
         FROM tb_places
         WHERE nameOfTheTownClosest = ? AND idRegionLevel2 = (
           SELECT idRegionLevel2 FROM tb_nivel2 WHERE name = ? AND idRegionLevel1 = (
             SELECT idRegionLevel1 FROM tb_nivel1 WHERE name = ? AND idCountry = (
               SELECT idCountry FROM tb_country WHERE name = ? LIMIT 1
             ) LIMIT 1
           ) LIMIT 1
         ) LIMIT 1"
      );
      $stmt->execute([$lugar, $localidad, $provincia, $pais]);
      $coords = $stmt->fetch(PDO::FETCH_ASSOC);
      echo json_encode($coords ?: []);
      break;

    case 'colector':
      echo json_encode(fetchSuggestions($pdo,
        "SELECT nombre FROM tb_colectores WHERE nombre LIKE ? LIMIT 10",
        ["%$q%"]
      ));
      break;

    default:
      echo json_encode([]);
  }

} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>