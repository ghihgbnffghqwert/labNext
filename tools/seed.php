<?php
// Генератор тестових даних для профілювання.
// Запуск (в контейнері): php tools/seed.php small|medium|large

$size = $argv[1] ?? 'small';
$map = [
    'small' => ['services' => 10, 'news' => 10],
    'medium' => ['services' => 200, 'news' => 500],
    'large' => ['services' => 2000, 'news' => 5000],
];
if (!isset($map[$size])) {
    fwrite(STDERR, "Unknown size. Use: small|medium|large\n");
    exit(1);
}

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$name = getenv('DB_NAME') ?: 'lab';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $user, $pass, $name);
$conn->set_charset('utf8mb4');

function randText(int $len): string {
    // Використовуємо ASCII, щоб не ламати UTF-8 випадковим індексом у багатобайтному рядку.
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ';
    $out = '';
    $max = strlen($chars) - 1;
    for ($i=0;$i<$len;$i++) $out .= $chars[random_int(0,$max)];
    return trim($out);
}

// Очистка
$conn->query('DELETE FROM services');
$conn->query('DELETE FROM news');

// Services
$stmtS = $conn->prepare('INSERT INTO services (title, description, image) VALUES (?, ?, ?)');
$img = '';
for ($i=1; $i <= $map[$size]['services']; $i++) {
    $title = 'Послуга ' . $i;
    $desc = randText(120);
    $stmtS->bind_param('sss', $title, $desc, $img);
    $stmtS->execute();
}
$stmtS->close();

// News
$stmtN = $conn->prepare('INSERT INTO news (title, text, date, image) VALUES (?, ?, ?, ?)');
for ($i=1; $i <= $map[$size]['news']; $i++) {
    $title = 'Новина ' . $i;
    $text = randText(220);
    $date = date('Y-m-d', time() - ($i % 365) * 86400);
    $stmtN->bind_param('ssss', $title, $text, $date, $img);
    $stmtN->execute();
}
$stmtN->close();

// Settings гарантовано 1 рядок
$conn->query("DELETE FROM settings");
$conn->query("INSERT INTO settings (id, site_name, hero_title, hero_subtitle, about_text, about_small, about_image) VALUES (1,'LabNext','Головна','Профілювання та оптимізація','Про компанію','Набір даних: $size','public/no-image.png')");

echo "Seed complete: $size (services={$map[$size]['services']}, news={$map[$size]['news']})\n";
