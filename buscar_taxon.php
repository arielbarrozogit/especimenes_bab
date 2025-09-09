<?php
header('Content-Type: application/json');

// Datos de conexión (extraídos del index original)
$host = 'localhost';
$dbname = 'dbesp_bab';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Obtener el parámetro de búsqueda
  $query = isset($_GET['q']) ? trim($_GET['q']) : '';

  if ($query === '') {
    echo json_encode(["error" => "No se proporcionó parámetro de búsqueda"]);
    exit;
  }

  // Buscar en la tabla tb_taxon
  $stmt = $pdo->prepare("SELECT * FROM tb_taxon WHERE scientificName LIKE :query LIMIT 1");
  $stmt->execute([":query" => $query]);
  $taxon = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($taxon) {
    echo json_encode(["source" => "local", "taxon" => $taxon]);
    exit;
  }

  // Si no se encuentra, consultar la API de GBIF
  $url = "https://api.gbif.org/v1/species/search?q=" . urlencode($query);
  $response = file_get_contents($url);
  $data = json_decode($response, true);

  if (!isset($data['results'][0])) {
    echo json_encode(["error" => "No se encontró el taxón en GBIF"]);
    exit;
  }

  $gbif_taxon = $data['results'][0];

  // Insertar en la base de datos
  $insert = $pdo->prepare("INSERT INTO tb_taxon (scientificName, canonicalName, rank, kingdom, phylum, class, orderName, family, genus, species, gbifID) VALUES (:scientificName, :canonicalName, :rank, :kingdom, :phylum, :class, :orderName, :family, :genus, :species, :gbifID)");

  $insert->execute([
    ":scientificName" => $gbif_taxon['scientificName'] ?? $query,
    ":canonicalName" => $gbif_taxon['canonicalName'] ?? null,
    ":rank" => $gbif_taxon['rank'] ?? null,
    ":kingdom" => $gbif_taxon['kingdom'] ?? null,
    ":phylum" => $gbif_taxon['phylum'] ?? null,
    ":class" => $gbif_taxon['class'] ?? null,
    ":orderName" => $gbif_taxon['order'] ?? null,
    ":family" => $gbif_taxon['family'] ?? null,
    ":genus" => $gbif_taxon['genus'] ?? null,
    ":species" => $gbif_taxon['species'] ?? null,
    ":gbifID" => $gbif_taxon['key'] ?? null
  ]);

  // Devolver el nuevo taxón
  echo json_encode(["source" => "gbif", "taxon" => $gbif_taxon]);

} catch (PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
