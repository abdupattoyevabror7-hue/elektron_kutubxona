
<?php
require_once "auth.php";
require_once "../config.php";

if (empty($_SESSION["admin_csrf"])) {
    $_SESSION["admin_csrf"] = bin2hex(random_bytes(32));
}

$id = (int)($_GET["id"] ?? 0);

$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$book) {
    die("Kitob topilmadi!");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["admin_csrf"],
        $_POST["csrf_token"] ?? ""
    )) {
        $message = "Xavfsizlik tekshiruvi muvaffaqiyatsiz!";
    } else {

        $title = trim($_POST["title"] ?? "");
        $author = trim($_POST["author"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $description = trim($_POST["description"] ?? "");

        $pdfFile = $book["pdf_file"];
        $coverFile = $book["cover"];

        $newPdfPath = null;
        $newCoverPath = null;

        if ($title === "" || $author === "") {
            $message = "Kitob nomi va muallifini kiriting!";
        }

        // PDF faylni tekshirish
        if (
            $message === "" &&
            isset($_FILES["pdf_file"]) &&
            $_FILES["pdf_file"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["pdf_file"]["error"] !== UPLOAD_ERR_OK) {
                $message = "PDF yuklashda xatolik!";
            } elseif ($_FILES["pdf_file"]["size"] > 20 * 1024 * 1024) {
                $message = "PDF hajmi 20 MB dan oshmasligi kerak!";
            } else {

                $tmp = $_FILES["pdf_file"]["tmp_name"];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmp);

                $handle = fopen($tmp, "rb");
                $signature = $handle ? fread($handle, 5) : "";

                if ($handle) {
                    fclose($handle);
                }

                if ($mime !== "application/pdf" || $signature !== "%PDF-") {
                    $message = "Faqat haqiqiy PDF fayl tanlang!";
                } else {

                    $folder = __DIR__ . "/../uploads/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $pdfFile = bin2hex(random_bytes(16)) . ".pdf";
                    $newPdfPath = $folder . $pdfFile;

                    if (!move_uploaded_file($tmp, $newPdfPath)) {
                        $message = "PDF faylni saqlab bo'lmadi!";
                    }
                }
            }
        }

        // Muqova rasmini tekshirish
        if (
            $message === "" &&
            isset($_FILES["cover"]) &&
            $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["cover"]["error"] !== UPLOAD_ERR_OK) {
                $message = "Muqova yuklashda xatolik!";
            } elseif ($_FILES["cover"]["size"] > 5 * 1024 * 1024) {
                $message = "Muqova hajmi 5 MB dan oshmasligi kerak!";
            } else {

                $tmp = $_FILES["cover"]["tmp_name"];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmp);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $imageInfo = getimagesize($tmp);

                if (
                    !isset($allowed[$mime]) ||
                    $imageInfo === false
                ) {
                    $message = "Faqat JPG, PNG yoki WEBP rasm tanlang!";
                } else {

                    $folder = __DIR__ . "/../covers/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $coverFile = bin2hex(random_bytes(16)) .
                        "." . $allowed[$mime];

                    $newCoverPath = $folder . $coverFile;

                    if (!move_uploaded_file($tmp, $newCoverPath)) {
                        $message = "Muqova rasmini saqlab bo'lmadi!";
                    }
                }
            }
        }

        // Ma'lumotlarni saqlash
        if ($message === "") {

            try {

                $update = $conn->prepare(
                    "UPDATE books
                     SET title = ?, author = ?, category = ?,
                         description = ?, pdf_file = ?, cover = ?
                     WHERE id = ?"
                );

                $update->execute([
                    $title,
                    $author,
                    $category,
                    $description,
                    $pdfFile,
                    $coverFile,
                    $id
                ]);

                // Eski PDF faylni o'chirish
                if ($newPdfPath !== null && !empty($book["pdf_file"])) {
                    $oldPath = __DIR__ . "/../uploads/" .
                        basename($book["pdf_file"]);

                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                // Eski muqovani o'chirish
                if ($newCoverPath !== null && !empty($book["cover"])) {
                    $oldPath = __DIR__ . "/../covers/" .
                        basename($book["cover"]);

                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                header("Location: index.php");
                exit;

            } catch (PDOException $e) {

                if ($newPdfPath !== null && is_file($newPdfPath)) {
                    unlink($newPdfPath);
                }

                if ($newCoverPath !== null && is_file($newCoverPath)) {
                    unlink($newCoverPath);
                }

                $message = "Ma'lumotni yangilashda xatolik!";
            }
        }

        // Xatolik bo'lsa, yangi fayllarni tozalash
        if ($message !== "") {
            if ($newPdfPath !== null && is_file($newPdfPath)) {
                unlink($newPdfPath);
            }

            if ($newCoverPath !== null && is_file($newCoverPath)) {
                unlink($newCoverPath);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kitobni tahrirlash | E-KITOB</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px 15px;
    background: #071426;
    color: white;
    font-family: Arial, sans-serif;
}

.container {
    max-width: 550px;
    margin: 30px auto;
    padding: 30px;
    background: #10243f;
    border: 1px solid #244466;
    border-radius: 14px;
}

h1 {
    color: #38bdf8;
    text-align: center;
    margin-bottom: 25px;
}

label {
    color: #bdcde0;
    display: block;
}

input, textarea {
    width: 100%;
    padding: 13px;
    margin: 10px 0 18px;
    border: 1px solid #355575;
    border-radius: 7px;
    background: #071426;
    color: white;
}

input[type="file"] {
    background: #0b1c32;
}

button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 7px;
    background: #0284c7;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #0369a1;
}

.message {
    color: #fca5a5;
    text-align: center;
    margin-bottom: 20px;
}

.current-cover {
    display: block;
    max-width: 180px;
    max-height: 220px;
    object-fit: contain;
    margin: 10px auto 20px;
    border-radius: 8px;
    background: #071426;
    padding: 8px;
}

a {
    display: block;
    margin-top: 20px;
    text-align: center;
    color: #38bdf8;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

<h1>✏️ Kitobni tahrirlash</h1>

<?php if ($message !== ""): ?>
<p class="message">
    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
</p>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION["admin_csrf"], ENT_QUOTES, "UTF-8") ?>">

<label>Kitob nomi</label>
<input type="text" name="title"
value="<?= htmlspecialchars($book["title"], ENT_QUOTES, "UTF-8") ?>"
required>

<label>Muallif</label>
<input type="text" name="author"
value="<?= htmlspecialchars($book["author"], ENT_QUOTES, "UTF-8") ?>"
required>

<label>Kategoriya</label>
<input type="text" name="category"
value="<?= htmlspecialchars($book["category"] ?? "", ENT_QUOTES, "UTF-8") ?>">

<label>Kitob haqida</label>
<textarea name="description" rows="4"><?= htmlspecialchars($book["description"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>

<label>Hozirgi muqova</label>

<?php if (!empty($book["cover"])): ?>
<img class="current-cover"
src="../covers/<?= rawurlencode(basename($book["cover"])) ?>"
alt="Kitob muqovasi">
<?php else: ?>
<p>Hozircha muqova mavjud emas.</p>
<?php endif; ?>

<label>Yangi muqova rasmi (ixtiyoriy)</label>
<input type="file" name="cover"
accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

<label>Yangi PDF fayl (ixtiyoriy)</label>
<input type="file" name="pdf_file"
accept=".pdf,application/pdf">

<button type="submit">💾 O'zgarishlarni saqlash</button>

</form>

<a href="index.php">← Admin panelga qaytish</a>

</div>

</body>
</html>
