<?php
// Удаляем различия между Windows и Unix в записи переноса строки.
function prepareText($text) {
    if (!is_string($text) || preg_match('//u', $text) !== 1) {
        throw new Exception('Текст должен быть в кодировке UTF-8.');
    }
    return str_replace(["\r\n", "\r"], "\n", $text);
}

function lowerText($text) {
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($text, 'UTF-8');
    }
    return lowerTextFallback($text);
}

// Запасной вариант для русского и английского без расширения mbstring.
function lowerTextFallback($text) {
    $upper = preg_split('//u', 'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ', -1, PREG_SPLIT_NO_EMPTY);
    $lower = preg_split('//u', 'абвгдеёжзийклмнопрстуфхцчшщъыьэюя', -1, PREG_SPLIT_NO_EMPTY);
    return str_replace($upper, $lower, strtolower($text));
}

// Считаем повторения каждого символа без различия регистра.
function test_symbs($text) {
    $text = prepareText($text);
    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $symbols = [];
    foreach ($characters as $character) {
        $key = lowerText($character);
        if (isset($symbols[$key])) {
            $symbols[$key]++;
        } else {
            $symbols[$key] = 1;
        }
    }
    return $symbols;
}

// Алфавитный порядок: цифры, английские буквы, русские буквы (ё после е).
function compareWords($left, $right) {
    static $order = null;
    if ($order === null) {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzабвгдеёжзийклмнопрстуфхцчшщъыьэюя';
        $letters = preg_split('//u', $alphabet, -1, PREG_SPLIT_NO_EMPTY);
        $order = [];
        foreach ($letters as $position => $letter) {
            $order[$letter] = $position;
        }
    }
    $left = preg_split('//u', (string) $left, -1, PREG_SPLIT_NO_EMPTY);
    $right = preg_split('//u', (string) $right, -1, PREG_SPLIT_NO_EMPTY);
    $length = min(count($left), count($right));
    for ($i = 0; $i < $length; $i++) {
        if ($left[$i] === $right[$i]) {
            continue;
        }
        $a = $order[$left[$i]] ?? 1000;
        $b = $order[$right[$i]] ?? 1000;
        if ($a !== $b) {
            return $a <=> $b;
        }
        return strcmp($left[$i], $right[$i]);
    }
    return count($left) <=> count($right);
}

function saveWord(&$words, $word) {
    if ($word !== '') {
        if (isset($words[$word])) {
            $words[$word]++;
        } else {
            $words[$word] = 1;
        }
    }
}

// Один проход по символам: считаем показатели и собираем слова.
function test_it($text) {
    $text = prepareText($text);
    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if (count($characters) > 50000) {
        throw new Exception('Для одного анализа введите не больше 50000 символов.');
    }
    $letters = 0;
    $lowercase = 0;
    $uppercase = 0;
    $punctuation = 0;
    $digits = 0;
    $words = [];
    $word = '';

    foreach ($characters as $character) {
        if (preg_match('/^\p{L}$/u', $character)) {
            $letters++;
        }
        if (preg_match('/^\p{Ll}$/u', $character)) {
            $lowercase++;
        }
        if (preg_match('/^\p{Lu}$/u', $character)) {
            $uppercase++;
        }
        if (preg_match('/^\p{P}$/u', $character)) {
            $punctuation++;
        }
        if (preg_match('/^\p{Nd}$/u', $character)) {
            $digits++;
        }

        // Слово состоит из букв и цифр. Пробелы и пунктуация разделяют слова.
        if (preg_match('/^[\p{L}\p{N}]$/u', $character)
            || ($word !== '' && preg_match('/^\p{M}$/u', $character))) {
            $word .= lowerText($character);
        } else {
            saveWord($words, $word);
            $word = '';
        }
    }
    // Сохраняем последнее слово, даже если после него нет пробела.
    saveWord($words, $word);
    uksort($words, 'compareWords');

    return ['text' => $text, 'characters' => count($characters),
        'letters' => $letters, 'lowercase' => $lowercase, 'uppercase' => $uppercase,
        'punctuation' => $punctuation, 'digits' => $digits,
        'word_count' => array_sum($words), 'words' => $words,
        'symbols' => test_symbs($text)];
}

function symbolName($symbol) {
    switch ((string) $symbol) {
        case ' ': return 'Пробел';
        case "\n": return 'Перенос строки';
        case "\t": return 'Табуляция';
        case "\u{00A0}": return 'Неразрывный пробел';
        case "\u{202F}": return 'Узкий неразрывный пробел';
    }
    if (preg_match('/^\p{C}$/u', (string) $symbol)) {
        return 'Управляющий символ (UTF-8: ' . bin2hex((string) $symbol) . ')';
    }
    return (string) $symbol;
}

function escapeHtml($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
