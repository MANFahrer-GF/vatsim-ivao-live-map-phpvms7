<?php

namespace Modules\LiveMap\Support;

use Illuminate\Cache\FileStore;
use Illuminate\Cache\Repository;

/**
 * Eigener Datei-Zwischenspeicher fuer Wetterkacheln und den Zustand des Wetterdienstes.
 *
 * Nicht der Standard-Cache der Seite: steht CACHE_DRIVER auf null oder array (so auf
 * GSG, 15.12.2026), haelt er nichts, und jede Kachel jedes Besuchers geht bis zu
 * OpenWeatherMap. Der freie Tarif dort ist je Minute begrenzt.
 */
class WetterSpeicher
{
    /** Danach wird neu geholt. */
    public const FRISCH_S = 600;
    /** So lange hilft eine alte Kachel aus, wenn OpenWeatherMap nicht antwortet. */
    public const AUSHILFE_S = 10800;

    private static ?Repository $speicher = null;

    public static function speicher(): Repository
    {
        return self::$speicher ??= new Repository(new FileStore(app('files'), self::ordner()));
    }

    public static function ordner(): string
    {
        return storage_path('framework/cache/livemap-wetter');
    }

    public static function lies(string $schluessel)
    {
        try {
            return self::speicher()->get($schluessel);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Ein nicht beschreibbarer Ordner darf das Wetter nicht abschalten. */
    public static function merke(string $schluessel, $wert, int $sekunden): void
    {
        try {
            self::speicher()->put($schluessel, $wert, $sekunden);
        } catch (\Throwable $e) {
            // ohne Zwischenspeicher weiter
        }
    }

    public static function vergiss(string $schluessel): void
    {
        try {
            self::speicher()->forget($schluessel);
        } catch (\Throwable $e) {
            // ohne Zwischenspeicher weiter
        }
    }

    /** Der Datei-Cache loescht Abgelaufenes nie von selbst; sonst waechst der Ordner mit jedem Kartenausschnitt. */
    public static function raeumeAuf(): void
    {
        try {
            $grenze = time() - self::AUSHILFE_S;
            foreach (app('files')->allFiles(self::ordner()) as $datei) {
                if ($datei->getMTime() < $grenze) {
                    @unlink($datei->getPathname());
                }
            }
        } catch (\Throwable $e) {
            // Aufraeumen ist Beiwerk
        }
    }
}
