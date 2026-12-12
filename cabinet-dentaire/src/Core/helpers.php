<?php
declare(strict_types=1);

/**
 * Fonctions utilitaires globales (utilisées surtout dans les templates).
 */

use App\Core\Config;
use App\Core\Csrf;

/** Échappe une valeur pour l'affichage HTML : protection contre les attaques XSS. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Préfixe d'URL de la partie publique.
 * Sous XAMPP (http://localhost/cabinet-dentaire/public/...) => "/cabinet-dentaire/public"
 * Avec un VirtualHost dont le DocumentRoot est "public" => "".
 */
function base_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $position = strpos($script, '/public/');
    return $position !== false ? substr($script, 0, $position + 7) : '';
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function csrf_field(): string
{
    return Csrf::field();
}

/** URL de la page courante avec certains paramètres GET modifiés (null = supprimer le paramètre). */
function url_with(array $params): string
{
    $query = array_merge($_GET, $params);
    $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

function money(float|int|string|null $amount): string
{
    return number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}" . Config::get('app.currency', 'DA');
}

function fmt_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $d = date_create($date);
    return $d ? $d->format('d/m/Y') : '—';
}

function fmt_time(?string $datetime): string
{
    $d = $datetime ? date_create($datetime) : false;
    return $d ? $d->format('H:i') : '—';
}

function fmt_datetime(?string $datetime): string
{
    $d = $datetime ? date_create($datetime) : false;
    return $d ? $d->format('d/m/Y à H:i') : '—';
}

/** Date en lettres, en français : "jeudi 10 décembre 2026". */
function fmt_date_long(DateTimeInterface $date): string
{
    $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $months = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $days[(int) $date->format('w')] . ' ' . $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
}

/** Icônes SVG (style "trait", inspirées de Feather Icons) : une icône = quelques tracés. */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'logo'      => '<path d="M7 3C4.5 3 3 5.2 3 8c0 3.3 2 4.6 2 8 0 2.5.8 5 2.2 5 1.6 0 1.6-3.8 4.8-3.8s3.2 3.8 4.8 3.8C18.2 21 19 18.5 19 16c0-3.4 2-4.7 2-8 0-2.8-1.5-5-4-5-2 0-3 1-5 1S9 3 7 3z"/>',
        'home'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'user-check'=> '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'activity'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'bar-chart' => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'log-out'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4z"/>',
        'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'printer'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'dollar'    => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'alert'     => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'arrow-left'=> '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

/** "2026-12" => "décembre 2026" (ou "déc. 2026" en version courte). */
function month_label(string $yearMonth, bool $short = false): string
{
    $full = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $abbr = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    [$year, $month] = array_map('intval', explode('-', $yearMonth));
    return ($short ? $abbr[$month] : $full[$month]) . ' ' . $year;
}

/** Badge HTML coloré pour un statut de rendez-vous ('prevu', 'realise', 'annule'). */
function statut_badge(string $statut): string
{
    $enum = \App\Enums\StatutRendezVous::tryFrom($statut);
    if ($enum === null) {
        return '';
    }
    return '<span class="badge ' . e($enum->badgeClass()) . '">' . e($enum->label()) . '</span>';
}

/** Construit une chaîne d'attributs HTML échappés à partir d'un tableau. */
function html_attrs(array $attrs): string
{
    $out = '';
    foreach ($attrs as $name => $value) {
        if ($value === false || $value === null) {
            continue;
        }
        $out .= $value === true ? ' ' . e($name) : ' ' . e($name) . '="' . e($value) . '"';
    }
    return $out;
}

/**
 * Génère un champ de formulaire complet (label + input + message d'erreur serveur).
 * Évite de répéter le même HTML dans chaque formulaire.
 *
 * Options : type, required, phrase (texte pour les messages JS, ex. "Le nom"), attrs (attributs supplémentaires).
 *
 * @param array<string, mixed> $old valeurs précédentes
 * @param array<string, string> $errors erreurs serveur
 * @param array<string, mixed> $options
 */
function form_field(string $name, string $label, array $old, array $errors, array $options = []): string
{
    $required = (bool) ($options['required'] ?? false);
    $attrs = [
        'class'      => 'form-control' . (isset($errors[$name]) ? ' is-invalid' : ''),
        'id'         => $name,
        'name'       => $name,
        'type'       => $options['type'] ?? 'text',
        'value'      => (string) ($old[$name] ?? ''),
        'data-label' => $options['phrase'] ?? $label,
    ] + ($options['attrs'] ?? []);
    if ($required) {
        $attrs['data-required'] = '1';
    }
    return '<div class="form-group' . (!empty($options['class']) ? ' ' . e($options['class']) : '') . '">'
        . '<label class="form-label" for="' . e($name) . '">' . e($label) . ($required ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>'
        . '<input' . html_attrs($attrs) . '>'
        . '<p class="field-error" data-error-for="' . e($name) . '" role="alert">' . e($errors[$name] ?? '') . '</p>'
        . '</div>';
}

/**
 * Liste déroulante (select) avec message d'erreur.
 * @param array<string|int, string> $choices valeur => libellé
 * @param array<string, mixed> $old
 * @param array<string, string> $errors
 * @param array<string, mixed> $options required, phrase, placeholder, attrs
 */
function form_select(string $name, string $label, array $choices, array $old, array $errors, array $options = []): string
{
    $required = (bool) ($options['required'] ?? false);
    $selected = (string) ($old[$name] ?? '');
    $attrs = [
        'class'      => 'form-control' . (isset($errors[$name]) ? ' is-invalid' : ''),
        'id'         => $name,
        'name'       => $name,
        'data-label' => $options['phrase'] ?? $label,
    ] + ($options['attrs'] ?? []);
    if ($required) {
        $attrs['data-required'] = '1';
    }
    $html = '<div class="form-group"><label class="form-label" for="' . e($name) . '">' . e($label)
        . ($required ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label><select' . html_attrs($attrs) . '>';
    if (isset($options['placeholder'])) {
        $html .= '<option value="">' . e($options['placeholder']) . '</option>';
    }
    foreach ($choices as $value => $text) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html . '</select><p class="field-error" data-error-for="' . e($name) . '" role="alert">' . e($errors[$name] ?? '') . '</p></div>';
}
