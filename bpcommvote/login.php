<?php
session_start();
include("auth.php");
include("utils.php");
include_once("userstorage.php");

function validate($post, &$data, &$errors): bool
{
  $data = [
    'username' => trim($post["username"] ?? ''),
    'password' => $post["password"] ?? '',
  ];

  if ($data['username'] === "") {
    $errors["username"] = "A felhasználónév megadása kötelező!";
  }

  if ($data['password'] === "") {
    $errors["password"] = "A jelszó megadása kötelező!";
  }

  return count($errors) === 0;
}

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

if ($auth->is_authenticated()) {
  redirect("index.php");
}

$data = [];
$errors = [];

if (count($_POST) > 0) {
  if (validate($_POST, $data, $errors)) {
    $auth_user = $auth->authenticate($data['username'], $data['password']);

    if (!$auth_user) {
      $errors['global'] = 'Hibás felhasználónév vagy jelszó!';
    } else {
      $auth->login($auth_user);
      redirect("index.php");
    }
  }
}
?>
<!DOCTYPE html>
<html lang="hu">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bejelentkezés - Budapesti Közösségi Költségvetés</title>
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

    .global-error,
    .global-success {
      padding: 10px;
      border-radius: 5px;
      margin-bottom: 20px;
      border: 1px solid;
    }

    .global-error {
      background: #fee;
      color: #c33;
      border-color: #fcc;
    }

    .global-success {
      background: #d4edda;
      color: #155724;
      border-color: #c3e6cb;
    }

    .links {
      text-align: center;
      margin-top: 20px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .links a {
      color: #667eea;
      text-decoration: none;
    }

    .links a:hover {
      text-decoration: underline;
    }
  </style>
</head>

<body>
  <div class="container">
    <h1>Bejelentkezés</h1>

    <?php
    $flash = getFlashMessage();
    if ($flash):
    ?>
      <div class="global-<?= $flash['type'] ?>">
        <?= htmlspecialchars($flash['message']) ?>
      </div>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
      <div class="global-error"><?= htmlspecialchars($errors['global']) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="form-group">
        <label for="username">Felhasználónév:</label>
        <input type="text" name="username" id="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        <?php if (isset($errors['username'])): ?>
          <div class="error"><?= htmlspecialchars($errors['username']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password">Jelszó:</label>
        <input type="password" name="password" id="password" required>
        <?php if (isset($errors['password'])): ?>
          <div class="error"><?= htmlspecialchars($errors['password']) ?></div>
        <?php endif; ?>
      </div>

      <button type="submit">Bejelentkezés</button>
    </form>

    <div class="links">
      <span>Nincs még fiókod? <a href="register.php">Regisztrálj itt!</a></span>
      <a href="index.php">← Vissza a főoldalra</a>
    </div>
  </div>
</body>

</html>