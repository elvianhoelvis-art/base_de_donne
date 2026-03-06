<?php 
require_once 'connexion.php'; 
session_start();

// --- SÉCURITÉ ET SESSION ---
$is_logged = isset($_SESSION['agent']);
$agent_name = $_SESSION['agent'] ?? '';
$agent_role = $_SESSION['role'] ?? 'AGENT'; 

$today = date('Y-m-d');
$cloture_faite = false;

if($is_logged){
    $check = $pdo->prepare("SELECT COUNT(*) FROM clotures WHERE date_cloture = ?");
    $check->execute([$today]);
    $cloture_faite = ($check->fetchColumn() > 0);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>SGB QUANTUM | SYSTÈME BANCAIRE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #0f172a; --accent: #c5a059; --bg: #f1f5f9; }
        body { background: var(--bg); font-family: 'Segoe UI', sans-serif; display: flex; min-height: 100vh; margin: 0; }
        .sidebar { width: 260px; background: var(--primary); color: white; position: fixed; height: 100vh; z-index: 1000; }
        .nav-link-bank { color: #94a3b8; padding: 12px 20px; display: block; text-decoration: none; cursor: pointer; border-left: 4px solid transparent; transition: 0.3s; }
        .nav-link-bank:hover, .active-tab { background: rgba(255,255,255,0.05); color: var(--accent); border-left-color: var(--accent); }
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        .bank-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; border: 1px solid #e2e8f0; position: relative; }
        .tab-pane { display: none; }
        .active-pane { display: block !important; }
        .logo-box { font-size: 24px; font-weight: bold; text-align: center; padding: 20px; border-bottom: 1px solid #334155; }
        .logo-box span { color: var(--accent); }
        .stat-val { font-size: 1.8rem; font-weight: bold; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>

<?php if (!$is_logged): ?>
    <div class="d-flex align-items-center justify-content-center w-100 bg-dark" style="height:100vh;">
        <div class="bank-card" style="width: 350px;">
            <div class="logo-box text-dark"><span>SGB</span> QUANTUM</div>
            <form action="traitement.php" method="POST" class="mt-4">
                <input type="text" name="username" class="form-control mb-2" placeholder="Matricule Agent" required>
                <input type="password" name="password" class="form-control mb-3" placeholder="Code secret" required>
                <button type="submit" name="action" value="login" class="btn btn-primary w-100">ACCÉDER AU SYSTÈME</button>
            </form>
        </div>
    </div>
<?php else: ?>

    <div class="sidebar no-print">
        <div class="logo-box"><span>SGB</span> QUANTUM</div>
        <div class="p-3 text-center border-bottom border-secondary small text-muted"><?= $agent_name ?> (<?= $agent_role ?>)</div>
        <a class="nav-link-bank active-tab" onclick="showPane('dash', this)"><i class="fas fa-chart-line me-2"></i> Dashboard</a>
        <a class="nav-link-bank" onclick="showPane('clients', this)"><i class="fas fa-users me-2"></i> Clients</a>
        <a class="nav-link-bank" onclick="showPane('caisse', this)"><i class="fas fa-cash-register me-2"></i> Guichet Cash</a>
        <a class="nav-link-bank" onclick="showPane('virements', this)"><i class="fas fa-random me-2"></i> Virements</a>
        <a class="nav-link-bank" onclick="showPane('compta', this)"><i class="fas fa-book me-2"></i> Comptabilité</a>
        <a class="nav-link-bank" onclick="showPane('depenses', this)"><i class="fas fa-wallet me-2"></i> Dépenses</a>
        <a class="nav-link-bank" onclick="showPane('bordereaux', this)"><i class="fas fa-print me-2"></i> Bordereaux</a>
        <a class="nav-link-bank" onclick="showPane('agents', this)"><i class="fas fa-user-shield me-2"></i> Agents & RH</a>
        <a class="nav-link-bank" onclick="showPane('rapports', this)"><i class="fas fa-file-contract me-2"></i> Rapports</a>
        <a class="nav-link-bank text-warning" onclick="showPane('cloture', this)"><i class="fas fa-lock me-2"></i> Clôture</a>
        <form action="traitement.php" method="POST" class="p-3"><button name="action" value="logout" class="btn btn-outline-danger btn-sm w-100">Déconnexion</button></form>
    </div>

    <div class="main-content">
        
        <div id="dash" class="tab-pane active-pane">
            <h4 class="mb-4">Tableau de Bord Global</h4>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="bank-card border-start border-primary border-4">
                        <small class="text-muted fw-bold">SOLDE TOTAL CLIENTS</small>
                        <div class="stat-val text-primary"><?= number_format($pdo->query("SELECT SUM(solde_actuel) FROM clients")->fetchColumn() ?: 0, 2) ?> $</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bank-card border-start border-success border-4">
                        <small class="text-muted fw-bold">COMMISSIONS (NET)</small>
                        <div class="stat-val text-success"><?= number_format($pdo->query("SELECT SUM(commission) FROM transactions")->fetchColumn() ?: 0, 2) ?> $</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bank-card border-start border-danger border-4">
                        <small class="text-muted fw-bold">TOTAL DÉPENSES</small>
                        <div class="stat-val text-danger"><?= number_format($pdo->query("SELECT SUM(montant) FROM depenses")->fetchColumn() ?: 0, 2) ?> $</div>
                    </div>
                </div>
            </div>
            <div class="bank-card mt-3">
                <h5>Activités Récentes</h5>
                <table class="table table-sm">
                    <thead><tr><th>Date</th><th>Compte</th><th>Type</th><th>Montant</th><th>Agent</th></tr></thead>
                    <tbody>
                        <?php 
                        $logs = $pdo->query("SELECT * FROM transactions ORDER BY id DESC LIMIT 8")->fetchAll(); 
                        foreach($logs as $l): ?>
                        <tr>
                            <td><?=$l['date_op']?></td>
                            <td><?=$l['num_compte']?></td>
                            <td><?=$l['type_op']?></td>
                            <td><?=number_format($l['montant'], 2)?> $</td>
                            <td><?= isset($l['agent']) ? $l['agent'] : 'Système' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="clients" class="tab-pane">
            <div class="row">
                <div class="col-md-4"><div class="bank-card"><h5>Ouvrir Compte</h5>
                    <form action="traitement.php" method="POST">
                        <input type="text" name="nom" class="form-control mb-2" placeholder="Nom" required>
                        <input type="text" name="prenom" class="form-control mb-2" placeholder="Prénom">
                        <input type="text" name="piece_id" class="form-control mb-2" placeholder="N° Pièce">
                        <select name="type_compte" class="form-select mb-3"><option>COURANT</option><option>EPARGNE</option></select>
                        <button type="submit" name="action" value="creer_client" class="btn btn-primary w-100">CRÉER COMPTE</button>
                    </form>
                </div></div>
                <div class="col-md-8"><div class="bank-card">
                    <div class="d-flex justify-content-between"><h5>Liste Clients</h5><button onclick="printDiv('clients_list')" class="btn btn-sm btn-dark">Imprimer Liste</button></div>
                    <div id="clients_list">
                        <table class="table table-sm mt-3"><thead><tr><th>Compte</th><th>Nom</th><th>Type</th><th>Solde</th><th>Action</th></tr></thead>
                        <tbody><?php $cls=$pdo->query("SELECT * FROM clients ORDER BY id DESC")->fetchAll(); foreach($cls as $cl): ?><tr><td><code><?=$cl['num_compte']?></code></td><td><?=$cl['nom'].' '.$cl['prenom']?></td><td><?=$cl['type_compte']?></td><td><?=number_format($cl['solde_actuel'],2)?>$</td><td><button onclick="loadReleve('<?=$cl['num_compte']?>')" class="btn btn-sm btn-info text-white">Relevé</button></td></tr><?php endforeach; ?></tbody></table>
                    </div>
                </div></div>
            </div>
        </div>

        <div id="caisse" class="tab-pane">
            <div class="bank-card">
                <h5>Opérations de Guichet</h5>
                <?php if($cloture_faite): ?> <h3 class="text-danger text-center py-4">CAISSE CLÔTURÉE</h3>
                <?php else: ?>
                <form action="traitement.php" method="POST" class="row g-2 mt-3">
                    <div class="col-md-3"><input type="text" name="num_compte" class="form-control" placeholder="Compte Client" required></div>
                    <div class="col-md-3"><select name="type_op" class="form-select"><option value="DEPOT">VERSEMENT</option><option value="RETRAIT">RETRAIT (1%)</option></select></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="montant" class="form-control" placeholder="Montant USD" required></div>
                    <div class="col-md-3"><button type="submit" name="action" value="faire_transaction" class="btn btn-success w-100">VALIDER</button></div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div id="virements" class="tab-pane">
            <div class="bank-card">
                <h5>Virement Interne</h5>
                <form action="traitement.php" method="POST" class="row g-3 mb-4">
                    <div class="col-md-3"><input type="text" name="expediteur" class="form-control" placeholder="Source" required></div>
                    <div class="col-md-3"><input type="text" name="beneficiaire" class="form-control" placeholder="Destinataire" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="montant_v" class="form-control" placeholder="Montant" required></div>
                    <div class="col-md-3"><button type="submit" name="action" value="faire_virement" class="btn btn-primary w-100">TRANSFERER</button></div>
                </form>
                <div class="d-flex justify-content-between border-top pt-3">
                    <h6>Historique des Virements</h6>
                    <button onclick="printDiv('virement_print')" class="btn btn-sm btn-dark"><i class="fas fa-print"></i> Imprimer Virements</button>
                </div>
                <div id="virement_print" class="mt-2">
                    <table class="table table-sm">
                        <thead><tr><th>Date</th><th>Source</th><th>Destinataire</th><th>Montant</th></tr></thead>
                        <tbody>
                            <?php $virs = $pdo->query("SELECT * FROM transactions WHERE type_op LIKE 'VIREMENT%' ORDER BY id DESC")->fetchAll(); 
                            foreach($virs as $v) echo "<tr><td>{$v['date_op']}</td><td>{$v['num_compte']}</td><td>{$v['type_op']}</td><td>{$v['montant']}$</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="compta" class="tab-pane">
            <div class="bank-card">
                <div class="d-flex justify-content-between"><h5>Journal Général</h5><button onclick="printDiv('compta_print')" class="btn btn-sm btn-dark">Imprimer Journal</button></div>
                <div id="compta_print">
                    <table class="table table-bordered mt-3"><thead><tr class="table-dark"><th>Date</th><th>Opération</th><th>Montant</th></tr></thead>
                    <tbody><?php $txs=$pdo->query("SELECT * FROM transactions ORDER BY id DESC LIMIT 50")->fetchAll(); foreach($txs as $t) echo "<tr><td>{$t['date_op']}</td><td>{$t['type_op']} ({$t['num_compte']})</td><td>{$t['montant']} $</td></tr>"; ?></tbody></table>
                </div>
            </div>
        </div>

        <div id="depenses" class="tab-pane">
            <div class="bank-card no-print">
                <h5>Nouvelle Dépense</h5>
                <form action="traitement.php" method="POST" class="row g-2">
                    <div class="col-md-5"><input type="text" name="motif" class="form-control" placeholder="Motif" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="montant_depense" class="form-control" placeholder="Montant" required></div>
                    <div class="col-md-4"><button type="submit" name="action" value="save_depense" class="btn btn-danger w-100">ENREGISTRER</button></div>
                </form>
            </div>
            <div class="bank-card">
                <div class="d-flex justify-content-between"><h5>Historique Dépenses</h5><button onclick="printDiv('dep_print')" class="btn btn-sm btn-dark">Imprimer Dépenses</button></div>
                <div id="dep_print">
                    <table class="table table-sm mt-2"><thead><tr><th>Date</th><th>Motif</th><th>Agent</th><th>Montant</th></tr></thead>
                    <tbody><?php $ds=$pdo->query("SELECT * FROM depenses ORDER BY id DESC")->fetchAll(); foreach($ds as $d) echo "<tr><td>{$d['date_depense']}</td><td>{$d['motif']}</td><td>{$d['agent']}</td><td class='text-danger'>- {$d['montant']}$</td></tr>"; ?></tbody></table>
                </div>
            </div>
        </div>

        <div id="bordereaux" class="tab-pane">
            <div class="bank-card text-center py-5">
                <h5>Bordereaux de Guichet</h5><hr>
                <button onclick="printVierge('VERSEMENT')" class="btn btn-outline-success btn-lg m-2">BORDEREAU VERSEMENT</button>
                <button onclick="printVierge('RETRAIT')" class="btn btn-outline-danger btn-lg m-2">BORDEREAU RETRAIT</button>
            </div>
        </div>

        <div id="agents" class="tab-pane">
            <div class="bank-card no-print">
                <h5>Ajouter Agent</h5>
                <form action="traitement.php" method="POST" class="row g-2 mt-3">
                    <div class="col-md-4"><input type="text" name="nom_complet" class="form-control" placeholder="Nom Complet" required></div>
                    <div class="col-md-4"><input type="text" name="new_password" class="form-control" placeholder="Code secret" required></div>
                    <div class="col-md-4"><select name="role" class="form-select"><option>CAISSIER</option><option>GERANT</option></select></div>
                    <button type="submit" name="action" value="creer_agent" class="btn btn-dark mt-2 w-100">CRÉER AGENT</button>
                </form>
            </div>
            <div class="bank-card">
                <div class="d-flex justify-content-between"><h5>Liste des Agents</h5><button onclick="printDiv('agent_print')" class="btn btn-sm btn-dark">Imprimer Agents</button></div>
                <div id="agent_print">
                    <table class="table table-bordered text-center mt-2"><thead><tr><th>Matricule</th><th>Nom</th><th>Fonction</th></tr></thead>
                    <tbody><?php $ags=$pdo->query("SELECT * FROM agents")->fetchAll(); foreach($ags as $a) echo "<tr><td><code>{$a['username']}</code></td><td>{$a['nom_complet']}</td><td>{$a['role']}</td></tr>"; ?></tbody></table>
                </div>
            </div>
        </div>

        <div id="rapports" class="tab-pane">
            <div class="bank-card">
                <div class="d-flex justify-content-between">
                    <h5>Rapports Financiers</h5>
                    <button onclick="printDiv('rapport_display')" class="btn btn-sm btn-dark no-print">Imprimer Rapport</button>
                </div>
                <div class="d-flex gap-2 mb-4 mt-3">
                    <button onclick="loadRapport('JOUR')" class="btn btn-outline-dark btn-sm">JOUR</button>
                    <button onclick="loadRapport('MOIS')" class="btn btn-outline-dark btn-sm">MOIS</button>
                    <button onclick="loadRapport('ANNEE')" class="btn btn-outline-dark btn-sm">ANNÉE</button>
                </div>
                <div id="rapport_display" class="p-3 border rounded bg-white">
                    <p class="text-center">Sélectionnez une période.</p>
                </div>
            </div>
        </div>

        <div id="cloture" class="tab-pane">
            <div class="bank-card text-center py-5">
                <?php if($cloture_faite): ?> <h2 class="text-danger">CAISSE FERMÉE</h2>
                <?php else: ?>
                    <form action="traitement.php" method="POST" class="col-md-4 mx-auto">
                        <label>Cash Physique (USD)</label>
                        <input type="number" step="0.01" name="solde_reel" class="form-control mb-3 text-center" required>
                        <button name="action" value="cloturer_journee" class="btn btn-warning w-100">FERMER LA CAISSE</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function showPane(id, btn) { 
            $('.tab-pane').removeClass('active-pane'); $('#'+id).addClass('active-pane'); 
            $('.nav-link-bank').removeClass('active-tab'); if(btn) $(btn).addClass('active-tab'); 
        }

        // --- FONCTION IMPRESSION ---
        function printDiv(id) {
            let content = document.getElementById(id).innerHTML;
            let win = window.open('', '', 'height=700,width=900');
            win.document.write('<html><head><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">');
            win.document.write('<style>body{padding:40px;} .head-p{text-align:center; border-bottom:2px solid #000; margin-bottom:20px;}</style></head><body>');
            win.document.write('<div class="head-p"><h2>SGB QUANTUM</h2><p>RDC - Document Officiel</p></div>');
            win.document.write(content);
            win.document.write('</body></html>');
            win.document.close();
            setTimeout(() => { win.print(); win.close(); }, 500);
        }

        function printVierge(t) {
            let w = window.open();
            w.document.write('<h2>SGB QUANTUM - BORDEREAU DE '+t+'</h2><br>Date:................... Compte:...................<br>Nom:.......................................<br>Montant:.................... USD<br><br>Signature:');
            setTimeout(() => { w.print(); w.close(); }, 500);
        }

        function loadRapport(p) { $.post('get_rapport_ajax.php', {periode: p}, function(data) { $('#rapport_display').html(data); }); }
        function loadReleve(n) { 
            $.post('get_releve_ajax.php', {num_compte: n}, function(d) { 
                let w=window.open(); w.document.write('<h3>SGB QUANTUM - RELEVE</h3><hr>'+d); 
                setTimeout(() => { w.print(); }, 500);
            }); 
        }
    </script>

<?php endif; ?>
</body>
</html>