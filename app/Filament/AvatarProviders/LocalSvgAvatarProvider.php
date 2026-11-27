<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Generates an inline SVG initials avatar with zero external network requests.
 * Replaces Filament's default UiAvatarsProvider (https://ui-avatars.com) for offline/LAN speed.
 */
class LocalSvgAvatarProvider implements AvatarProvider
{
    public function get(Model | Authenticatable $record): string
    {
        $name = trim((string) Filament::getNameForDefaultAvatar($record));
        $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $initials = '';
        if (count($parts) >= 2) {
            $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
        } elseif (count($parts) === 1) {
            $initials = mb_strtoupper(mb_substr($parts[0], 0, 2));
        } else {
            $initials = 'U';
        }

        $palette = ['#1d4ed8', '#0f766e', '#4338ca', '#0369a1', '#b45309', '#be123c', '#334155'];
        $bg = $palette[abs(crc32($name ?: 'user')) % count($palette)];
        $safeInitials = htmlspecialchars($initials, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="32" fill="' . $bg . '"/>'
            . '<text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" '
            . 'fill="#ffffff" font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif" '
            . 'font-size="24" font-weight="600">' . $safeInitials . '</text>'
            . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
