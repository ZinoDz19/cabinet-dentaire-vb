<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Accès centralisé à la configuration, avec la "notation pointée" : Config::get('agenda.open_time').
 * Classe statique : pas besoin de l'instancier, l'état est partagé dans toute la requête.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    /** @param array<string, mixed> $items */
    public static function load(array $items): void
    {
        self::$items = array_replace_recursive(self::$items, $items);
    }

    public static function set(string $key, mixed $value): void
    {
        self::$items[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
