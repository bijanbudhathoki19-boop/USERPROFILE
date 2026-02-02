<?php
session_start();

// Check if logged in
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['user'];

// Load user data
$users = json_decode(file_get_contents('users.json'), true) ?? [];
if (!isset($users[$username])) {
    // User doesn't exist, logout
    session_destroy();
    header('Location: login.php');
    exit;
}

$user = $users[$username];
$error = '';
$success = '';

// Check for flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Handle profile picture update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic'])) {
    if ($_FILES['new_profile_pic']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $extension = strtolower(pathinfo($_FILES['new_profile_pic']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $allowed)) {
            $error = 'Only JPG, JPEG, PNG, GIF files are allowed!';
        } elseif ($_FILES['new_profile_pic']['size'] > 2097152) {
            $error = 'File too large! Maximum size is 2MB.';
        } else {
            // Delete old profile picture if exists
            if (!empty($user['profile_pic']) && file_exists('uploads/' . $user['profile_pic'])) {
                unlink('uploads/' . $user['profile_pic']);
            }
            
            // Generate unique filename
            $filename = $username . '_' . time() . '.' . $extension;
            
            // Move uploaded file
            if (move_uploaded_file($_FILES['new_profile_pic']['tmp_name'], 'uploads/' . $filename)) {
                // Update user record
                $users[$username]['profile_pic'] = $filename;
                file_put_contents('users.json', json_encode($users, JSON_PRETTY_PRINT));
                
                $success = 'Profile picture updated successfully!';
                $user['profile_pic'] = $filename;
            } else {
                $error = 'Failed to upload profile picture!';
            }
        }
    } elseif ($_FILES['new_profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error = 'Error uploading file!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - User Profile System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            max-width: 600px;
            margin: 0 auto;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .profile-pic-container {
            margin-bottom: 20px;
        }
        
        .profile-pic {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .no-pic {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
            margin: 0 auto;
            border: 4px solid #667eea;
        }
        
        .profile-info {
            margin-bottom: 30px;
        }
        
        .info-row {
            display: flex;
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-label {
            font-weight: 600;
            color: #666;
            width: 150px;
        }
        
        .info-value {
            color: #333;
            flex: 1;
        }
        
        .upload-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .upload-section h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 500;
        }
        
        input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        button, .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: transform 0.2s;
        }
        
        button:hover, .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
        }
        
        .success {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #3c3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>My Profile</h1>
        <p class="subtitle">Manage your account information</p>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <div class="profile-header">
            <div class="profile-pic-container">
                <?php if (!empty($user['profile_pic'])): ?>
                    <img src="uploads/<?= htmlspecialchars($user['profile_pic']) ?>" alt="Profile Picture" class="profile-pic">
                <?php else: ?>
                    <div class="no-pic"><?= strtoupper(substr($username, 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <h2 style="color: #333; margin-bottom: 5px;"><?= htmlspecialchars($username) ?></h2>
            <p style="color: #666; font-size: 14px;"><?= htmlspecialchars($user['email'] ?? 'No email') ?></p>
        </div>
        
        <div class="profile-info">
            <div class="info-row">
                <div class="info-label">Username:</div>
                <div class="info-value"><?= htmlspecialchars($username) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Email:</div>
                <div class="info-value"><?= htmlspecialchars($user['email'] ?? 'Not set') ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Member Since:</div>
                <div class="info-value"><?= htmlspecialchars($user['created_at'] ?? 'Unknown') ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Profile Picture:</div>
                <div class="info-value">
                    <?= !empty($user['profile_pic']) ? 'Uploaded' : 'Not uploaded' ?>
                </div>
            </div>
        </div>
        
        <div class="upload-section">
            <h3>Update Profile Picture</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="new_profile_pic">Choose New Picture</label>
                    <input type="file" id="new_profile_pic" name="new_profile_pic" accept="image/*" required>
                    <div class="file-info">JPG, JPEG, PNG, or GIF. Max 2MB</div>
                </div>
                <button type="submit" class="btn-primary">Upload New Picture</button>
            </form>
        </div>
        
        <div class="button-group">
            <a href="change-password.php" class="btn btn-secondary">Change Password</a>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>
</body>
</html>
