<?php
session_start();
include_once('auth.php');
include_once('userstorage.php');
include('utils.php');

function validate($post, &$data, &$errors): bool
{
  $data = [
    'username' => trim($post['username'] ?? ''),
    'password' => $post['password'] ?? '',
    'password2' => $post['password2'] ?? '',
    'email' => trim($post['email'] ?? ''),
  ];

  if ($data['username'] === '') {
    $errors['username'] = 'A felhasználónév megadása kötelező!';
  } elseif (strpos($data['username'], ' ') !== false) {
    $errors['username'] = 'A felhasználónévben nem lehet szóköz!';
  }

  if ($data['email'] === '') {
    $errors['email'] = 'Az e-mail cím megadása kötelező!';
  } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Az e-mail cím formátuma nem megfelelő!';
  }

  if ($data['password'] === '') {
    $errors['password'] = 'A jelszó megadása kötelező!';
  } elseif (strlen($data['password']) < 8) {
    $errors['password'] = 'A jelszónak legalább 8 karakter hosszúnak kell lennie!';
  } elseif (!preg_match('/[a-z]/', $data['password'])) {
    $errors['password'] = 'A jelszónak tartalmaznia kell kisbetűt!';
  } elseif (!preg_match('/[A-Z]/', $data['password'])) {
    $errors['password'] = 'A jelszónak tartalmaznia kell nagybetűt!';
  } elseif (!preg_match('/[0-9]/', $data['password'])) {
    $errors['password'] = 'A jelszónak tartalmaznia kell számot!';
  }

  if ($data['password'] !== $data['password2']) {
    $errors['password2'] = 'A két jelszó nem egyezik meg!';
  }

  return count($errors) === 0;
}

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

if ($auth->is_authenticated()) {
  redirect("index.php");
}

$errors = [];
$data = [];

if (count($_POST) > 0) {
  if (validate($_POST, $data, $errors)) {
    if ($auth->user_exists($data['username'])) {
      $errors['global'] = "A felhasználónév már foglalt!";
    } else {
      $auth->register($data);
      setFlashMessage('Sikeres regisztráció! Most már bejelentkezhetsz.', 'success');
      redirect('login.php');
    }
  }
}
?>
<!DOCTYPE html>
<html lang="hu">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Regisztráció - Budapesti Közösségi Költségvetés</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI';
      background: #667eea;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }

    .container {
      background: white;
      border-radius: 10px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
      padding: 40px;
      max-width: 500px;
      width: 100%;
    }

    h1 {
      color: #667eea;
      margin-bottom: 30px;
      text-align: center;
    }

    .form-group {
      margin-bottom: 20px;
    }

    label {
      display: block;
      margin-bottom: 5px;
      color: #555;
      font-weight: 500;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
      width: 100%;
      padding: 12px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 14px;
    }

    input:focus {
      outline: none;
      border-color: #667eea;
    }

    button {
      width: 100%;
      padding: 12px;
      background: #667eea;
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
    }

    button:hover {
      background: #5568d3;
    }

    .error {
      color: #c33;
      font-size: 14px;
      margin-top: 5px;
    }

    .global-error {
      background: #fee;
      color: #c33;
      padding: 10px;
      border-radius: 5px;
      margin-bottom: 20px;
      border: 1px solid #fcc;
    }

    .back-link {
      text-align: center;
      margin-top: 20px;
    }

    .back-link a {
      color: #667eea;
      text-decoration: none;
    }
  </style>
</head>

<body>
  <div class="container">
    <h1>Regisztráció</h1>

    <?php if (isset($errors['global'])): ?>
      <div class="global-error"><?= $errors['global'] ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="form-group">
        <label for="username">Felhasználónév:</label>
        <input type="text" name="username" id="username" value="<?= $_POST['username'] ?? '' ?>" required>
        <?php if (isset($errors['username'])): ?>
          <div class="error"><?= $errors['username'] ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="email">E-mail cím:</label>
        <input type="email" name="email" id="email" value="<?= $_POST['email'] ?? '' ?>" required>
        <?php if (isset($errors['email'])): ?>
          <div class="error"><?= $errors['email'] ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password">Jelszó:</label>
        <input type="password" name="password" id="password" required>
        <?php if (isset($errors['password'])): ?>
          <div class="error"><?= $errors['password'] ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password2">Jelszó megerősítése:</label>
        <input type="password" name="password2" id="password2" required>
        <?php if (isset($errors['password2'])): ?>
          <div class="error"><?= $errors['password2'] ?></div>
        <?php endif; ?>
      </div>

      <button type="submit">Regisztráció</button>
    </form>

    <div class="back-link">
      <a href="login.php">Vissza a bejelentkezéshez</a>
    </div>
  </div>
</body>

</html>