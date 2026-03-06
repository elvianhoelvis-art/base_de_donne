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

// Paramètres de filtrage pour la comptabilité
$date_debut = $_GET['date_debut'] ?? date('Y-m-01');
$date_fin = $_GET['date_fin'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>SGB QUANTUM | SYSTÈME BANCAIRE COMPLET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #0f172a; --accent: #c5a059; --bg: #f1f5f9; }
        body { background: var(--bg); font-family: 'Segoe UI', sans-serif; display: flex; min-height: 100vh; margin: 0; }
        .sidebar { width: 260px; background: var(--primary); color: white; position: fixed; height: 100vh; z-index: 1000; }
        .nav-link-bank { color: #94a3b8; padding: 12px 20px; display: block; text-decoration: none; cursor: pointer; border-left: 4px solid transparent; transition: 0.3s; }
        .nav-link-bank:hover, .active-tab { background: rgba(255,255,255,0.05); color: var(--accent); border-left-color: var(--accent); }
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        .bank-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; border: 1px solid #e2e8f0; }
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
        <div class="p-2 text-center border-bottom border-secondary small text-muted"><?= $agent_name ?> (<?= $agent_role ?>)</div>
        <a class="nav-link-bank <?= !isset($_GET['pane']) || $_GET['pane']=='dash' ? 'active-tab' : '' ?>" onclick="showPane('dash', this)"><i class="fas fa-chart-line me-2"></i> Dashboard</a>
        <a class="nav-link-bank" onclick="showPane('clients', this)"><i class="fas fa-users me-2"></i> Clients</a>
        <a class="nav-link-bank" onclick="showPane('caisse', this)"><i class="fas fa-cash-register me-2"></i> Guichet Cash</a>
        <a class="nav-link-bank" onclick="showPane('virements', this)"><i class="fas fa-random me-2"></i> Virements</a>
        <a class="nav-link-bank <?= @$_GET['pane']=='compta' ? 'active-tab' : '' ?>" onclick="showPane('compta', this)"><i class="fas fa-book me-2"></i> Comptabilité</a>
        <a class="nav-link-bank" onclick="showPane('depenses', this)"><i class="fas fa-wallet me-2"></i> Dépenses</a>
        <a class="nav-link-bank" onclick="showPane('bordereaux', this)"><i class="fas fa-print me-2"></i> Bordereaux</a>
        <a class="nav-link-bank" onclick="showPane('agents', this)"><i class="fas fa-user-shield me-2"></i> Agents & RH</a>
        <a class="nav-link-bank" onclick="showPane('rapports', this)"><i class="fas fa-file-contract me-2"></i> Rapports</a>
        <a class="nav-link-bank text-warning" onclick="showPane('cloture', this)"><i class="fas fa-lock me-2"></i> Clôture</a>
        <form action="traitement.php" method="POST" class="p-3"><button name="action" value="logout" class="btn btn-outline-danger btn-sm w-100">Déconnexion</button></form>
    </div>

    <div class="main-content">
        
        <div id="dash" class="tab-pane <?= !isset($_GET['pane']) || $_GET['pane']=='dash' ? 'active-pane' : '' ?>">
            <h4 class="mb-4">Tableau de Bord Global</h4>
            <div class="row g-3">
                <div class="col-md-4"><div class="bank-card border-start border-primary border-4"><small class="text-muted fw-bold">SOLDE GLOBAL CLIENTS</small><div class="stat-val text-primary"><?= number_format($pdo->query("SELECT SUM(solde_actuel) FROM clients")->fetchColumn() ?: 0, 2) ?> $</div></div></div>
                <div class="col-md-4"><div class="bank-card border-start border-success border-4"><small class="text-muted fw-bold">TOTAL COMMISSIONS</small><div class="stat-val text-success"><?= number_format($pdo->query("SELECT SUM(commission) FROM transactions")->fetchColumn() ?: 0, 2) ?> $</div></div></div>
                <div class="col-md-4"><div class="bank-card border-start border-danger border-4"><small class="text-muted fw-bold">TOTAL DÉPENSES</small><div class="stat-val text-danger"><?= number_format($pdo->query("SELECT SUM(montant) FROM depenses")->fetchColumn() ?: 0, 2) ?> $</div></div></div>
            </div>
            <div class="bank-card mt-3">
                <h5>Dernières Transactions Système</h5>
                <table class="table table-sm mt-3">
                    <thead><tr><th>Date</th><th>Compte</th><th>Type</th><th>Montant</th><th>Agent</th></tr></thead>
                    <tbody>
                        <?php $logs = $pdo->query("SELECT * FROM transactions ORDER BY id DESC LIMIT 8")->fetchAll(); 
                        foreach($logs as $l) echo "<tr><td>{$l['date_op']}</td><td>{$l['num_compte']}</td><td>{$l['type_op']}</td><td>".number_format($l['montant'],2)."$</td><td>{$l['agent']}</td></tr>"; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="compta" class="tab-pane <?= @$_GET['pane']=='compta' ? 'active-pane' : '' ?>">
            <div class="bank-card no-print mb-3">
                <form method="GET" action="index.php" class="row g-2">
                    <input type="hidden" name="pane" value="compta">
                    <div class="col-md-4"><label class="small fw-bold">Du</label><input type="date" name="date_debut" class="form-control" value="<?=$date_debut?>"></div>
                    <div class="col-md-4"><label class="small fw-bold">Au</label><input type="date" name="date_fin" class="form-control" value="<?=$date_fin?>"></div>
                    <div class="col-md-4 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100">Filtrer le Journal</button></div>
                </form>
            </div>
            <div class="bank-card">
                <div class="d-flex justify-content-between mb-3"><h5>Journal Général de Caisse</h5><button onclick="printDiv('compta_print')" class="btn btn-sm btn-dark">Imprimer Journal</button></div>
                <div id="compta_print">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-dark text-center"><tr><th>Date</th><th>Opération / Compte</th><th>Entrée (+)</th><th>Sortie (-)</th><th>Balance</th></tr></thead>
                        <tbody>
                            <?php 
                            $d_s = $date_debut." 00:00:00"; $d_e = $date_fin." 23:59:59";
                            $rep = $pdo->prepare("SELECT SUM(CASE WHEN type_op='DEPOT' THEN montant ELSE 0 END) - SUM(CASE WHEN type_op='RETRAIT' THEN (montant+commission) ELSE 0 END) FROM transactions WHERE date_op < ?");
                            $rep->execute([$d_s]); $bal = $rep->fetchColumn() ?: 0;
                            ?>
                            <tr class="table-light"><td colspan="4" class="text-end fw-bold">REPORT PRÉCÉDENT :</td><td class="text-end fw-bold"><?=number_format($bal,2)?> $</td></tr>
                            <?php 
                            $txs = $pdo->prepare("SELECT * FROM transactions WHERE date_op BETWEEN ? AND ? ORDER BY date_op ASC");
                            $txs->execute([$d_s, $d_e]);
                            while($t = $txs->fetch()){
                                $in = ($t['type_op'] == 'DEPOT') ? $t['montant'] : 0;
                                $out = ($t['type_op'] == 'RETRAIT') ? ($t['montant'] + $t['commission']) : 0;
                                $bal += ($in - $out);
                                echo "<tr><td class='small'>{$t['date_op']}</td><td><b>{$t['type_op']}</b><br><small>{$t['num_compte']} | Agent: {$t['agent']}</small></td><td class='text-end text-success'>".($in>0?number_format($in,2):'-')."</td><td class='text-end text-danger'>".($out>0?number_format($out,2):'-')."</td><td class='text-end fw-bold'>".number_format($bal,2)." $</td></tr>";
                            } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="virements" class="tab-pane">
            <div class="bank-card">
                <h5>Effectuer un Virement</h5>
                <form action="traitement.php" method="POST" class="row g-2 mt-3">
                    <div class="col-md-3"><input type="text" name="expediteur" class="form-control" placeholder="Compte Source" required></div>
                    <div class="col-md-3"><input type="text" name="beneficiaire" class="form-control" placeholder="Compte Destinataire" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="montant_v" class="form-control" placeholder="Montant USD" required></div>
                    <div class="col-md-3"><button type="submit" name="action" value="faire_virement" class="btn btn-primary w-100">Transférer</button></div>
                </form>
                <div class="mt-4"><h6>Historique des Virements</h6>
                    <table class="table table-sm"><thead><tr><th>Date</th><th>Source</th><th>Type</th><th>Montant</th></tr></thead><tbody>
                        <?php $virs = $pdo->query("SELECT * FROM transactions WHERE type_op LIKE 'VIREMENT%' ORDER BY id DESC")->fetchAll();
                        foreach($virs as $v) echo "<tr><td>{$v['date_op']}</td><td>{$v['num_compte']}</td><td>{$v['type_op']}</td><td>".number_format($v['montant'],2)." $</td></tr>"; ?>
                    </tbody></table>
                </div>
            </div>
        </div>

        <div id="depenses" class="tab-pane">
            <div class="bank-card no-print">
                <h5>Nouvelle Dépense</h5>
                <form action="traitement.php" method="POST" class="row g-2">
                    <div class="col-md-5"><input type="text" name="motif" class="form-control" placeholder="Motif" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="montant_depense" class="form-control" placeholder="Montant USD" required></div>
                    <div class="col-md-2"><select name="categorie" class="form-select"><option>LOYER</option><option>SALAIRE</option><option>AUTRE</option></select></div>
                    <div class="col-md-2"><button type="submit" name="action" value="save_depense" class="btn btn-danger w-100">Enregistrer</button></div>
                </form>
            </div>
            <div class="bank-card mt-3">
                <div class="d-flex justify-content-between"><h5>Journal des Dépenses</h5><button onclick="printDiv('dep_print')" class="btn btn-sm btn-dark">Imprimer</button></div>
                <div id="dep_print">
                    <table class="table table-sm mt-3"><thead><tr><th>Date</th><th>Motif</th><th>Catégorie</th><th>Agent</th><th>Montant</th></tr></thead>
                    <tbody><?php $ds=$pdo->query("SELECT * FROM depenses ORDER BY id DESC")->fetchAll(); foreach($ds as $d) echo "<tr><td>{$d['date_depense']}</td><td>{$d['motif']}</td><td>{$d['categorie']}</td><td>{$d['agent']}</td><td class='text-danger'>- ".number_format($d['montant'],2)." $</td></tr>"; ?></tbody></table>
                </div>
            </div>
        </div>

        <div id="clients" class="tab-pane">
            <div class="row">
                <div class="col-md-4"><div class="bank-card"><h5>Nouveau Client</h5><form action="traitement.php" method="POST"><input type="text" name="nom" class="form-control mb-2" placeholder="Nom" required><input type="text" name="prenom" class="form-control mb-2" placeholder="Prénom"><select name="type_compte" class="form-select mb-3"><option>COURANT</option><option>EPARGNE</option></select><button type="submit" name="action" value="creer_client" class="btn btn-primary w-100">Ouvrir Compte</button></form></div></div>
                <div class="col-md-8"><div class="bank-card"><div class="d-flex justify-content-between"><h5>Clients Actifs</h5><button onclick="printDiv('cl_list')" class="btn btn-sm btn-dark">Imprimer Liste</button></div><div id="cl_list"><table class="table table-sm mt-2"><thead><tr><th>Compte</th><th>Nom Complet</th><th>Solde</th><th>Action</th></tr></thead><tbody>
                    <?php $cls=$pdo->query("SELECT * FROM clients")->fetchAll(); foreach($cls as $c) echo "<tr><td><code>{$c['num_compte']}</code></td><td>{$c['nom']} {$c['prenom']}</td><td>".number_format($c['solde_actuel'],2)."$</td><td><button onclick=\"loadReleve('{$c['num_compte']}')\" class='btn btn-sm btn-info text-white'>Relevé</button></td></tr>"; ?>
                </tbody></table></div></div></div>
            </div>
        </div>

        <div id="caisse" class="tab-pane">
            <div class="bank-card">
                <h5>Guichet d'Opérations</h5>
                <?php if($cloture_faite): ?> <h2 class="text-danger text-center p-5">CAISSE FERMÉE</h2>
                <?php else: ?>
                <form action="traitement.php" method="POST" class="row g-2 mt-3">
                    <div class="col-md-3"><input type="text" name="num_compte" class="form-control" placeholder="N° Compte Client" required></div>
                    <div class="col-md-3"><select name="type_op" class="form-select"><option value="DEPOT">VERSEMENT (DÉPÔT)</option><option value="RETRAIT">RETRAIT (1%)</option></select></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="montant" class="form-control" placeholder="Montant USD" required></div>
                    <div class="col-md-3"><button type="submit" name="action" value="faire_transaction" class="btn btn-success w-100">Valider</button></div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div id="agents" class="tab-pane">
            <div class="bank-card no-print">
                <h5>Ajouter Agent / Personnel</h5>
                <form action="traitement.php" method="POST" class="row g-2 mt-2">
                    <div class="col-md-3"><input type="text" name="nom_complet" class="form-control" placeholder="Nom Complet" required></div>
                    <div class="col-md-2"><input type="number" step="0.01" name="salaire" class="form-control" placeholder="Salaire Mensuel" required></div>
                    <div class="col-md-3"><input type="text" name="new_password" class="form-control" placeholder="Code secret"></div>
                    <div class="col-md-2"><select name="role" class="form-select"><option>CAISSIER</option><option>GERANT</option><option>CHEF DE LA BANQUE</option></select></div>
                    <div class="col-md-2"><button type="submit" name="action" value="creer_agent" class="btn btn-dark w-100">Créer</button></div>
                </form>
            </div>
            <div class="bank-card mt-3">
                <h5>Liste du Personnel & Salaires</h5>
                <table class="table table-bordered mt-2 align-middle">
                    <thead><tr><th>Matricule</th><th>Nom</th><th>Salaire</th><th>Dernier Paiement</th><th class="text-center">Actions</th></tr></thead>
                    <tbody>
                        <?php $ags=$pdo->query("SELECT * FROM agents")->fetchAll(); 
                        foreach($ags as $a): 
                            $last_p = $pdo->prepare("SELECT date_depense FROM depenses WHERE motif LIKE ? ORDER BY id DESC LIMIT 1");
                            $last_p->execute(["PAIEMENT SALAIRE : ".$a['nom_complet']]);
                            $dp = $last_p->fetchColumn() ?: '---';
                        ?>
                        <tr>
                            <td><code><?= $a['username'] ?></code></td>
                            <td><?= $a['nom_complet'] ?></td>
                            <td><?= number_format($a['salaire'] ?? 0, 2) ?> $</td>
                            <td class="small"><?= $dp ?></td>
                            <td class="text-center">
                                <form action="traitement.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="nom_agent" value="<?= $a['nom_complet'] ?>">
                                    <input type="hidden" name="montant_p" value="<?= $a['salaire'] ?>">
                                    <button type="submit" name="action" value="payer_salaire" class="btn btn-sm btn-success" title="Payer"><i class="fas fa-check"></i></button>
                                </form>
                                <a href="traitement.php?action=delete_agent&id=<?= $a['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cet agent ?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="rapports" class="tab-pane">
            <div class="bank-card">
                <div class="d-flex justify-content-between"><h5>Rapports d'Activité</h5><button onclick="printDiv('rap_dis')" class="btn btn-sm btn-dark">Imprimer</button></div>
                <div class="row g-2 my-3 no-print">
                    <div class="col"><button onclick="loadRapport('JOUR')" class="btn btn-outline-dark btn-sm w-100">Journalier</button></div>
                    <div class="col"><button onclick="loadRapport('SEMAINE')" class="btn btn-outline-dark btn-sm w-100">Hebdo</button></div>
                    <div class="col"><button onclick="loadRapport('MOIS')" class="btn btn-outline-dark btn-sm w-100">Mensuel</button></div>
                    <div class="col"><button onclick="loadRapport('SEMESTRE')" class="btn btn-outline-dark btn-sm w-100">Semestre</button></div>
                    <div class="col"><button onclick="loadRapport('ANNEE')" class="btn btn-outline-dark btn-sm w-100">Annuel</button></div>
                </div>
                <div id="rap_dis" class="p-4 border rounded bg-white text-center">Sélectionnez une période.</div>
            </div>
        </div>

        <div id="bordereaux" class="tab-pane">
            <div class="bank-card text-center py-5">
                <h5>Impressions Vierges</h5><hr>
                <button onclick="printVierge('VERSEMENT')" class="btn btn-outline-success btn-lg m-2">BORDEREAU VERSEMENT</button>
                <button onclick="printVierge('RETRAIT')" class="btn btn-outline-danger btn-lg m-2">BORDEREAU RETRAIT</button>
            </div>
        </div>

        <div id="cloture" class="tab-pane">
            <div class="bank-card text-center py-5">
                <?php if($cloture_faite): ?> <h2 class="text-danger">SESSION CLÔTURÉE</h2><form action="traitement.php" method="POST"><button name="action" value="reouvrir_caisse" class="btn btn-success mt-3">RÉOUVRIR (MANAGER)</button></form>
                <?php else: ?>
                    <form action="traitement.php" method="POST" class="col-md-4 mx-auto"><label>Argent Physique en Caisse (USD)</label><input type="number" step="0.01" name="solde_reel" class="form-control mb-3" required><button name="action" value="cloturer_journee" class="btn btn-warning w-100">VALIDER LA CLÔTURE</button></form>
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

        function printDiv(id) {
            let content = document.getElementById(id).innerHTML;
            let win = window.open('', '', 'height=800,width=1000');
            win.document.write('<html><head><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">');
            win.document.write('<style>body{padding:40px;} .head-p{text-align:center; border-bottom:2px solid #000; margin-bottom:20px;}</style></head><body>');
            win.document.write('<div class="head-p"><h2>SGB QUANTUM</h2><p>RÉPUBLIQUE DÉMOCRATIQUE DU CONGO</p></div>');
            win.document.write(content);
            win.document.write('</body></html>');
            win.document.close();
            setTimeout(() => { win.print(); win.close(); }, 700);
        }

        function printVierge(t) {
            let w = window.open();
            w.document.write('<div style="border:2px solid #000; padding:30px; font-family:Arial;"><h2>SGB QUANTUM</h2><h3>BORDEREAU DE '+t+'</h3><br>Date:................... Compte:...................<br>Client:................................................<br>Montant:.................... USD<br><br><br>Signature:</div>');
            setTimeout(() => { w.print(); w.close(); }, 500);
        }

        function loadRapport(p) { $.post('get_rapport_ajax.php', {periode: p}, function(data) { $('#rap_dis').html(data); }); }
        function loadReleve(n) { 
            $.post('get_releve_ajax.php', {num_compte: n}, function(d) { 
                let w=window.open(); w.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><div class="p-5"><h3>SGB QUANTUM - RELEVÉ DE COMPTE</h3><hr>'+d+'</div>'); 
                setTimeout(() => { w.print(); }, 700);
            }); 
        }
    </script>
<?php endif; ?>
</body>
</html>