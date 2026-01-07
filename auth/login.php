<?php
    require_once '../database/Database.php';
    require_once '../models/user.php';

    // pang start ng session
    session_start([
        'cookie_lifetime' => 86400,
    ]);

    // Check if user is already logged in
    if (isset($_SESSION['email'])) {
        header('Location: ../index.php');
        exit();
    }

    // Pang initialize ng database
    $database = new Database();
    $conn = $database->getConnection();
    User::setConnection($conn);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = $_POST['email'];
        $password = $_POST['password'];

        // Get all users and find by email
        $allUsers = User::all();
        $user = null;
        foreach ($allUsers as $userData) {
            if ($userData->email === $email) {
                $user = $userData;
                break;
            }
        }
        // pang verify ng password at status
        if ($user && password_verify($password, $user->password)) {
            if ($user->status === 'active') {
                $_SESSION['email'] = $user->email;
                $_SESSION['role'] = $user->role;
                header('Location: ../index.php');
                exit();
            } else {
                $_SESSION['error'] = "Inactive accounts cannot access the system.";
            }
        } else {
            $_SESSION['error'] = "Invalid email or password.";
        }
    }

    include '../layout/header.php';
?>

<div class="container-xxl d-flex align-items-center vh-100">
    <div class="card mx-auto w-100 p-4" style="max-width: 500px;">
        <div class="card-body">
            <form action="login.php" method="POST">
                <h1 class="text-center">LOGIN</h1>

                <?php if (isset($_SESSION['success'])) : ?>
                    <div class="alert alert-success" role="alert">
                        <?= $_SESSION['success'] ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="email">Email</label>
                        <input type="email" class="form-control <?= isset($_SESSION['error']) ? 'is-invalid' : '' ?>" id="email" name="email" required>
                        <?php if (isset($_SESSION['error'])) : ?>
                            <div class="invalid-feedback"><?= $_SESSION['error'] ?></div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../layout/footer.php'; ?>