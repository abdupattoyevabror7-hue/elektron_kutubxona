
<?php
require_once "auth.php";
require_once "../config.php";

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    if (!hash_equals($_SESSION['admin_csrf'], $_POST['csrf_token'] ?? '')) {
        die("Xavfsizlik tekshiruvidan o'tilmadi!");
    }

    $id = (int)$_POST["delete_id"];

    $stmt = $conn->prepare("SELECT pdf_file, cover FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($book) {
        $delete = $conn->prepare("DELETE FROM books WHERE id = ?");
        $delete->execute([$id]);

        if (!empty($book["pdf_file"])) {
            $path = __DIR__ . "/../uploads/" . basename($book["pdf_file"]);
            if (is_file($path)) unlink($path);
        }

        if (!empty($book["cover"])) {
            $path = __DIR__ . "/../covers/" . basename($book["cover"]);
            if (is_file($path)) unlink($path);
        }

        $message = "Kitob muvaffaqiyatli o'chirildi!";
    }
}

$totalBooks = (int)$conn->query("SELECT COUNT(*) FROM books")->fetchColumn();

$totalCategories = (int)$conn->query(
    "SELECT COUNT(DISTINCT category) FROM books
     WHERE category IS NOT NULL AND category != ''"
)->fetchColumn();

$totalPDF = (int)$conn->query(
    "SELECT COUNT(*) FROM books WHERE pdf_file IS NOT NULL AND pdf_file != ''"
)->fetchColumn();

$totalCovers = (int)$conn->query(
    "SELECT COUNT(*) FROM books WHERE cover IS NOT NULL AND cover != ''"
)->fetchColumn();

$totalViews = (int)$conn->query(
    "SELECT COALESCE(SUM(views), 0) FROM books"
)->fetchColumn();

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$categoryStmt = $conn->query(
    "SELECT DISTINCT category FROM books
     WHERE category IS NOT NULL AND category != ''
     ORDER BY category ASC"
);
$categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (title LIKE ? OR author LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
}

if ($category !== '') {
    $sql .= " AND category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | E-KITOB</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #071426;
    color: white;
}

header {
    background: #10243f;
    padding: 23px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid #244466;
}

header h1 {
    color: #38bdf8;
    font-size: 25px;
}

header nav {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

header a {
    color: white;
    text-decoration: none;
}

header a:hover {
    color: #38bdf8;
}

.container {
    padding: 40px 8%;
}

.heading {
    margin-bottom: 25px;
}

.heading p {
    color: #94a3b8;
    margin-top: 8px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.stats {
    background: linear-gradient(145deg, #102b4b, #10243f);
    border: 1px solid #244466;
    border-radius: 14px;
    padding: 25px;
    transition: 0.3s;
}

.stats:hover {
    transform: translateY(-5px);
    border-color: #38bdf8;
}

.stats p {
    color: #bdcde0;
    font-size: 14px;
}

.stats h2 {
    color: #38bdf8;
    font-size: 34px;
    margin-top: 15px;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 30px;
}

.add-btn {
    display: inline-block;
    background: #0284c7;
    color: white;
    padding: 13px 19px;
    border-radius: 8px;
    text-decoration: none;
}

.add-btn:hover {
    background: #0369a1;
}

.search-box {
    background: #10243f;
    border: 1px solid #244466;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.search-form {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.search-form input,
.search-form select {
    padding: 13px;
    border: 1px solid #355575;
    border-radius: 7px;
    background: #071426;
    color: white;
    min-width: 200px;
    flex: 1;
}

.search-form button {
    background: #0284c7;
    border: none;
    color: white;
    padding: 13px 22px;
    border-radius: 7px;
    cursor: pointer;
}

.search-form button:hover {
    background: #0369a1;
}

.table-title {
    margin-bottom: 20px;
}

.table-wrapper {
    overflow-x: auto;
    border-radius: 12px;
    border: 1px solid #244466;
}

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
    background: #10243f;
}

th, td {
    padding: 16px;
    border-bottom: 1px solid #244466;
    text-align: left;
}

th {
    color: #38bdf8;
    background: #142e4d;
}

td {
    color: #dbeafe;
}

tr:hover td {
    background: #163454;
}

.edit-btn, .delete-btn {
    display: inline-block;
    color: white;
    border: none;
    padding: 9px 12px;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    margin: 3px;
}

.edit-btn {
    background: #0284c7;
}

.delete-btn {
    background: #dc2626;
}

.message {
    color: #4ade80;
    margin-bottom: 20px;
    background: #123b32;
    padding: 13px;
    border-radius: 8px;
}

.empty {
    padding: 25px;
    color: #bdcde0;
    background: #10243f;
    border-radius: 10px;
}

footer {
    text-align: center;
    padding: 25px;
    color: #94a3b8;
    border-top: 1px solid #244466;
}

@media(max-width: 700px) {
    .container {
        padding: 25px 15px;
    }

    header {
        padding: 20px;
    }

    .search-form {
        flex-direction: column;
    }

    .search-form input,
    .search-form select {
        width: 100%;
    }
}
</style>
</head>

<body>

<header>
    <h1>📚 E-KITOB ADMIN</h1>

    <nav>
        <a href="../index.php">🌐 Saytni ko'rish</a>
        <a href="reviews.php">💬 Izohlar</a>
        <a href="logout.php">🚪 Chiqish</a>
    </nav>
</header>

<div class="container">

    <div class="heading">
        <h2>📊 Boshqaruv paneli</h2>
        <p>Elektron kutubxona statistikasi va boshqaruvi</p>
    </div>

    <div class="stats-grid">

        <div class="stats">
            <p>📚 Jami kitoblar</p>
            <h2><?= $totalBooks ?></h2>
        </div>

        <div class="stats">
            <p>📂 Kategoriyalar</p>
            <h2><?= $totalCategories ?></h2>
        </div>

        <div class="stats">
            <p>📄 PDF fayllar</p>
            <h2><?= $totalPDF ?></h2>
        </div>

        <div class="stats">
            <p>🖼 Muqovali kitoblar</p>
            <h2><?= $totalCovers ?></h2>
        </div>

        <div class="stats">
            <p>👁 Jami ko'rishlar</p>
            <h2><?= $totalViews ?></h2>
        </div>

    </div>

    <div class="actions">
        <a class="add-btn" href="add.php">＋ Yangi kitob qo'shish</a>
        <a class="add-btn" href="reviews.php">💬 Izohlarni boshqarish</a>
    </div>

    <?php if ($message !== ''): ?>
        <p class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <h2 class="table-title">📖 Kitoblar ro'yxati</h2>

    <div class="search-box">
        <form class="search-form" method="GET" action="index.php">

            <input
                type="text"
                name="search"
                placeholder="Kitob yoki muallifni qidirish..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            >

            <select name="category">
                <option value="">Barcha kategoriyalar</option>

                <?php foreach ($categories as $cat): ?>
                    <option
                        value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $category === $cat ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">🔍 Qidirish</button>
        </form>
    </div>

    <?php if (count($books) > 0): ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kitob nomi</th>
                        <th>Muallif</th>
                        <th>Kategoriya</th>
                        <th>PDF</th>
                        <th>Ko'rishlar</th>
                        <th>Amallar</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td><?= (int)$book['id'] ?></td>

                        <td>
                            <?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book['category'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= !empty($book['pdf_file']) ? "Mavjud" : "Yo'q" ?>
                        </td>

                        <td>👁 <?= (int)$book['views'] ?></td>

                        <td>
                            <a class="edit-btn"
                               href="edit.php?id=<?= (int)$book['id'] ?>">
                                ✏️ Tahrirlash
                            </a>

                            <form method="POST"
                                  style="display:inline"
                                  onsubmit="return confirm('Kitobni o‘chirmoqchimisiz?');">

                                <input type="hidden"
                                       name="delete_id"
                                       value="<?= (int)$book['id'] ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['admin_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                                <button class="delete-btn" type="submit">
                                    🗑 O'chirish
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>

        <p class="empty">🔎 Bunday kitob topilmadi.</p>

    <?php endif; ?>

</div>

<footer>
    © 2026 E-KITOB | Admin boshqaruv tizimi
</footer>

</body>
</html>
