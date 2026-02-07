<?php
session_start();
include("auth.php");
include("utils.php");
include_once("userstorage.php");
include_once("projectstorage.php");

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

if (!$auth->is_authenticated()) {
    redirect("login.php");
}

function validate($post, &$data, &$errors): bool
{
    $data = $post;

    $title = trim($post['title'] ?? '');
    if ($title === '') {
        $errors['title'] = 'A cím nem lehet üres!';
    } elseif (strlen($title) < 10) {
        $errors['title'] = 'A címnek legalább 10 karakter hosszúnak kell lennie!';
    } else {
        $data['title'] = filter_var($title, FILTER_SANITIZE_SPECIAL_CHARS);
    }

    $description = trim($post['description'] ?? '');
    if ($description === '') {
        $errors['description'] = 'A leírás nem lehet üres!';
    } elseif (strlen($description) < 150) {
        $errors['description'] = 'A leírásnak legalább 150 karakter hosszúnak kell lennie!';
    } else {
        $data['description'] = filter_var($description, FILTER_SANITIZE_SPECIAL_CHARS);
    }

    $category_id = $post['category_id'] ?? '';
    if (empty($category_id) || !in_array($category_id, ['1', '2', '3', '4'])) {
        $errors['category_id'] = 'Érvényes kategóriát kell választani!';
    } else {
        $data['category_id'] = (int)$category_id;
    }

    $postal_code = trim($post['postal_code'] ?? '');
    if ($postal_code === '') {
        $errors['postal_code'] = 'Az irányítószám megadása kötelező!';
    } elseif (!preg_match('/^\d{4}$/', $postal_code)) {
        $errors['postal_code'] = 'Az irányítószámnak 4 számjegyből kell állnia!';
    } else {
        $data['postal_code'] = $postal_code;
    }

    $image = trim($post['image'] ?? '');
    if ($image !== '' && !filter_var($image, FILTER_VALIDATE_URL)) {
        $errors['image'] = 'A kép URL-je nem megfelelő formátumú!';
    } else {
        $data['image'] = $image;
    }

    return count($errors) === 0;
}

$categories = [
    1 => 'Helyi kis projekt',
    2 => 'Helyi nagy projekt',
    3 => 'Esélyteremtő Budapest',
    4 => 'Zöld Budapest'
];

$errors = [];
$data = [];

if (count($_POST) > 0) {
    if (validate($_POST, $data, $errors)) {
        $ps = new ProjectStorage();
        $ps->add([
            'title' => $data['title'],
            'description' => $data['description'],
            'category_id' => $data['category_id'],
            'postal_code' => $data['postal_code'],
            'image' => $data['image'] ?: null,
            'owner_id' => $auth->authenticated_user()['id'],
            'status_id' => 2,
            'submitted_at' => date('Y-m-d H:i:s'),
            'approved_at' => date('Y-m-d H:i:s')
        ]);

        setFlashMessage('A projekt sikeresen beküldve és közzétéve!', 'success');
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Új projekt beküldése - Budapesti Közösségi Költségvetés</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI';
            background: #f5f5f5;
            color: #333;
        }

        header {
            background: #667eea;
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        h1 {
            font-size: 24px;
        }

        .btn {
            padding: 10px 20px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #f0f0f0;
        }

        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .form-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #667eea;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        input[type="text"],
        input[type="url"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }

        textarea {
            min-height: 150px;
            resize: vertical;
        }

        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
        }

        .char-counter {
            text-align: right;
            color: #999;
            font-size: 12px;
            margin-top: 5px;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .submit-btn:hover {
            background: #5568d3;
        }

        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
        }

        .back-link {
            margin-top: 20px;
            text-align: center;
        }

        .back-link a {
            color: #667eea;
            text-decoration: none;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <header>
        <div class="header-content">
            <h1>Budapesti Közösségi Költségvetés</h1>
            <a href="index.php" class="btn">Vissza a főoldalra</a>
        </div>
    </header>

    <div class="container">
        <div class="form-container">
            <h2>Új projekt beküldése</h2>

            <?php if (!empty($errors)): ?>
                <div class="error">
                    <strong>Hibák:</strong>
                    <ul style="margin: 10px 0 0 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="title">Projekt címe *</label>
                    <input type="text" id="title" name="title" required
                        value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                        onkeyup="updateCounter('title', 'title-counter', 10)">
                    <div class="char-counter" id="title-counter"></div>
                </div>

                <div class="form-group">
                    <label for="description">Projekt leírása *</label>
                    <textarea id="description" name="description" required
                        onkeyup="updateCounter('description', 'desc-counter', 150)"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    <div class="char-counter" id="desc-counter"></div>
                </div>

                <div class="form-group">
                    <label for="category_id">Kategória *</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Válassz kategóriát...</option>
                        <?php foreach ($categories as $id => $name): ?>
                            <option value="<?= $id ?>"
                                <?= (isset($_POST['category_id']) && $_POST['category_id'] == $id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category_id'])): ?>
                        <div class="char-counter" style="color: #c33;"><?= $errors['category_id'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="postal_code">Irányítószám *</label>
                    <input type="text" id="postal_code" name="postal_code" required
                        placeholder="pl. 1011"
                        value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="image">Kép URL (opcionális)</label>
                    <input type="url" id="image" name="image"
                        placeholder="https://example.com/image.jpg"
                        value="<?= htmlspecialchars($_POST['image'] ?? '') ?>">
                </div>

                <button type="submit" class="submit-btn">Projekt beküldése</button>
            </form>

            <div class="back-link">
                <a href="index.php">Vissza a főoldalra</a>
            </div>
        </div>
    </div>

    <script>
        function updateCounter(fieldId, counterId, minLength) {
            const field = document.getElementById(fieldId);
            const counter = document.getElementById(counterId);
            const length = field.value.length;

            if (length < minLength) {
                counter.textContent = `Még ${minLength - length} karakter szükséges (minimum ${minLength})`;
                counter.style.color = '#c33';
            } else {
                counter.textContent = `${length} karakter`;
                counter.style.color = '#3c3';
            }
        }

        window.onload = function() {
            updateCounter('title', 'title-counter', 10);
            updateCounter('description', 'desc-counter', 150);
        };
    </script>
</body>

</html>