<?php
header('Content-Type: text/html; charset=UTF-8');
require __DIR__ . '/functions.php';
$analysis = null;
$error = '';

if (!isset($_POST['data']) || $_POST['data'] === '') {
    $error = 'Нет текста для анализа';
    
} elseif (!is_string($_POST['data'])) {
    $error = 'Передайте текст через форму.';
    
} elseif (strlen($_POST['data']) > 2000000) {
    $error = 'Для одного анализа введите не больше 50000 символов.';
} else {
    try {
        $analysis = test_it($_POST['data']);
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат анализа — Хоркина Варвара Андреевна — 251-361 — Лабораторная 10</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="site-header">
    <div class="header-content">
        <img class="university-logo" src="assets/mospolytech-logo-white.svg" width="240" height="60" alt="Московский Политех">
        <div>
            <p class="eyebrow">Лабораторная работа № 10</p>
            <h1>Результат анализа</h1>
            <p class="author">Хоркина Варвара Андреевна · Группа 251-361</p>
        </div>
    </div>
</header>
<main>
    <?php if ($analysis === null): ?>
    <section class="panel" aria-labelledby="empty-heading">
        <h2 id="empty-heading">Анализ текста</h2>
        <p class="src_error" role="alert"><?= escapeHtml($error) ?></p>
    </section>
    <?php else: ?>
    <section class="panel" aria-labelledby="source-heading">
        <h2 id="source-heading">Исходный текст</h2>
        <div class="src_text"><?= escapeHtml($analysis['text']) ?></div>
    </section>
    <section class="panel" aria-labelledby="summary-heading">
        <h2 id="summary-heading">Информация о тексте</h2>
        <table class="summary-table">
            <caption>Общие показатели</caption>
            <thead><tr><th scope="col">Показатель</th><th scope="col">Количество</th></tr></thead>
            <tbody>
                <tr><th scope="row">Символов, включая пробелы и переносы строк</th><td><?= $analysis['characters'] ?></td></tr>
                <tr><th scope="row">Букв</th><td><?= $analysis['letters'] ?></td></tr>
                <tr><th scope="row">Строчных букв</th><td><?= $analysis['lowercase'] ?></td></tr>
                <tr><th scope="row">Заглавных букв</th><td><?= $analysis['uppercase'] ?></td></tr>
                <tr><th scope="row">Знаков препинания</th><td><?= $analysis['punctuation'] ?></td></tr>
                <tr><th scope="row">Цифр</th><td><?= $analysis['digits'] ?></td></tr>
                <tr><th scope="row">Слов, включая повторения</th><td><?= $analysis['word_count'] ?></td></tr>
                <tr><th scope="row">Различных слов</th><td><?= count($analysis['words']) ?></td></tr>
            </tbody>
        </table>
    </section>
    <div class="frequency-grid">
        <section class="panel" aria-labelledby="symbols-heading">
            <h2 id="symbols-heading">Повторения символов</h2>
            <table>
                <caption>Без различия регистра</caption>
                <thead><tr><th scope="col">Символ</th><th scope="col">Количество</th></tr></thead>
                <tbody>
                <?php foreach ($analysis['symbols'] as $symbol => $count): ?>
                    <tr><td class="symbol"><?= escapeHtml(symbolName($symbol)) ?></td><td><?= $count ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <section class="panel" aria-labelledby="words-heading">
            <h2 id="words-heading">Повторения слов</h2>
            <?php if (count($analysis['words']) === 0): ?>
            <p>Слов в тексте нет.</p>
            <?php else: ?>
            <table>
                <caption>В алфавитном порядке, без различия регистра</caption>
                <thead><tr><th scope="col">Слово</th><th scope="col">Количество</th></tr></thead>
                <tbody>
                <?php foreach ($analysis['words'] as $word => $count): ?>
                    <tr><td><?= escapeHtml($word) ?></td><td><?= $count ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>
    <a class="button" href="index.html">Другой анализ</a>
</main>
<footer class="site-footer"><p>Лабораторная № 10 · Строки PHP · UTF-8</p></footer>
</body>
</html>
