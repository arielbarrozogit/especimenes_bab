<?php
header('Content-Type: application/json');

$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $sql = "SELECT * FROM mat_specimenes_bab LIMIT 100"; // Limit to 100 rows for debugging
  $stmt = $pdo->query($sql);
  $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode([
    "total_datos" => count($datos),
    "datos" => $datos
  ]);

} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
