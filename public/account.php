<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/sign-in.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header('Location: ../auth/sign-in.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['logout'])) {
    $firstName = trim((string) ($_POST['first_name'] ?? ''));
    $lastName = trim((string) ($_POST['last_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));

    $errors = [];
    if ($firstName === '' || $lastName === '') {
        $errors[] = 'First and last name are required.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = 'Enter a valid phone number (7–20 digits or symbols).';
    }

    if (empty($errors)) {
        $check = $conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ? LIMIT 1');
        if ($check) {
            $check->bind_param('ss', $email, $_SESSION['user_id']);
            $check->execute();
            $res = $check->get_result();
            if ($res && $res->fetch_assoc()) {
                $errors[] = 'That email address is already linked to another account.';
            }
            $check->close();
        }
    }

    if (empty($errors)) {
        $upd = $conn->prepare('UPDATE users SET fname = ?, lname = ?, email = ?, phone_number = ?, updated_at = NOW() WHERE user_id = ?');
        if ($upd) {
            $upd->bind_param('sssss', $firstName, $lastName, $email, $phone, $_SESSION['user_id']);
            if ($upd->execute()) {
                $_SESSION['fname'] = $firstName;
                $_SESSION['lname'] = $lastName;
                $_SESSION['email'] = $email;
                $_SESSION['userID'] = $_SESSION['user_id'];
                $_SESSION['phone_number'] = $phone;

                $upd->close();
                header('Location: account.php?updated=1');
                exit();
            } else {
                $errors[] = 'Could not save your changes. Please try again.';
            }
            $upd->close();
        } else {
            $errors[] = 'Could not prepare the update. Please try again.';
        }
    }

    if (!empty($errors)) {
        $_SESSION['account_update_errors'] = $errors;
        $_SESSION['account_old_input'] = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
        ];
        header('Location: account.php?updated=0');
        exit();
    }
}

$user = [
    'first_name' => $_SESSION['fname'] ?? '',
    'last_name' => $_SESSION['lname'] ?? '',
    'email' => '',
    'phone' => '',
    'status' => 'active',
    'created_at' => null,
    'updated_at' => null,
];

$userId = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT fname, lname, email, phone_number, status, created_at, updated_at FROM users WHERE user_id = ? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('s', $userId);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $user['first_name'] = $row['fname'] ?? $user['first_name'];
            $user['last_name'] = $row['lname'] ?? $user['last_name'];
            $user['email'] = $row['email'] ?? '';
            $user['phone'] = $row['phone_number'] ?? '';
            $user['status'] = $row['status'] ?? 'active';
            $user['created_at'] = $row['created_at'] ?? null;
            $user['updated_at'] = $row['updated_at'] ?? null;
        }
    }
    $stmt->close();
}

$orderCount = 0;
$ordStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM orders WHERE user_id = ?');
if ($ordStmt) {
    $ordStmt->bind_param('s', $userId);
    if ($ordStmt->execute()) {
        $ordRes = $ordStmt->get_result();
        if ($ordRow = $ordRes->fetch_assoc()) {
            $orderCount = (int) ($ordRow['cnt'] ?? 0);
        }
    }
    $ordStmt->close();
}

$updateState = $_GET['updated'] ?? null;
$flashErrors = [];
$formValues = $user;

if ($updateState === '0') {
    $flashErrors = $_SESSION['account_update_errors'] ?? ['Could not update your account. Please try again.'];
    if (!empty($_SESSION['account_old_input'])) {
        $formValues = array_merge($formValues, $_SESSION['account_old_input']);
    }
    unset($_SESSION['account_update_errors'], $_SESSION['account_old_input']);
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

$fullName = trim($user['first_name'] . ' ' . $user['last_name']);
$initials = strtoupper(
    ($user['first_name'] !== '' ? substr($user['first_name'], 0, 1) : '') .
    ($user['last_name'] !== '' ? substr($user['last_name'], 0, 1) : '')
);
if ($initials === '') {
    $initials = 'H';
}

$memberSince = $user['created_at'] ? date('M Y', strtotime($user['created_at'])) : '—';
$lastUpdated = $user['updated_at'] ? date('M j, Y', strtotime($user['updated_at'])) : null;

$GLOBALS['hzSiteAssets'] = true;
$hzNavPill = true;
$arrow16 = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Account - Horologe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css?v=<?= filemtime(__DIR__ . '/../assets/css/site.css') ?>">
    <link rel="stylesheet" href="../assets/css/account.css?v=<?= filemtime(__DIR__ . '/../assets/css/account.css') ?>">
</head>

<body class="ac-body">

    <?php include '../includes/navbar.php'; ?>

    <main class="hz hz-ivory ac" id="acPage">
        <div class="hz-wrap ac-inner">

            <header class="ac-head">
                <div>
                    <h1 class="hz-h1">Your <em>Account</em></h1>
                    <p class="ac-sub">Manage your contact details and order records.</p>
                </div>
                <a class="hz-arrow ac-orders-link" href="orders.php">
                    Order history
                    <?= $arrow16 ?>
                </a>
            </header>

            <?php if ($updateState === '1') : ?>
                <div class="ac-banner ac-banner-ok" role="status" aria-live="polite">
                    <span>Your account details have been saved.</span>
                </div>
            <?php elseif (!empty($flashErrors)) : ?>
                <div class="ac-banner ac-banner-err" role="alert">
                    <?php if (count($flashErrors) === 1) : ?>
                        <span><?= e($flashErrors[0]) ?></span>
                    <?php else : ?>
                        <ul>
                            <?php foreach ($flashErrors as $err) : ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="ac-layout">

                <aside class="ac-dossier" aria-label="Member overview">
                    <div class="ac-profile">
                        <span class="ac-monogram" aria-hidden="true"><?= e($initials) ?></span>
                        <div class="ac-identity">
                            <p class="ac-fullname"><?= e($fullName !== '' ? $fullName : 'Horologe Member') ?></p>
                            <p class="ac-email"><?= e($user['email']) ?></p>
                        </div>
                    </div>

                    <dl class="ac-facts">
                        <div class="ac-fact">
                            <dt>Member since</dt>
                            <dd class="hz-num"><?= e($memberSince) ?></dd>
                        </div>
                        <div class="ac-fact">
                            <dt>Orders</dt>
                            <dd class="hz-num">
                                <a class="hz-link" href="orders.php"><?= $orderCount ?> <?= $orderCount === 1 ? 'order' : 'orders' ?></a>
                            </dd>
                        </div>
                        <div class="ac-fact">
                            <dt>Status</dt>
                            <dd><?= e(ucfirst($user['status'])) ?></dd>
                        </div>
                    </dl>

                    <nav class="ac-links" aria-label="Account shortcuts">
                        <a href="orders.php">
                            <span>Order history</span>
                            <?= $arrow16 ?>
                        </a>
                        <a href="cart.php">
                            <span>Your cart</span>
                            <?= $arrow16 ?>
                        </a>
                    </nav>

                    <div class="ac-session">
                        <button type="button" class="ac-signout-trigger" id="acSignoutTrigger">
                            Sign out
                        </button>
                        <div class="ac-signout-confirm" id="acSignoutConfirm" hidden>
                            <p class="ac-signout-note" id="acSignoutNote">Sign out of your Horologe account on this browser?</p>
                            <div class="ac-signout-actions">
                                <form method="post" action="account.php">
                                    <input type="hidden" name="logout" value="1">
                                    <button type="submit" class="ac-btn ac-btn-danger">Confirm sign out</button>
                                </form>
                                <button type="button" class="ac-text-btn" id="acSignoutCancel">Cancel</button>
                            </div>
                        </div>
                    </div>
                </aside>

                <section class="ac-panel" aria-labelledby="acDetailsTitle">
                    <div class="ac-panel-head">
                        <h2 id="acDetailsTitle" class="ac-panel-title">Personal details</h2>
                        <p class="ac-panel-desc">Used for sign-in, order confirmations, and insured delivery updates.</p>
                    </div>

                    <form method="post" action="account.php" class="ac-form" id="accountForm"
                        data-initial-email="<?= e($user['email']) ?>" novalidate>

                        <div class="ac-row-2">
                            <div class="ac-field">
                                <label class="ac-label" for="acFirstName">First name</label>
                                <input type="text" id="acFirstName" name="first_name" class="ac-input"
                                    value="<?= e($formValues['first_name']) ?>"
                                    autocomplete="given-name" required>
                                <p class="ac-field-err" data-err-for="first_name" hidden></p>
                            </div>

                            <div class="ac-field">
                                <label class="ac-label" for="acLastName">Last name</label>
                                <input type="text" id="acLastName" name="last_name" class="ac-input"
                                    value="<?= e($formValues['last_name']) ?>"
                                    autocomplete="family-name" required>
                                <p class="ac-field-err" data-err-for="last_name" hidden></p>
                            </div>
                        </div>

                        <div class="ac-field">
                            <label class="ac-label" for="acEmail">Email address</label>
                            <input type="email" id="acEmail" name="email" class="ac-input"
                                value="<?= e($formValues['email']) ?>"
                                autocomplete="email" required>
                            <p class="ac-field-hint" id="acEmailNote" hidden>
                                Saving a new email updates the address you use to sign in.
                            </p>
                            <p class="ac-field-err" data-err-for="email" hidden></p>
                        </div>

                        <div class="ac-field">
                            <label class="ac-label" for="acPhone">Phone number</label>
                            <input type="tel" id="acPhone" name="phone" class="ac-input hz-num"
                                value="<?= e($formValues['phone']) ?>"
                                inputmode="tel" autocomplete="tel" placeholder="e.g. 0917 000 0000">
                            <p class="ac-field-hint">Used for delivery SMS notifications when an order ships.</p>
                            <p class="ac-field-err" data-err-for="phone" hidden></p>
                        </div>

                        <div class="ac-form-foot">
                            <div class="ac-actions">
                                <button type="submit" class="ac-btn ac-btn-primary" id="saveChangesBtn" disabled>
                                    Save changes
                                </button>
                                <button type="button" class="ac-text-btn" id="discardChangesBtn" hidden>
                                    Discard changes
                                </button>
                            </div>
                            <?php if ($lastUpdated) : ?>
                                <p class="ac-updated hz-num">Last updated <?= e($lastUpdated) ?></p>
                            <?php endif; ?>
                        </div>

                    </form>
                </section>

            </div>

        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
    <?php include '../includes/chatbot.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
    <script src="../assets/js/account.js?v=<?= filemtime(__DIR__ . '/../assets/js/account.js') ?>"></script>
</body>

</html>
