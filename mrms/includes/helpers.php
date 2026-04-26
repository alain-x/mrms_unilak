<?php

declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function post_string(string $key, int $maxLen = 2000): string
{
    $val = $_POST[$key] ?? '';
    if (!is_string($val)) {
        return '';
    }
    $val = trim($val);
    if (mb_strlen($val) > $maxLen) {
        $val = mb_substr($val, 0, $maxLen);
    }
    return $val;
}
