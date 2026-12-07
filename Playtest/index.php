<?php
session_start();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
require __DIR__ . '/db.php';

// Η HTML διαφεύγει ειδικούς χαρακτήρες ώστε τα στοιχεία χρηστών να είναι ασφαλή.
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function posted(string $key): string {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}
$playtestId = 1;
$platforms = ['PC', 'PlayStation', 'Xbox'];
$experiences = ['beginner' => 'Αρχάριος', 'casual' => 'Casual gamer', 'experienced' => 'Έμπειρος gamer'];
$nickname = $email = $platform = $experience = '';
$consent = false;
$error = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

// INSERT: αποθήκευση της φόρμας στη βάση δεδομένων.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nickname = posted('nickname');
    $email = strtolower(posted('email'));
    $platform = posted('platform');
    $experience = posted('experience');
    $consent = posted('consent') === 'yes';
    $length = preg_match_all('/./us', $nickname);

    if (!hash_equals($_SESSION['csrf'], posted('csrf'))) {
        $error = 'Μη έγκυρη φόρμα. Δοκίμασε ξανά.';
    } elseif ($length === false || $length < 3 || $length > 24) {
        $error = 'Το nickname πρέπει να έχει 3–24 χαρακτήρες.';
    } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Συμπλήρωσε ένα έγκυρο email.';
    } elseif (!in_array($platform, $platforms, true) || !isset($experiences[$experience])) {
        $error = 'Επίλεξε πλατφόρμα και επίπεδο εμπειρίας.';
    } elseif (!$consent) {
        $error = 'Πρέπει να αποδεχτείς την αποθήκευση των στοιχείων σου.';
    } else {
        try {
            $pdo->beginTransaction();
            // Κλειδώνουμε το playtest όσο γίνεται η εγγραφή, για να μην ξεπεραστεί η χωρητικότητα.
            $stmt = $pdo->prepare('SELECT capacity FROM playtests WHERE id = ? FOR UPDATE');
            $stmt->execute([$playtestId]);
            $capacity = $stmt->fetchColumn();
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE playtest_id = ?');
            $stmt->execute([$playtestId]);
            $registered = (int)$stmt->fetchColumn();
            if ($capacity === false || $registered >= (int)$capacity) {
                $pdo->rollBack();
                $error = 'Δεν υπάρχουν διαθέσιμες θέσεις.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO registrations (playtest_id, nickname, email, platform, experience) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$playtestId, $nickname, $email, $platform, $experience]);
                $pdo->commit();
                $_SESSION['success'] = 'Η εγγραφή σου ολοκληρώθηκε επιτυχώς!';
                header('Location: index.php#signup', true, 303);
                exit;
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((int)($ex->errorInfo[1] ?? 0) === 1062) {
                $error = 'Το συγκεκριμένο email έχει ήδη εγγραφεί στο playtest.';
            } else {
                error_log($ex->getMessage());
                $error = 'Η εγγραφή απέτυχε. Δοκίμασε ξανά.';
            }
        }
    }
}

// SELECT: εμφάνιση στοιχείων παιχνιδιού και εγγεγραμμένων παικτών.
try {
    $stmt = $pdo->prepare('SELECT * FROM playtests WHERE id = ?');
    $stmt->execute([$playtestId]);
    $game = $stmt->fetch();
    if (!$game) {
        http_response_code(500);
        exit('Δεν βρέθηκε το playtest. Εισήγαγε το database.sql.');
    }
    $stmt = $pdo->prepare('SELECT nickname, platform, created_at FROM registrations WHERE playtest_id = ? ORDER BY id DESC');
    $stmt->execute([$playtestId]);
    $rows = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Αδυναμία ανάγνωσης των πινάκων. Εισήγαγε το database.sql.');
}
$count = count($rows);
$capacity = (int)$game['capacity'];
$remaining = max(0, $capacity - $count);
$progress = min(100, (int)round($count / max(1, $capacity) * 100));
?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Project Rift | Playtest</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="topbar"><a class="brand" href="index.php">RIFT<span>//</span>LABS</a><nav><a href="#signup">Εγγραφή</a><a href="#players">Παίκτες</a></nav><span class="tag"><i></i> <?= $remaining > 0 ? "PLAYTEST OPEN" : "PLAYTEST FULL" ?></span></header>
  <main>
    <section class="hero">
      <div class="hero-content"><p class="eyebrow">RIFT LABS / PRE-ALPHA 01</p><h1><?= e($game['game_name']) ?><span>.</span></h1><p class="intro"><?= e($game['description']) ?></p><p>Δοκίμασε το παιχνίδι πριν από την επίσημη κυκλοφορία του και βοήθησέ μας να το βελτιώσουμε με το feedback σου.</p><a class="cta" href="#signup">Κλείσε τη θέση σου ↗</a></div>
      <div class="art" aria-hidden="true"><div class="ring r1"></div><div class="ring r2"></div><div class="ring r3"></div><div class="core"></div><span class="artlabel">ANOMALY DETECTED<br> SECTOR 07 / RIFT 001</span></div>
      <div class="hero-bottom"><span>01 / CLOSED PLAYTEST</span><span>PC · PLAYSTATION · XBOX</span></div>
    </section>
    <section class="stats" aria-label="Στατιστικά playtest"><div><small>ΣΥΝΟΛΙΚΕΣ ΘΕΣΕΙΣ</small><strong><?= $capacity ?></strong></div><div><small>ΕΓΓΕΓΡΑΜΜΕΝΟΙ</small><strong><?= $count ?></strong></div><div><small>ΔΙΑΘΕΣΙΜΕΣ ΘΕΣΕΙΣ</small><strong class="accent"><?= $remaining ?></strong></div><div class="progress-cell"><small>ΠΛΗΡΟΤΗΤΑ / <?= $progress ?>%</small><progress value="<?= $count ?>" max="<?= $capacity ?>"><?= $progress ?>%</progress></div></section>
    <div class="content-grid">
      <section class="panel" id="signup"><p class="eyebrow">01 / JOIN THE TEST</p><h2>Εγγραφή στο playtest</h2><p class="muted">Συμπλήρωσε τα στοιχεία σου για να δηλώσεις συμμετοχή.</p><?php if ($error !== ''): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php elseif ($success !== ''): ?><div class="notice success" role="status"><?= e($success) ?></div><?php endif; ?>
        <form action="index.php#signup" method="post">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <label for="nickname">Nickname</label><input id="nickname" name="nickname" value="<?= e($nickname) ?>" minlength="3" maxlength="24" placeholder="π.χ. RiftPlayer" required>
          <label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="254" placeholder="player@example.com" required>
          <label for="platform">Πλατφόρμα</label><select id="platform" name="platform" required><option value="">Επίλεξε πλατφόρμα</option><?php foreach ($platforms as $p): ?><option value="<?= e($p) ?>" <?= $platform === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?></select>
          <label for="experience">Εμπειρία στα παιχνίδια</label><select id="experience" name="experience" required><option value="">Επίλεξε επίπεδο</option><?php foreach ($experiences as $key => $label): ?><option value="<?= e($key) ?>" <?= $experience === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
          <label class="consent"><input type="checkbox" name="consent" value="yes" <?= $consent ? 'checked' : '' ?> required><span>Συμφωνώ να αποθηκευτούν τα στοιχεία μου για το playtest. Το nickname και η πλατφόρμα εμφανίζονται στη λίστα παικτών.</span></label>
          <button type="submit" <?= $remaining === 0 ? 'disabled' : '' ?>><?= $remaining === 0 ? 'Οι θέσεις έχουν καλυφθεί' : 'Υποβολή εγγραφής →' ?></button>
        </form>
      </section>
      <section class="panel" id="players"><p class="eyebrow">02 / TESTER ROSTER</p><h2>Εγγεγραμμένοι παίκτες</h2><p class="muted">Η λίστα ενημερώνεται από τη βάση δεδομένων.</p><div class="table-wrap"><table><thead><tr><th>Nickname</th><th>Πλατφόρμα</th><th>Ημερομηνία (UTC)</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="3" class="empty">Δεν υπάρχουν ακόμη εγγραφές. Γίνε ο πρώτος!</td></tr><?php else: ?>
<?php foreach ($rows as $row): ?><tr><td><?= e($row['nickname']) ?></td><td><?= e($row['platform']) ?></td><td><?= e(substr($row['created_at'], 0, 10)) ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div><div class="privacy">Τα email δεν εμφανίζονται δημόσια.</div></section>
    </div>
  </main>
  <footer><span>RIFT LABS / DEMO PROJECT</span><span>ΣΑΕΚ Σερρών · Προγραμματισμός Βάσεων Δεδομένων</span></footer>
</body>
</html>
