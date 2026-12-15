<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_language(): string
{
    $language = $_SESSION['app_language'] ?? 'fr';
    return in_array($language, ['fr', 'mg'], true) ? $language : 'fr';
}

function t(string $key): string
{
    static $catalogues = [];
    $language = app_language();
    if (!isset($catalogues[$language])) {
        $catalogues[$language] = require __DIR__ . '/translations/' . $language . '.php';
    }
    return $catalogues[$language][$key] ?? $key;
}

function url(string $path = '/'): string
{
    $normalized = '/' . ltrim($path, '/');
    return $normalized === '//' ? '/' : $normalized;
}

function redirect_to(string $path): never
{
    header('Location: ' . url($path), true, 302);
    exit;
}

/**
 * @param array<string, mixed> $data
 * @param array<int, array{label: string, url?: string}> $ariane
 */
function page(string $vue, array $data = [], string $titre = 'Gargote', array $ariane = []): void
{
    Flight::render($vue, $data, 'content');
    Flight::render('layout', ['titre' => $titre, 'ariane' => $ariane]);
}
