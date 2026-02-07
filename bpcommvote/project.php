<?php
session_start();
include("auth.php");
include("utils.php");
include_once("userstorage.php");
include_once("projectstorage.php");
include_once("votestorage.php");

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

if (!isset($_GET["id"])) {
    redirect("index.php");
}

$id = $_GET["id"];
$ps = new ProjectStorage();
$project = $ps->findById($id);

if (!$project) {
    setFlashMessage('A projekt nem található!', 'error');
    redirect("index.php");
}

$categories = [
    1 => 'Helyi kis projekt',
    2 => 'Helyi nagy projekt',
    3 => 'Esélyteremtő Budapest',
    4 => 'Zöld Budapest'
];

$project['category_name'] = $categories[$project['category_id']] ?? 'Ismeretlen';

$owner = $user_storage->findById($project['owner_id']);
$project['username'] = $owner['username'] ?? 'Ismeretlen';

$vs = new VoteStorage();
$votes = $vs->findMany(function ($vote) use ($id) {
    return isset($vote['project_id']) && $vote['project_id'] === $id;
});
$project['vote_count'] = count($votes);
?>
<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($project['title']) ?>Budapesti Közösségi Költségvetés</title>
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
            display: inline-block;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #f0f0f0;
        }

        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .project-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .project-title {
            font-size: 32px;
            color: #333;
            margin-bottom: 20px;
        }

        .project-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
        }

        .project-image {
            width: 100%;
            max-height: 400px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .project-description {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 30px;
            white-space: pre-wrap;
        }

        .vote-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .vote-count {
            font-size: 24px;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 10px;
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
        <div class="project-container">
            <h2 class="project-title"><?= htmlspecialchars($project['title']) ?></h2>

            <div class="project-meta">
                <div class="meta-item">
                    <strong>Kategória:</strong> <?= htmlspecialchars($project['category_name']) ?>
                </div>
                <div class="meta-item">
                    <strong>Irányítószám:</strong> <?= htmlspecialchars($project['postal_code']) ?>
                </div>
                <div class="meta-item">
                    <strong>Beküldő:</strong> <?= htmlspecialchars($project['username']) ?>
                </div>
                <div class="meta-item">
                    <strong>Beküldve:</strong> <?= date('Y. m. d.', strtotime($project['submitted_at'])) ?>
                </div>
                <?php if ($project['approved_at']): ?>
                    <div class="meta-item">
                        <strong>Közzétéve:</strong> <?= date('Y. m. d.', strtotime($project['approved_at'])) ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($project['image']): ?>
                <img src="<?= htmlspecialchars($project['image']) ?>" alt="Projekt kép" class="project-image">
            <?php endif; ?>

            <div class="project-description">
                <?= htmlspecialchars($project['description']) ?>
            </div>

            <div class="vote-section">
                <div class="vote-count"><?= $project['vote_count'] ?> szavazat</div>
            </div>
        </div>
    </div>
</body>

</html>