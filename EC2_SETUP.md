# AWS EC2 Ubuntu 22.04 LTS - Complete Setup Guide
## PHP Todo Application with MySQL & Apache

---

## Table of Contents
1. [Create EC2 Instance](#1-create-ec2-instance)
2. [Configure Security Group](#2-configure-security-group)
3. [Connect via MobaXterm](#3-connect-via-mobaxterm)
4. [Install LAMP Stack](#4-install-lamp-stack)
5. [Configure MySQL](#5-configure-mysql)
6. [Deploy Todo Application](#6-deploy-todo-application)
7. [Set Permissions](#7-set-permissions)
8. [Test Application](#8-test-application)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Create EC2 Instance

### Step 1.1: Login to AWS Console
1. Go to [AWS Console](https://console.aws.amazon.com)
2. Navigate to **EC2** → **Instances** → **Launch Instance**

### Step 1.2: Configure Instance
| Setting | Value |
|---------|-------|
| **Name** | todo-app-server |
| **AMI** | Ubuntu Server 22.04 LTS (HVM), SSD Volume Type |
| **Architecture** | 64-bit (x86) |
| **Instance Type** | t2.micro (Free Tier eligible) |
| **Key Pair** | Create new or select existing (.pem file) |

### Step 1.3: Network Settings
- ✅ Allow SSH traffic from **My IP**
- ✅ Allow HTTP traffic from **Anywhere (0.0.0.0/0)**
- ✅ Allow HTTPS traffic from **Anywhere (0.0.0.0/0)**

### Step 1.4: Storage
- **Size**: 8 GB (default) or more
- **Type**: gp2 (General Purpose SSD)

### Step 1.5: Launch Instance
- Click **Launch Instance**
- Wait for instance state: **Running**
- Note your **Public IPv4 address**

---

## 2. Configure Security Group

### Navigate to Security Group
1. EC2 → Instances → Select your instance
2. Click **Security** tab → Click on Security Group link

### Inbound Rules

| Type | Protocol | Port | Source | Description |
|------|----------|------|--------|-------------|
| SSH | TCP | 22 | My IP | SSH Access |
| HTTP | TCP | 80 | 0.0.0.0/0 | Web Traffic |
| HTTPS | TCP | 443 | 0.0.0.0/0 | Secure Web Traffic |

---

## 3. Connect via MobaXterm

### Step 3.1: Download & Install MobaXterm
1. Download from https://mobaxterm.mobatek.net/download.html
2. Choose **Home Edition** (Free)
3. Install and launch MobaXterm

### Step 3.2: Create SSH Session
1. Click **Session** → **SSH**
2. Configure:

| Field | Value |
|-------|-------|
| **Remote host** | Your EC2 Public IP (e.g., 54.123.45.67) |
| **Username** | ubuntu |
| **Port** | 22 |

3. Click **Advanced SSH settings**
4. ✅ Check **Use private key**
5. Browse and select your .pem key file
6. Click **OK** to connect

### Step 3.3: First Connection
- Accept the server host key when prompted
- You should see: ubuntu@ip-xxx-xxx-xxx-xxx:~$

---

## 4. Install LAMP Stack

### Step 4.1: Update System Packages
```bash
sudo apt update && sudo apt upgrade -y
```

### Step 4.2: Install Apache Web Server
```bash
sudo apt install apache2 -y
```

### Step 4.3: Start & Enable Apache
```bash
sudo systemctl start apache2
sudo systemctl enable apache2
sudo systemctl status apache2
```

### Step 4.4: Install MySQL Server
```bash
sudo apt install mysql-server -y
```

### Step 4.5: Start & Enable MySQL
```bash
sudo systemctl start mysql
sudo systemctl enable mysql
sudo systemctl status mysql
```

### Step 4.6: Install PHP & Modules
```bash
sudo apt install php php-mysql php-cli php-common libapache2-mod-php -y
```

### Step 4.7: Verify Installation
```bash
php -v
apache2 -v
mysql --version
```

### Step 4.8: Test Apache
Open browser: http://YOUR_EC2_PUBLIC_IP
You should see the Apache2 Ubuntu Default Page

---

## 5. Configure MySQL

### Step 5.1: Secure MySQL Installation
```bash
sudo mysql_secure_installation
```

Answer the prompts:
- VALIDATE PASSWORD COMPONENT: N
- New password: YourPassword123!
- Re-enter password: YourPassword123!
- Remove anonymous users: Y
- Disallow root login remotely: Y
- Remove test database: Y
- Reload privilege tables: Y

### Step 5.2: Create Database & User
```bash
sudo mysql
```

Run these SQL commands:
```sql
CREATE DATABASE todo_db;
CREATE USER 'todo_user'@'localhost' IDENTIFIED BY 'YourPassword123!';
GRANT ALL PRIVILEGES ON todo_db.* TO 'todo_user'@'localhost';
FLUSH PRIVILEGES;
USE todo_db;
CREATE TABLE todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task VARCHAR(255) NOT NULL,
    is_completed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
SHOW TABLES;
EXIT;
```

### Step 5.3: Test Database Connection
```bash
mysql -u todo_user -p -e "SHOW DATABASES;"
```

---

## 6. Deploy Todo Application

### Step 6.1: Create Application Directory
```bash
sudo mkdir -p /var/www/html/todo/config
sudo mkdir -p /var/www/html/todo/database
```

### Step 6.2: Create Database Configuration File
```bash
sudo tee /var/www/html/todo/config/database.php << 'EOF'
<?php
$conn = new mysqli('localhost', 'todo_user', 'YourPassword123!', 'todo_db');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");
?>
EOF
```

### Step 6.3: Create Main Application File
```bash
sudo tee /var/www/html/todo/index.php << 'EOF'
<?php
require_once 'config/database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $task = trim($_POST['task']);
        if ($task) { $conn->query("INSERT INTO todos (task) VALUES ('".mysqli_real_escape_string($conn, $task)."')"); }
    }
    if (isset($_POST['toggle'])) {
        $conn->query("UPDATE todos SET is_completed = NOT is_completed WHERE id = ".(int)$_POST['id']);
    }
    if (isset($_POST['delete'])) {
        $conn->query("DELETE FROM todos WHERE id = ".(int)$_POST['id']);
    }
    header("Location: ".$_SERVER['PHP_SELF']); exit();
}
$todos = $conn->query("SELECT * FROM todos ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todo App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea, #764ba2); min-height: 100vh; padding: 40px 0; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); max-width: 500px; margin: auto; }
        .completed { text-decoration: line-through; color: #888; }
    </style>
</head>
<body>
<div class="container">
    <div class="card p-4">
        <h2 class="text-center mb-4"><i class="bi bi-check2-square"></i> Todo List</h2>
        <form method="POST" class="mb-3">
            <div class="input-group">
                <input type="text" name="task" class="form-control" placeholder="Add new task..." required>
                <button type="submit" name="add" class="btn btn-primary"><i class="bi bi-plus-lg"></i></button>
            </div>
        </form>
        <ul class="list-group">
            <?php foreach ($todos as $t): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <form method="POST" class="d-flex align-items-center flex-grow-1">
                    <input type="hidden" name="id" value="<?=$t['id']?>">
                    <button type="submit" name="toggle" class="btn btn-sm me-2 <?=$t['is_completed']?'btn-success':'btn-outline-secondary'?>">
                        <i class="bi <?=$t['is_completed']?'bi-check-lg':'bi-circle'?>"></i>
                    </button>
                    <span class="<?=$t['is_completed']?'completed':''?>"><?=htmlspecialchars($t['task'])?></span>
                </form>
                <form method="POST">
                    <input type="hidden" name="id" value="<?=$t['id']?>">
                    <button type="submit" name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
            </li>
            <?php endforeach; ?>
            <?php if (empty($todos)): ?>
            <li class="list-group-item text-center text-muted">No tasks yet!</li>
            <?php endif; ?>
        </ul>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
EOF
```

---

## 7. Set Permissions

```bash
sudo chown -R www-data:www-data /var/www/html/todo
sudo chmod -R 755 /var/www/html/todo
sudo systemctl restart apache2
```

---

## 8. Test Application

Open: http://YOUR_EC2_PUBLIC_IP/todo

---

## 9. Troubleshooting

### Check Services
```bash
sudo systemctl status apache2
sudo systemctl status mysql
```

### View Logs
```bash
sudo tail -50 /var/log/apache2/error.log
```

### Common Fixes

#### 403 Forbidden
```bash
sudo chown -R www-data:www-data /var/www/html/todo
sudo chmod -R 755 /var/www/html/todo
sudo systemctl restart apache2
```

#### Database Connection Failed
```bash
sudo mysql -e "ALTER USER 'todo_user'@'localhost' IDENTIFIED BY 'YourPassword123!';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

---

## Complete One-Shot Setup Script

Copy and run this entire script after connecting via MobaXterm:

```bash
# Update & Install
sudo apt update && sudo apt upgrade -y
sudo apt install apache2 mysql-server php php-mysql libapache2-mod-php -y
sudo systemctl start apache2 mysql
sudo systemctl enable apache2 mysql

# Create Database
sudo mysql << 'MYSQL'
CREATE DATABASE todo_db;
CREATE USER 'todo_user'@'localhost' IDENTIFIED BY 'YourPassword123!';
GRANT ALL PRIVILEGES ON todo_db.* TO 'todo_user'@'localhost';
FLUSH PRIVILEGES;
USE todo_db;
CREATE TABLE todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task VARCHAR(255) NOT NULL,
    is_completed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
MYSQL

# Create App
sudo mkdir -p /var/www/html/todo/config

sudo tee /var/www/html/todo/config/database.php << 'EOF'
<?php
$conn = new mysqli('localhost', 'todo_user', 'YourPassword123!', 'todo_db');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");
?>
EOF

sudo tee /var/www/html/todo/index.php << 'EOF'
<?php
require_once 'config/database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $task = trim($_POST['task']);
        if ($task) { $conn->query("INSERT INTO todos (task) VALUES ('".mysqli_real_escape_string($conn, $task)."')"); }
    }
    if (isset($_POST['toggle'])) {
        $conn->query("UPDATE todos SET is_completed = NOT is_completed WHERE id = ".(int)$_POST['id']);
    }
    if (isset($_POST['delete'])) {
        $conn->query("DELETE FROM todos WHERE id = ".(int)$_POST['id']);
    }
    header("Location: ".$_SERVER['PHP_SELF']); exit();
}
$todos = $conn->query("SELECT * FROM todos ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todo App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea, #764ba2); min-height: 100vh; padding: 40px 0; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); max-width: 500px; margin: auto; }
        .completed { text-decoration: line-through; color: #888; }
    </style>
</head>
<body>
<div class="container">
    <div class="card p-4">
        <h2 class="text-center mb-4"><i class="bi bi-check2-square"></i> Todo List</h2>
        <form method="POST" class="mb-3">
            <div class="input-group">
                <input type="text" name="task" class="form-control" placeholder="Add new task..." required>
                <button type="submit" name="add" class="btn btn-primary"><i class="bi bi-plus-lg"></i></button>
            </div>
        </form>
        <ul class="list-group">
            <?php foreach ($todos as $t): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <form method="POST" class="d-flex align-items-center flex-grow-1">
                    <input type="hidden" name="id" value="<?=$t['id']?>">
                    <button type="submit" name="toggle" class="btn btn-sm me-2 <?=$t['is_completed']?'btn-success':'btn-outline-secondary'?>">
                        <i class="bi <?=$t['is_completed']?'bi-check-lg':'bi-circle'?>"></i>
                    </button>
                    <span class="<?=$t['is_completed']?'completed':''?>"><?=htmlspecialchars($t['task'])?></span>
                </form>
                <form method="POST">
                    <input type="hidden" name="id" value="<?=$t['id']?>">
                    <button type="submit" name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
            </li>
            <?php endforeach; ?>
            <?php if (empty($todos)): ?>
            <li class="list-group-item text-center text-muted">No tasks yet!</li>
            <?php endif; ?>
        </ul>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
EOF

# Set Permissions
sudo chown -R www-data:www-data /var/www/html/todo
sudo chmod -R 755 /var/www/html/todo
sudo systemctl restart apache2

echo "Done! Visit: http://YOUR_EC2_PUBLIC_IP/todo"
```

---

**Created:** January 2026 | **Ubuntu:** 22.04 LTS | **Stack:** Apache + MySQL + PHP
