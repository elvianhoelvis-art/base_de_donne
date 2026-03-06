<?php
require_once 'connexion.php';

if(isset($_POST['periode'])) {
    $p = $_POST['periode'];
    $condition = "1=1";

    switch($p) {
        case 'JOUR': $condition = "DATE(date_op) = CURDATE()"; $label = "Aujourd'hui"; break;
        case 'SEMAINE': $condition = "WEEK(date_op) = WEEK(CURDATE()) AND YEAR(date_op) = YEAR(CURDATE())"; $label = "Cette Semaine"; break;
        case 'MOIS': $condition = "MONTH(date_op) = MONTH(CURDATE()) AND YEAR(date_op) = YEAR(CURDATE())"; $label = "Ce Mois"; break;
        case 'ANNEE': $condition = "YEAR(date_op) = YEAR(CURDATE())"; $label = "Cette Année"; break;
    }

    // Calculs
    $depots = $pdo->query("SELECT SUM(montant) FROM transactions WHERE type_op='DEPOT' AND $condition")->fetchColumn() ?: 0;
    $retraits = $pdo->query("SELECT SUM(montant) FROM transactions WHERE type_op='RETRAIT' AND $condition")->fetchColumn() ?: 0;
    $comms = $pdo->query("SELECT SUM(commission) FROM transactions WHERE $condition")->fetchColumn() ?: 0;
    
    // Dépenses (ajustement de la condition pour la table depenses)
    $cond_dep = str_replace('date_op', 'date_depense', $condition);
    $depenses = $pdo->query("SELECT SUM(montant) FROM depenses WHERE $cond_dep")->fetchColumn() ?: 0;

    $benefice_net = $comms - $depenses;

    echo "<h4 class='text-center mb-4'>BILAN FINANCIER : $label</h4>";
    echo "<div class='row text-center'>";
    
    echo "<div class='col-md-3'><div class='p-3 border rounded'><h6>Total Flux Entrant</h6><h4 class='text-success'>".number_format($depots,2)." $</h4></div></div>";
    echo "<div class='col-md-3'><div class='p-3 border rounded'><h6>Total Flux Sortant</h6><h4 class='text-danger'>".number_format($retraits,2)." $</h4></div></div>";
    echo "<div class='col-md-3'><div class='p-3 border rounded'><h6>Commissions Brutes</h6><h4 class='text-primary'>".number_format($comms,2)." $</h4></div></div>";
    echo "<div class='col-md-3'><div class='p-3 border rounded'><h6>Dépenses Focus</h6><h4 class='text-warning'>".number_format($depenses,2)." $</h4></div></div>";
    
    echo "</div>";
    
    $color = ($benefice_net >= 0) ? "success" : "danger";
    echo "<div class='mt-4 p-4 bg-$color text-white rounded text-center'>
            <h3>RÉSULTAT NET (Commissions - Dépenses) : " . number_format($benefice_net, 2) . " $</h3>
          </div>";
}
?>