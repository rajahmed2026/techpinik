<?php include 'config.php'; ?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container mt-5" style="max-width: 450px;">
    <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
            <h4 class="mb-0"><i class="fas fa-sign-in-alt"></i> Login to Your Account</h4>
        </div>
        <div class="card-body">
            <?php
            if(isset($_POST['login'])){
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $pass = $_POST['password'];
                
                $sql = "SELECT * FROM users WHERE email='$email'";
                $res = $conn->query($sql);
                
                if($res->num_rows > 0){
                    $user = $res->fetch_assoc();
                    if(password_verify($pass, $user['password'])){
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['role'] = $user['role'];
                        echo "<script>alert('Login Successful!'); window.location='index.php';</script>";
                    } else {
                        echo "<div class='alert alert-danger'>Incorrect password!</div>";
                    }
                } else {
                    echo "<div class='alert alert-danger'>Email not found!</div>";
                }
            }
            ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
            </form>
            
            <div class="text-center mt-3">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
                <a href="forgot-password.php">Forgot Password?</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>