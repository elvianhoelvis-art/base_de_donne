<?php
require_once 'connexion.php';
$search = "%" . ($_POST['query'] ?? '') . "%";
$stmt = $pdo->prepare("SELECT * FROM clients WHERE nom LIKE ? OR num_compte LIKE ? LIMIT 15");
$stmt->execute([$search, $search]);
foreach($stmt->fetchAll() as $cl) {
    $st = "st-".$cl['statut'];
    echo "<tr><td><code>{$cl['num_compte']}</code></td><td><b>{$cl['nom']}</b> {$cl['prenom']}</td><td>{$cl['date_expiration_id']}</td><td class='fw-bold text-primary'>".number_format($cl['solde_actuel'], 2)." $</td><td><span class='$st'>{$cl['statut']}</span></td><td>...</td></tr>";
}