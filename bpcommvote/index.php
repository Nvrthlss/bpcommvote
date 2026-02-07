<?php
session_start();
include("auth.php");
include("utils.php");
include_once("userstorage.php");
include_once("projectstorage.php");
include_once("votestorage.php");

$user_storage = new UserStorage();
$auth = new Auth($user_storage);

if ($auth->is_authenticated() && isset($_POST['vote_action'])) {
    $project_id = $_POST['project_id'] ?? '';
    $action = $_POST['vote_action'] ?? '';

    $vs = new VoteStorage();
    $ps = new ProjectStorage();

    if ($action === 'vote') {
        $existing_vote = $vs->findOne([
            'user_id' => $auth->authenticated_user()['id'],
            'project_id' => $project_id
        ]);

        if (!$existing_vote) {
            $project = $ps->findById($project_id);

            if ($project) {
                $all_votes = $vs->findMany(function ($vote) use ($auth) {
                    return $vote['user_id'] === $auth->authenticated_user()['id'];
                });

                $category_votes = 0;
                foreach ($all_votes as $vote) {
                    $voted_project = $ps->findById($vote['project_id']);
                    if ($voted_project && $voted_project['category_id'] === $project['category_id']) {
                        $category_votes++;
                    }
                }

                if ($category_votes < 3) {
                    $vs->add([
                        'user_id' => $auth->authenticated_user()['id'],
                        'project_id' => $project_id,
                        'voted_at' => date('Y-m-d H:i:s')
                    ]);
                    setFlashMessage('Szavazat leadva!', 'success');
                } else {
                    setFlashMessage('Ebben a kategóriában már 3 szavazatot leadtál!', 'error');
                }
            }
        }
    } elseif ($action === 'unvote') {
        $vote = $vs->findOne([
            'user_id' => $auth->authenticated_user()['id'],
            'project_id' => $project_id
        ]);

        if ($vote) {
            $vs->delete($vote['id']);
            setFlashMessage('Szavazat visszavonva!', 'success');
        }
    }

    $selectedCategory = $_GET['category'] ?? '';
    redirect('index.php' . ($selectedCategory ? '?category=' . $selectedCategory : ''));
}

$ps = new ProjectStorage();
$vs = new VoteStorage();

$projects = $ps->findMany(function ($project) {
    return isset($project['status_id']) && $project['status_id'] === 2;
});

$selectedCategory = $_GET['category'] ?? '';

if ($selectedCategory !== '') {
    $projects = array_filter($projects, function ($p) use ($selectedCategory) {
        return isset($p['category_id']) && $p['category_id'] == $selectedCategory;
    });
}

$categories = [
    1 => 'Helyi kis projekt',
    2 => 'Helyi nagy projekt',
    3 => 'Esélyteremtő Budapest',
    4 => 'Zöld Budapest'
];

$user_votes = [];
$user_vote_map = [];

if ($auth->is_authenticated()) {
    $user_votes = $vs->findMany(function ($vote) use ($auth) {
        return $vote['user_id'] === $auth->authenticated_user()['id'];
    });

    foreach ($user_votes as $vote) {
        $user_vote_map[$vote['project_id']] = true;
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budapesti Közösségi Költségvetés</title>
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

        .user-info {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #f0f0f0;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .filter-section select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            margin-right: 10px;
        }

        .projects-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .category-group {
            margin-bottom: 40px;
        }

        .category-title {
            font-size: 20px;
            color: #667eea;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .project-item {
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .project-item:hover {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .project-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            text-decoration: none;
            flex: 1;
        }

        .project-title:hover {
            color: #667eea;
        }

        .project-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .vote-count {
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .vote-btn {
            padding: 8px 16px;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .vote-btn:hover {
            background: #667eea;
            color: white;
        }

        .vote-btn.voted {
            background: #667eea;
            color: white;
        }

        .vote-btn.voted:hover {
            background: #dc3545;
            border-color: #dc3545;
        }

        .vote-btn.disabled {
            border-color: #ccc;
            color: #999;
            cursor: not-allowed;
        }

        .vote-btn.disabled:hover {
            background: white;
            color: #999;
        }

        .flash-message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .flash-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .flash-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .no-projects {
            text-align: center;
            padding: 40px;
            color: #999;
        }
    </style>
</head>

<body>
    <header>
        <div class="header-content">
            <h1>Budapesti Közösségi Költségvetés</h1>
            <div class="user-info">
                <?php if ($auth->is_authenticated()): ?>
                    <span>Üdv, <?= htmlspecialchars($auth->authenticated_user()['username']) ?>!</span>
                    <a href="submit-project.php" class="btn btn-secondary">Új projekt</a>
                    <a href="logout.php" class="btn">Kijelentkezés</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary">Bejelentkezés</a>
                    <a href="register.php" class="btn">Regisztráció</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="container">
        <?php if ($flash): ?>
            <div class="flash-message flash-<?= $flash['type'] ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="filter-section">
            <form method="GET" style="display: flex; align-items: center;">
                <label for="category" style="margin-right: 10px; font-weight: 600;">Szűrés kategória szerint:</label>
                <select name="category" id="category" onchange="this.form.submit()">
                    <option value="">Összes kategória</option>
                    <?php foreach ($categories as $id => $name): ?>
                        <option value="<?= $id ?>" <?= $selectedCategory == $id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="projects-section">
            <?php if (empty($projects)): ?>
                <div class="no-projects">
                    <p>Még nincsenek közzétett projektek.</p>
                </div>
            <?php else: ?>
                <?php
                $groupedProjects = [];
                foreach ($projects as $project) {
                    $catId = $project['category_id'];
                    $catName = $categories[$catId] ?? 'Ismeretlen';

                    $votes = $vs->findMany(function ($vote) use ($project) {
                        return $vote['project_id'] === $project['id'];
                    });
                    $project['vote_count'] = count($votes);

                    $project['user_voted'] = isset($user_vote_map[$project['id']]);

                    $groupedProjects[$catName][] = $project;
                }

                $votes_per_category = [];
                if ($auth->is_authenticated()) {
                    foreach ($categories as $cat_id => $cat_name) {
                        $count = 0;
                        foreach ($user_votes as $vote) {
                            $voted_project = $ps->findById($vote['project_id']);
                            if ($voted_project && $voted_project['category_id'] == $cat_id) {
                                $count++;
                            }
                        }
                        $votes_per_category[$cat_id] = $count;
                    }
                }

                foreach ($groupedProjects as $categoryName => $categoryProjects):
                    $cat_id = array_search($categoryName, $categories);
                ?>
                    <div class="category-group">
                        <h2 class="category-title">
                            <?= htmlspecialchars($categoryName) ?>
                            <?php if ($auth->is_authenticated() && isset($votes_per_category[$cat_id])): ?>
                                <span style="font-size: 14px; color: #666; font-weight: normal;">
                                    (<?= $votes_per_category[$cat_id] ?>/3 szavazat leadva)
                                </span>
                            <?php endif; ?>
                        </h2>

                        <?php foreach ($categoryProjects as $project): ?>
                            <div class="project-item">
                                <div class="project-header">
                                    <a href="project.php?id=<?= $project['id'] ?>" class="project-title">
                                        <?= htmlspecialchars($project['title']) ?>
                                    </a>
                                    <div class="project-actions">
                                        <span class="vote-count">
                                            <?= $project['vote_count'] ?> szavazat
                                        </span>

                                        <?php if ($auth->is_authenticated()): ?>
                                            <form method="POST" style="margin: 0;">
                                                <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
                                                <?php if ($project['user_voted']): ?>
                                                    <button type="submit" name="vote_action" value="unvote"
                                                        class="vote-btn voted"
                                                        title="Szavazat visszavonása">
                                                        Szavaztál
                                                    </button>
                                                <?php else: ?>
                                                    <?php if ($votes_per_category[$cat_id] < 3): ?>
                                                        <button type="submit" name="vote_action" value="vote"
                                                            class="vote-btn"
                                                            title="Szavazás">
                                                            Szavazok
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="vote-btn disabled" disabled
                                                            title="Már 3 szavazatot leadtál ebben a kategóriában">
                                                            Max. szavazat
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>