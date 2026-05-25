<?php
include('db.php');
session_start();
if (!isset($_SESSION['admin']) || !$_SESSION['admin']) die('Доступ запрещён.');

// Обработка изменения статуса
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_id'], $_POST['status'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $con->real_escape_string($_POST['status']);
    $con->query("UPDATE request SET status='$new_status' WHERE id=$request_id");
    
    $params = $_GET;
    $params['toast'] = "Статус заявки #$request_id изменён на «$new_status »";
    unset($params['toast']);
    $query_string = http_build_query($params);
    header("Location: admin.php?" . $query_string);
    exit;
}

// Получение параметров
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';
$allowed_sort = ['id', 'login', 'date', 'status'];
if (!in_array($sort, $allowed_sort)) $sort = 'id';

$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';
$where = [];
if ($filter_status !== '') {
    $status_esc = $con->real_escape_string($filter_status);
    $where[] = "request.status = '$status_esc'";
}
if ($filter_date !== '') {
    $date_esc = $con->real_escape_string($filter_date);
    $where[] = "DATE(request.date) = '$date_esc'";
}
$where_sql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$count_query = $con->query("SELECT COUNT(*) as cnt FROM request INNER JOIN users ON request.user_id = users.id $where_sql");
$total_rows = $count_query->fetch_assoc()['cnt'];
$total_pages = ceil($total_rows / $limit);

$sort_map = [
    'id' => 'request.id',
    'login' => 'users.login',
    'date' => 'request.date',
    'status' => 'request.status'
];
$order_by = $sort_map[$sort] . " $order";
$query = $con->query("SELECT request.*, users.login, users.fullname 
                      FROM request 
                      INNER JOIN users ON request.user_id = users.id 
                      $where_sql
                      ORDER BY $order_by
                      LIMIT $limit OFFSET $offset");
if (!$query) die('query error: ' . $con->error);

$toast_message = isset($_GET['toast']) ? htmlspecialchars(urldecode($_GET['toast'])) : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель администратора</title>
    <style>
        @font-face {
            font-family: 'Roboto';
            src: url('fonts/Roboto-Regular.ttf') format('truetype');
            font-weight: 400;
        }
        @font-face {
            font-family: 'Roboto';
            src: url('fonts/Roboto-Bold.ttf') format('truetype');
            font-weight: 700;
        }
        @font-face {
            font-family: 'Roboto';
            src: url('fonts/Roboto-Light.ttf') format('truetype');
            font-weight: 300;
        }
        :root {
            --gray-dark: #343A40;
            --gray-light: #CED4DA;
            --green: #28A745;
            --white: #FFFFFF;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Roboto', sans-serif;
            background-color: var(--gray-light);
            padding: 80px 20px 80px 20px;
            color: var(--gray-dark);
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: var(--white);
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            font-size: 36px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid var(--gray-light);
            padding: 10px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: var(--gray-light);
            font-weight: 700;
        }
        th a {
            color: var(--gray-dark);
            text-decoration: none;
            display: block;
        }
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
            margin-bottom: 20px;
            background: var(--gray-light);
            padding: 15px;
            border-radius: 6px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-weight: 700;
            margin-bottom: 5px;
        }
        select, input[type="date"], button {
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid var(--gray-dark);
            font-family: inherit;
        }
        button {
            background-color: var(--green);
            color: var(--white);
            cursor: pointer;
            border: none;
            font-weight: 700;
        }
        button.reset {
            background-color: var(--gray-dark);
        }
        .pagination {
            margin-top: 20px;
            text-align: center;
        }
        .pagination a, .pagination span {
            display: inline-block;
            padding: 8px 12px;
            margin: 0 4px;
            border: 1px solid var(--gray-light);
            background: var(--white);
            text-decoration: none;
            color: var(--green);
        }
        .pagination .active {
            background: var(--green);
            color: var(--white);
            border-color: var(--green);
        }
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--green);
            color: var(--white);
            padding: 12px 20px;
            border-radius: 5px;
            z-index: 1000;
            animation: fadeout 3s forwards;
        }
        @keyframes fadeout {
            0% { opacity: 1; }
            70% { opacity: 1; }
            100% { opacity: 0; visibility: hidden; }
        }
        .status-form {
            display: inline-flex;
            gap: 5px;
            align-items: center;
            flex-wrap: wrap;
        }
        .status-form select {
            padding: 5px;
        }
        .status-form button {
            padding: 5px 10px;
            font-size: 12px;
        }
        .logo {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 100;
        }
        .logo img {
            max-height: 50px;
            width: auto;
        }
        .social-icons {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 100;
            display: flex;
            gap: 15px;
        }
        .social-icons {
    position: fixed;
    bottom: 20px;
    left: 20px;
    z-index: 100;
}
.social-img {
    max-width: 120px;  /* или любой нужный размер */
    height: auto;
    display: block;
}
    </style>
</head>
<body>
    <div class="logo">
        <img src="assets/1282150.png" alt="Логотип">
    </div>
   <div class="social-icons">
    <a href="#"><img src="social/soc.png" alt="Соцсети" class="social-img"></a>
</div>

    <div class="container">
        <h1>Панель администратора</h1>
        <p>Управление заявками пользователей</p>

        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label>Статус</label>
                <select name="status">
                    <option value="">Все</option>
                    <option value="Новая" <?= $filter_status == 'Новая' ? 'selected' : '' ?>>Новая</option>
                    <option value="Мероприятие назначено" <?= $filter_status == 'Мероприятие назначено' ? 'selected' : '' ?>>Мероприятие назначено</option>
                    <option value="Мероприятие завершено" <?= $filter_status == 'Мероприятие завершено' ? 'selected' : '' ?>>Мероприятие завершено</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Дата (ГГГГ-ММ-ДД)</label>
                <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
            </div>
            <div class="filter-group">
                <button type="submit">Применить</button>
            </div>
            <div class="filter-group">
                <a href="admin.php"><button type="button" class="reset">Сбросить</button></a>
            </div>
            <input type="hidden" name="sort" value="<?= $sort ?>">
            <input type="hidden" name="order" value="<?= $order ?>">
            <input type="hidden" name="page" value="<?= $page ?>">
        </form>

        <table>
            <thead>
                <tr>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'id', 'order'=>($sort=='id' && $order=='ASC' ? 'desc' : 'asc'), 'page'=>1])) ?>">ID</a></th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'login', 'order'=>($sort=='login' && $order=='ASC' ? 'desc' : 'asc'), 'page'=>1])) ?>">Пользователь</a></th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'date', 'order'=>($sort=='date' && $order=='ASC' ? 'desc' : 'asc'), 'page'=>1])) ?>">Дата заявки</a></th>
                    <th>Услуга</th>
                    <th>Оплата</th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'status', 'order'=>($sort=='status' && $order=='ASC' ? 'desc' : 'asc'), 'page'=>1])) ?>">Статус</a></th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $query->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['login']) ?><br><small><?= htmlspecialchars($row['fullname']) ?></small></td>
                    <td><?= date('d.m.Y H:i', strtotime($row['date'])) ?></td>
                    <td><?= htmlspecialchars($row['curses']) ?></td>
                    <td><?= htmlspecialchars($row['payment']) ?></td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td>
                        <form method="POST" action="" class="status-form" onsubmit="return confirm('Изменить статус заявки №<?= $row['id'] ?>?')">
                            <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
                            <select name="status">
                                <option <?= $row['status'] == 'Новая' ? 'selected' : '' ?>>Новая</option>
                                <option <?= $row['status'] == 'Мероприятие назначено' ? 'selected' : '' ?>>Мероприятие назначено</option>
                                <option <?= $row['status'] == 'Мероприятие завершено' ? 'selected' : '' ?>>Мероприятие завершено</option>
                            </select>
                            <button type="submit">Сохранить</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if($query->num_rows == 0): ?>
                <tr><td colspan="7" style="text-align:center;">Заявок не найдено</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page-1])) ?>">← Пред.</a>
            <?php endif; ?>
            <?php for($i=1; $i<=$total_pages; $i++): ?>
                <?php if($i == $page): ?>
                    <span class="active"><?= $i ?></span>
                <?php else: ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if($page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page+1])) ?>">След. →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if($toast_message): ?>
    <div class="toast" id="toast"><?= $toast_message ?></div>
    <script> setTimeout(() => { const toast = document.getElementById('toast'); if(toast) toast.remove(); }, 3000); </script>
    <?php endif; ?>
</body>
</html>