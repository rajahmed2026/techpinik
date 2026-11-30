<?php include 'config.php'; ?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container mt-5" style="max-width: 500px;">
    <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
            <h4 class="mb-0"><i class="fas fa-user-plus"></i> Create New Account</h4>
        </div>
        <div class="card-body">
            <?php
            if(isset($_POST['register'])){
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                $check = $conn->query("SELECT id FROM users WHERE email='$email'");
                if($check->num_rows > 0){
                    echo "<div class='alert alert-danger'>Email already registered!</div>";
                } else {
                    $sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$pass')";
                    if($conn->query($sql)){
                        echo "<div class='alert alert-success'>Registration successful! <a href='login.php'>Login here</a></div>";
                    } else {
                        echo "<div class='alert alert-danger'>Registration failed! Try again.</div>";
                    }
                }
            }
            ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="register" class="btn btn-primary w-100">Register</button>
            </form>
            
            <div class="text-center mt-3">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>