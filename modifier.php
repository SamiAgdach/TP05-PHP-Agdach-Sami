<?php
$titre = 'Modifier un étudiant';
require_once __DIR__ . '/config/connexion.php';

$pdo = getConnexion();

$donnees = ['cne' => '', 'nom' => '', 'prenom' => '', 'email' => '', 'filiere' => '', 'date_naissance' => ''];
$erreurs = [];

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$id) {
        $erreurs['global'] = 'Identifiant manquant ou invalide.';
    } else {
        foreach ($donnees as $champ => $v) {
            $donnees[$champ] = trim($_POST[$champ] ?? '');
        }
        $donnees['cne'] = strtoupper($donnees['cne']);

        if (!preg_match('/^[A-Z0-9]{6,20}$/', $donnees['cne'])) {
            $erreurs['cne'] = 'Le CNE doit contenir 6 à 20 lettres majuscules ou chiffres.';
        }
        if ($donnees['nom'] === '' || mb_strlen($donnees['nom']) > 50) {
            $erreurs['nom'] = 'Le nom est obligatoire (50 caractères max).';
        }
        if ($donnees['prenom'] === '' || mb_strlen($donnees['prenom']) > 50) {
            $erreurs['prenom'] = 'Le prénom est obligatoire (50 caractères max).';
        }
        if (!filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "L'adresse e-mail n'est pas valide.";
        }
        if (!in_array($donnees['filiere'], FILIERES, true)) {
            $erreurs['filiere'] = 'Veuillez choisir une filière dans la liste.';
        }
        if ($donnees['date_naissance'] !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $donnees['date_naissance']);
            if (!$d || $d->format('Y-m-d') !== $donnees['date_naissance']) {
                $erreurs['date_naissance'] = 'Date de naissance invalide.';
            }
        }

        if (empty($erreurs)) {
            $sql = 'UPDATE etudiants
                    SET cne = :cne, nom = :nom, prenom = :prenom, email = :email,
                        filiere = :filiere, date_naissance = :date_naissance
                    WHERE id = :id';

            try {
                $stmt = $pdo->prepare($sql);

                $stmt->bindValue(':cne',     $donnees['cne']);
                $stmt->bindValue(':nom',     $donnees['nom']);
                $stmt->bindValue(':prenom',  $donnees['prenom']);
                $stmt->bindValue(':email',   $donnees['email']);
                $stmt->bindValue(':filiere', $donnees['filiere']);

                if ($donnees['date_naissance'] === '') {
                    $stmt->bindValue(':date_naissance', null, PDO::PARAM_NULL);
                } else {
                    $stmt->bindValue(':date_naissance', $donnees['date_naissance']);
                }

                $stmt->bindValue(':id', $id, PDO::PARAM_INT);

                $stmt->execute();

                header('Location: liste.php?modifie=1');
                exit;

            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1062) {
                    $erreurs['global'] = 'Un autre étudiant utilise déjà ce CNE ou cet e-mail.';
                } else {
                    $erreurs['global'] = 'Erreur SQL [' . $e->getCode() . '] : ' . $e->getMessage();
                }
            }
        }
    }
} elseif ($id) {
    $stmt = $pdo->prepare('SELECT cne, nom, prenom, email, filiere, date_naissance
                           FROM etudiants
                           WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $ligne = $stmt->fetch();

    if ($ligne === false) {
        $erreurs['global'] = "Aucun étudiant avec l'identifiant n° " . (int) $id . '.';
        $id = null;
    } else {
        $donnees = $ligne;
    }
} else {
    $erreurs['global'] = 'Aucun identifiant fourni : ouvrez cette page depuis la liste.';
}

require __DIR__ . '/includes/header.php';
?>
<h1>Modifier un étudiant</h1>

<?php if (!empty($erreurs)): ?>
    <div class="alerte alerte-erreur">
        <strong>Le formulaire contient des erreurs :</strong>
        <ul>
            <?php foreach ($erreurs as $msg): ?>
                <li><?= e($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($id): ?>
<div class="carte">
    <form method="post" action="modifier.php" novalidate>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="grille">
            <div class="champ">
                <label for="cne">CNE <span class="obligatoire">*</span></label>
                <input type="text" id="cne" name="cne" maxlength="20" value="<?= e($donnees['cne']) ?>" placeholder="ex : R130456789">
                <?php if (isset($erreurs['cne'])): ?><div class="erreur-champ"><?= e($erreurs['cne']) ?></div><?php endif; ?>
            </div>
            <div class="champ">
                <label for="email">E-mail <span class="obligatoire">*</span></label>
                <input type="email" id="email" name="email" maxlength="100" value="<?= e($donnees['email']) ?>" placeholder="prenom.nom@etu.uca.ma">
                <?php if (isset($erreurs['email'])): ?><div class="erreur-champ"><?= e($erreurs['email']) ?></div><?php endif; ?>
            </div>
            <div class="champ">
                <label for="nom">Nom <span class="obligatoire">*</span></label>
                <input type="text" id="nom" name="nom" maxlength="50" value="<?= e($donnees['nom']) ?>">
                <?php if (isset($erreurs['nom'])): ?><div class="erreur-champ"><?= e($erreurs['nom']) ?></div><?php endif; ?>
            </div>
            <div class="champ">
                <label for="prenom">Prénom <span class="obligatoire">*</span></label>
                <input type="text" id="prenom" name="prenom" maxlength="50" value="<?= e($donnees['prenom']) ?>">
                <?php if (isset($erreurs['prenom'])): ?><div class="erreur-champ"><?= e($erreurs['prenom']) ?></div><?php endif; ?>
            </div>
            <div class="champ">
                <label for="filiere">Filière <span class="obligatoire">*</span></label>
                <select id="filiere" name="filiere">
                    <option value="">— Choisir —</option>
                    <?php foreach (FILIERES as $f): ?>
                        <option value="<?= e($f) ?>" <?= $donnees['filiere'] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['filiere'])): ?><div class="erreur-champ"><?= e($erreurs['filiere']) ?></div><?php endif; ?>
            </div>
            <div class="champ">
                <label for="date_naissance">Date de naissance</label>
                <input type="date" id="date_naissance" name="date_naissance" value="<?= e($donnees['date_naissance']) ?>">
                <?php if (isset($erreurs['date_naissance'])): ?><div class="erreur-champ"><?= e($erreurs['date_naissance']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Enregistrer les modifications</button>
            <a href="liste.php" class="btn btn-secondaire">Annuler</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="carte">
    <p>Retournez à la <a href="liste.php">liste des étudiants</a> pour choisir un étudiant à modifier.</p>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
