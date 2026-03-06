<?php
require_once 'connexion.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. CONNEXION AGENT
    if ($action == 'login') {
        $user = $_POST['username'];
        $pass = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM agents WHERE username = ? AND password = ?");
        $stmt->execute([$user, $pass]);
        $agent = $stmt->fetch();

        if ($agent) {
            $_SESSION['agent'] = $agent['nom_complet'];
            $_SESSION['role'] = $agent['role'];
            $_SESSION['user_id'] = $agent['username'];
            header("Location: index.php?pane=dash");
        } else {
            header("Location: index.php?msg=Identifiants incorrects");
        }
    }

    // 2. DÉCONNEXION
    if ($action == 'logout') {
        session_destroy();
        header("Location: index.php");
    }

    // 3. CRÉATION CLIENT (OUVERTURE COMPTE)
    if ($action == 'creer_client') {
        $nom = strtoupper($_POST['nom']);
        $prenom = $_POST['prenom'];
        $piece = $_POST['piece_id'];
        $type = $_POST['type_compte'];
        $num_compte = "ACC-" . rand(1000, 9999) . "-" . rand(10, 99);

        $stmt = $pdo->prepare("INSERT INTO clients (num_compte, nom, prenom, piece_id, type_compte, solde_actuel) VALUES (?, ?, ?, ?, ?, 0)");
        if ($stmt->execute([$num_compte, $nom, $prenom, $piece, $type])) {
            header("Location: index.php?pane=clients&msg=Compte créé : $num_compte");
        }
    }

    // 4. TRANSACTION CAISSE (DEPOT / RETRAIT) - LIGNE CRITIQUE CORRIGÉE
    if ($action == 'faire_transaction') {
        $num = $_POST['num_compte'];
        $type = $_POST['type_op'];
        $montant = floatval($_POST['montant']);
        $agent = $_SESSION['agent'] ?? 'Système';
        $comm = ($type == 'RETRAIT') ? ($montant * 0.01) : 0;
        $date = date('Y-m-d H:i:s');

        try {
            $pdo->beginTransaction();

            // Insertion transaction avec la colonne 'agent'
            $sql = "INSERT INTO transactions (num_compte, type_op, montant, commission, agent, date_op) VALUES (?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$num, $type, $montant, $comm, $agent, $date]);

            // Mise à jour Solde
            if ($type == 'DEPOT') {
                $pdo->prepare("UPDATE clients SET solde_actuel = solde_actuel + ? WHERE num_compte = ?")->execute([$montant, $num]);
            } else {
                $total = $montant + $comm;
                $pdo->prepare("UPDATE clients SET solde_actuel = solde_actuel - ? WHERE num_compte = ?")->execute([$total, $num]);
            }

            $pdo->commit();
            header("Location: index.php?pane=caisse&msg=Opération réussie");
        } catch (Exception $e) {
            $pdo->rollBack();
            die("Erreur : " . $e->getMessage());
        }
    }

    // 5. VIREMENT INTERNE
    if ($action == 'faire_virement') {
        $exp = $_POST['expediteur'];
        $ben = $_POST['beneficiaire'];
        $montant = floatval($_POST['montant_v']);
        $agent = $_SESSION['agent'] ?? 'Système';
        $date = date('Y-m-d H:i:s');

        try {
            $pdo->beginTransaction();
            // Débit expéditeur
            $pdo->prepare("UPDATE clients SET solde_actuel = solde_actuel - ? WHERE num_compte = ?")->execute([$montant, $exp]);
            // Crédit bénéficiaire
            $pdo->prepare("UPDATE clients SET solde_actuel = solde_actuel + ? WHERE num_compte = ?")->execute([$montant, $ben]);
            // Log transaction
            $msg_vir = "VIREMENT VERS $ben";
            $pdo->prepare("INSERT INTO transactions (num_compte, type_op, montant, commission, agent, date_op) VALUES (?, ?, ?, 0, ?, ?)")
                ->execute([$exp, $msg_vir, $montant, $agent, $date]);
            
            $pdo->commit();
            header("Location: index.php?pane=virements&msg=Virement effectué");
        } catch (Exception $e) { $pdo->rollBack(); die($e->getMessage()); }
    }

    // 6. ENREGISTRER DÉPENSE (POUR IMPRESSION DÉPENSES)
    if ($action == 'save_depense') {
        $motif = $_POST['motif'];
        $montant = $_POST['montant_depense'];
        $cat = $_POST['categorie'];
        $agent = $_SESSION['agent'] ?? 'Système';
        $date = date('Y-m-d');

        $stmt = $pdo->prepare("INSERT INTO depenses (motif, montant, categorie, agent, date_depense) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$motif, $montant, $cat, $agent, $date]);
        header("Location: index.php?pane=depenses&msg=Dépense enregistrée");
    }

    // 7. CRÉER AGENT (MATRICULE AUTOMATIQUE)
    if ($action == 'creer_agent') {
        $nom = $_POST['nom_complet'];
        $pass = $_POST['new_password'];
        $role = $_POST['role'];
        $matricule = "SGB-" . rand(100, 999);

        $stmt = $pdo->prepare("INSERT INTO agents (username, password, nom_complet, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$matricule, $pass, $nom, $role]);
        header("Location: index.php?pane=agents&msg=Agent créé. Matricule: $matricule");
    }

    // 8. CLÔTURE DE JOURNÉE
    if ($action == 'cloturer_journee') {
        $solde_reel = $_POST['solde_reel'];
        $agent = $_SESSION['agent'];
        $date = date('Y-m-d');

        $stmt = $pdo->prepare("INSERT INTO clotures (date_cloture, solde_physique, agent) VALUES (?, ?, ?)");
        $stmt->execute([$date, $solde_reel, $agent]);
        header("Location: index.php?pane=cloture&msg=Caisse clôturée avec succès");
    }

    // 9. RÉOUVERTURE (MANAGER UNIQUEMENT)
    if ($action == 'reouvrir_caisse') {
        $date = date('Y-m-d');
        $stmt = $pdo->prepare("DELETE FROM clotures WHERE date_cloture = ?");
        $stmt->execute([$date]);
        header("Location: index.php?pane=cloture&msg=Caisse réouverte");
    }
}
?>

if($action == 'payer_salaire'){
    $nom = $_POST['nom_agent'];
    $montant = $_POST['montant_p'];
    $motif = "PAIEMENT SALAIRE : " . $nom;
    
    $ins = $pdo->prepare("INSERT INTO depenses (motif, montant, categorie, agent, date_depense) VALUES (?, ?, 'SALAIRE', ?, NOW())");
    $ins->execute([$motif, $montant, $_SESSION['agent']]);
    header("Location: index.php?pane=agents");
}
if($action == 'delete_agent'){
    $id = $_GET['id'];
    $del = $pdo->prepare("DELETE FROM agents WHERE id = ?");
    $del->execute([$id]);
    header("Location: index.php?pane=agents");
}