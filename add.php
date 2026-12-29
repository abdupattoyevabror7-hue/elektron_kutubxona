
<?php
require_once "auth.php";
require_once "../config.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($title === "" || $author === "") {
        $message = "Kitob nomi va muallifini kiriting!";
    } elseif (!isset($_FILES["pdf_file"]) || $_FILES["pdf_file"]["error"] !== UPLOAD_ERR_OK) {
        $message = "PDF faylni tanlang!";
    } elseif ($_FILES["pdf_file"]["size"] > 20 * 1024 * 1024) {
        $message = "PDF hajmi 20 MB dan oshmasligi kerak!";
    } else {
        $pdfTmp = $_FILES["pdf_file"]["tmp_name"];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $pdfMime = $finfo->file($pdfTmp);

        if ($pdfMime !== "application/pdf") {
            $message = "Faqat PDF fayl yuklash mumkin!";
        } else {
            $pdfFolder = __DIR__ . "/../uploads/";
            $coverFolder = __DIR__ . "/../covers/";

            if (!is_dir($pdfFolder)) mkdir($pdfFolder, 0755, true);
            if (!is_dir($coverFolder)) mkdir($coverFolder, 0755, true);

            $pdfName = bin2hex(random_bytes(16)) . ".pdf";
            $pdfPath = $pdfFolder . $pdfName;

            $coverName = null;
            $coverPath = null;

            $coverOk = true;

            if (isset($_FILES["cover"]) && $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES["cover"]["error"] !== UPLOAD_ERR_OK ||
                    $_FILES["cover"]["size"] > 5 * 1024 * 1024) {
                    $coverOk = false;
                    $message = "Muqova rasmi 5 MB dan oshmasligi kerak!";
                } else {
                    $coverMime = $finfo->file($_FILES["cover"]["tmp_name"]);
                    $allowed = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    if (!isset($allowed[$coverMime]) ||
                        getimagesize($_FILES["cover"]["tmp_name"]) === false) {
                        $coverOk = false;
                        $message = "Faqat JPG, PNG yoki WEBP rasm yuklang!";
                    } else {
                        $coverName = bin2hex(random_bytes(16)) . "." . $allowed[$coverMime];
                        $coverPath = $coverFolder . $coverName;
                    }
                }
            }

            if ($coverOk) {
                if (move_uploaded_file($pdfTmp, $pdfPath)) {
                    $coverMoved = true;

                    if ($coverPath !== null) {
                        $coverMoved = move_uploaded_file($_FILES["cover"]["tmp_name"], $coverPath);
                    }

                    if ($coverMoved) {
                        try {
                            $stmt = $conn->prepare(
                                "INSERT INTO books
                                (title, author, category, description, pdf_file, cover)
                                VALUES (?, ?, ?, ?, ?, ?)"
                            );

                            $stmt->execute([
                                $title,
                                $author,
                                $category,
                                $description,
                                $pdfName,
                                $coverName
                            ]);

                            $message = "Kitob va fayllar muvaffaqiyatli saqlandi!";
                        } catch (PDOException $e) {
                            if (file_exists($pdfPath)) unlink($pdfPath);
                            if ($coverPath && file_exists($coverPath)) unlink($coverPath);
                            $message = "Ma'lumotni saqlashda xatolik yuz berdi!";
                        }
                    } else {
                        if (file_exists($pdfPath)) unlink($pdfPath);
                        $message = "Muqova rasmini yuklashda xatolik!";
                    }
                } else {
                    $message = "PDF faylni yuklashda xatolik!";
                }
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
<title>Kitob qo‘shish</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    padding: 30px 15px;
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
h1 { color: #38bdf8; text-align: center; }
input, textarea {
    width: 100%;
    padding: 13px;
    margin: 10px 0 18px;
    border: 1px solid #355575;
    border-radius: 7px;
    background: #071426;
    color: white;
}
label { color: #bdcde0; }
button {
    width: 100%;
    padding: 14px;
    border: 0;
    border-radius: 7px;
    background: #0284c7;
    color: white;
    font-size: 16px;
    cursor: pointer;
}
.message { text-align: center; color: #38bdf8; margin-bottom: 15px; }
a { display: block; margin-top: 20px; text-align: center; color: #38bdf8; text-decoration: none; }
</style>
</head>
<body>
<div class="container">
    <h1>📚 Yangi kitob qo‘shish</h1>

    <?php if ($message !== ""): ?>
        <p class="message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <label>Kitob nomi</label>
        <input type="text" name="title" required>

        <label>Muallif</label>
        <input type="text" name="author" required>

        <label>Kategoriya</label>
        <input type="text" name="category">

        <label>Kitob haqida</label>
        <textarea name="description" rows="4"></textarea>

        <label>PDF fayl (20 MB gacha)</label>
        <input type="file" name="pdf_file" accept=".pdf,application/pdf" required>

        <label>Kitob muqovasi (JPG, PNG, WEBP — 5 MB gacha)</label>
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">

        <button type="submit">Kitobni saqlash</button>
    </form>

    <a href="index.php">← Admin panelga qaytish</a>
</div>
</body>
</html>
