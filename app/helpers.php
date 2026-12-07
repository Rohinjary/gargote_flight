<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
function page(string $vue, array $data = [], string $titre = 'Mes Taches', array $ariane = []): void
{
    $data['titre'] = $titre;
    $data['ariane'] = $ariane;
    $data['contentView'] = __DIR__ . '/views/' . ltrim($vue, '/') . '.php';

    extract($data, EXTR_SKIP);
    require __DIR__ . '/views/layout.php';
}