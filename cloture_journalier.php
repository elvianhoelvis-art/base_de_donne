<?php
require_once 'connexion.php';
session_start();

// Protection : seul un agent connecté peut clôturer
if(!isset($_SESSION['agent'])) exit("Accès refusé");

$date_jour = date('Y-m-d');
$agent = $_SESSION['agent'];

// 1. Calcul des flux de la journée
$stats = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN type_op = 'DEPOT' THEN montant ELSE 0 END) as total_depots,
        SUM(CASE WHEN type_op = 'RETRAIT' THEN montant ELSE 0 END) as total_retraits,
        SUM(commission) as total_commissions,
        COUNT(*) as nb_transactions
    FROM transactions 
    WHERE DATE(date_op) = ?
");
$stats->execute([$date_jour]);
$data = $stats->fetch();

$flux_net = $data['total_depots'] - $data['total_retraits'];

// 2. Génération du contenu HTML pour le PDF/Impression
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Clôture de Caisse - <?php echo $date_jour; ?></title>
    <style>
        body { font-family: 'Courier New', monospace; padding: 40px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #000; margin-bottom: 30px; }
        .section { margin-bottom: 20px; }
        .row { display: flex; justify-content: space-between; margin-bottom: 10px; border-bottom: 1px dashed #ccc; }
        .total { font-size: 1.4rem; font-weight: bold; margin-top: 20px; border-top: 2px solid #000; padding-top: 10px; }
        .footer { margin-top: 50px; font-size: 0.8rem; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 10px 20px; background: #000; color: #fff; cursor: pointer;">IMPRIMER LE RAPPORT PDF</button>
        <a href="index.php">Retour au système</a>
        <hr>
    </div>

    <div class="header">
        <h1>SGB QUANTUM - RAPPORT DE CLÔTURE</h1>
        <p>DATE : <?php echo date('d/m/Y H:i'); ?></p>
        <p>AGENT RESPONSABLE : <?php echo strtoupper($agent); ?></p>
    </div>

    <div class="section">
        <h3>1. RÉSUMÉ DES OPÉRATIONS</h3>
        <div class="row"><span>Nombre de transactions :</span> <span><?php echo $data['nb_transactions']; ?></span></div>
        <div class="row"><span>Total Dépôts (+) :</span> <span><?php echo number_format($data['total_depots'], 2); ?> $</span></div>
        <div class="row"><span>Total Retraits (-) :</span> <span><?php echo number_format($data['total_retraits'], 2); ?> $</span></div>
    </div>

    <div class="section">
        <h3>2. PERFORMANCE BANCAIRE</h3>
        <div class="row"><span>Commissions perçues (Profit) :</span> <span style="color: green;"><?php echo number_format($data['total_commissions'], 2); ?> $</span></div>
    </div>

    <div class="total">
        <span>SOLDE NET DE CAISSE :</span> 
        <span><?php echo number_format($flux_net, 2); ?> $</span>
    </div>

    <div class="footer">
        <p>Certifié conforme aux écritures du Grand Livre.</p>
        <br><br>
        <div style="display: flex; justify-content: space-around;">
            <div>Signature Agent<br>_________________</div>
            <div>Cachet de la Banque<br>_________________</div>
        </div>
    </div>
</body>
</html>