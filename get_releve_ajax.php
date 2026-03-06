<?php
require_once 'connexion.php';

if(isset($_POST['num_compte'])) {
    $num = $_POST['num_compte'];
    
    // Infos client
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE num_compte = ?");
    $stmt->execute([$num]);
    $cl = $stmt->fetch();

    if($cl) {
        echo "<div class='mb-4'>
                <h5>Nom : <b>{$cl['nom']} {$cl['prenom']}</b></h5>
                <h5>Compte : <code>{$cl['num_compte']}</code> | Type : {$cl['type_compte']}</h5>
                <h4 class='text-primary'>Solde Actuel : " . number_format($cl['solde_actuel'], 2) . " $</h4>
              </div>";

        echo "<table class='table table-bordered table-striped'>
                <thead class='table-dark'>
                    <tr><th>Date</th><th>Opération</th><th>Débit (-)</th><th>Crédit (+)</th><th>Agent</th></tr>
                </thead>
                <tbody>";
        
        $txs = $pdo->prepare("SELECT * FROM transactions WHERE num_compte = ? ORDER BY id DESC");
        $txs->execute([$num]);
        
        while($t = $txs->fetch()) {
            $debit = ($t['type_op'] == 'RETRAIT') ? number_format($t['montant'] + $t['commission'], 2)." $" : "-";
            $credit = ($t['type_op'] == 'DEPOT') ? number_format($t['montant'], 2)." $" : "-";
            
            echo "<tr>
                    <td>{$t['date_op']}</td>
                    <td>{$t['type_op']}</td>
                    <td class='text-danger'>$debit</td>
                    <td class='text-success'>$credit</td>
                    <td>{$t['agent']}</td>
                  </tr>";
        }
        echo "</tbody></table>";
    } else {
        echo "Client introuvable.";
    }
}
?>