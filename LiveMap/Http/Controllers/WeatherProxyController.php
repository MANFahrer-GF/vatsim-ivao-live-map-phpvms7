<?php

namespace Modules\LiveMap\Http\Controllers;

use App\Contracts\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Modules\LiveMap\Support\WetterSpeicher;

class WeatherProxyController extends Controller
{
    private const KVP_PREFIX = 'livemap.';
    private const ALLOWED_LAYERS = [
        'clouds_new',
        'precipitation_new',
        'pressure_new',
        // Legacy aliases kept for backward-compatible requests from older JS.
        'thunder_new',
        'weather_new',
        'wind_new',
        'temp_new',
    ];
    private const LAYER_ALIASES = [
        'thunder_new' => 'pressure_new',
        'weather_new' => 'precipitation_new',
    ];
    private const CACHE_UPSTREAM_FAILED = 'livemap:owm:upstream-failed';
    private const CACHE_LAST_ERROR_CODE = 'livemap:owm:last_error_code';
    private const CACHE_LAST_ERROR_REASON = 'livemap:owm:last_error_reason';
    private const CACHE_LAST_ERROR_AT = 'livemap:owm:last_error_at';
    private const CACHE_LAST_SUCCESS_AT = 'livemap:owm:last_success_at';

    /**
     * Eine Wetterkachel. Fehler kommen als Fehler zurueck (404/429/502/503 mit
     * X-LiveMap-Reason), nicht als leere Kachel mit 200: nur so kann die Karte
     * unterscheiden, ob sie warten, aufgeben oder den Schluessel melden muss.
     */
    public function tile(Request $request, string $layer, int $z, int $x, int $y): Response
    {
        if (!in_array($layer, self::ALLOWED_LAYERS, true)) {
            return $this->fehler(404, 'invalid-layer');
        }
        $resolvedLayer = self::LAYER_ALIASES[$layer] ?? $layer;

        if (!$this->lmBool('acars.livemap_weather_proxy_enabled', true)) {
            return $this->fehler(404, 'proxy-disabled');
        }

        if ($z > 18 || $x >= 2 ** $z || $y >= 2 ** $z) {
            return $this->fehler(404, 'tile-out-of-range');
        }

        $rateKey = 'livemap:tile:'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($rateKey, 600)) {
            return $this->fehler(429, 'rate-limited', 10);
        }
        RateLimiter::hit($rateKey, 60);

        $apiKey = trim((string) $this->lmGet('acars.livemap_owm_api_key', env('LIVEMAP_OWM_API_KEY', '')));
        if ($apiKey === '') {
            return $this->fehler(502, 'api-key-missing');
        }

        $cacheKey = 'livemap:owm:'.$resolvedLayer.':'.$z.':'.$x.':'.$y;
        $gemerkt = WetterSpeicher::lies($cacheKey);
        $gemerkt = is_array($gemerkt) && isset($gemerkt['body'], $gemerkt['type'], $gemerkt['geholt']) ? $gemerkt : null;
        if ($gemerkt !== null && $gemerkt['geholt'] > time() - WetterSpeicher::FRISCH_S) {
            return $this->kachel($gemerkt, 'HIT');
        }

        // Nach einem Fehler kurz nicht weiterfragen. An den Schluessel gebunden,
        // damit ein neu eingetragener sofort gilt.
        $pause = WetterSpeicher::lies(self::CACHE_UPSTREAM_FAILED);
        if (is_array($pause) && ($pause['schluessel'] ?? '') === sha1($apiKey) && ($pause['bis'] ?? 0) > time()) {
            return $gemerkt !== null
                ? $this->kachel($gemerkt, 'STALE')
                : $this->fehler((int) $pause['status'], (string) $pause['grund'], $pause['bis'] - time());
        }

        $url = sprintf('https://tile.openweathermap.org/map/%s/%d/%d/%d.png', $resolvedLayer, $z, $x, $y);
        $status = 0;
        $meldung = '';
        try {
            $upstream = Http::timeout(6)->accept('image/png')->get($url, ['appid' => $apiKey]);
            $status = $upstream->status();
            $typ = (string) $upstream->header('Content-Type');
            if ($upstream->ok() && str_starts_with($typ, 'image/')) {
                $neu = ['body' => base64_encode($upstream->body()), 'type' => $typ, 'geholt' => time()];
                WetterSpeicher::merke($cacheKey, $neu, WetterSpeicher::AUSHILFE_S);
                WetterSpeicher::vergiss(self::CACHE_UPSTREAM_FAILED);
                WetterSpeicher::merke(self::CACHE_LAST_SUCCESS_AT, now()->toDateTimeString(), 86400);
                if (random_int(1, 200) === 1) {
                    WetterSpeicher::raeumeAuf();
                }

                return $this->kachel($neu, 'MISS');
            }
            $meldung = 'OWM returned HTTP '.$status.($upstream->ok() ? ' without an image' : '').' for '.$resolvedLayer;
        } catch (\Throwable $e) {
            $meldung = $this->sanitizeExceptionMessage($e);
        }

        Log::warning('[LiveMap] OWM tile failed', [
            'status' => $status, 'message' => $meldung, 'layer' => $resolvedLayer, 'z' => $z, 'x' => $x, 'y' => $y,
        ]);
        $this->rememberUpstreamError($status === 0 ? 'NETWORK' : (string) $status, $meldung);

        // [Antwort an die Karte, Grund, Pause in Sekunden]
        [$antwort, $grund, $sekunden] = match (true) {
            $status === 401, $status === 403 => [502, 'api-key-rejected', 60],
            $status === 429                  => [429, 'upstream-429', 15],
            $status === 0                    => [503, 'upstream-network', 20],
            default                          => [503, 'upstream-'.$status, 5],
        };
        WetterSpeicher::merke(self::CACHE_UPSTREAM_FAILED, [
            'status' => $antwort, 'grund' => $grund, 'bis' => time() + $sekunden, 'schluessel' => sha1($apiKey),
        ], $sekunden);

        return $gemerkt !== null ? $this->kachel($gemerkt, 'STALE') : $this->fehler($antwort, $grund, $sekunden);
    }

    private function kachel(array $kachel, string $herkunft): Response
    {
        $sekunden = $herkunft === 'STALE' ? 60 : 300;

        return response(base64_decode((string) $kachel['body']), 200)
            ->header('Content-Type', (string) $kachel['type'])
            ->header('Cache-Control', 'public, max-age='.$sekunden.', s-maxage='.$sekunden)
            ->header('X-LiveMap-Proxy', '1')
            ->header('X-LiveMap-Cache', $herkunft);
    }

    private function fehler(int $status, string $grund, int $nochmalIn = 0): Response
    {
        $antwort = response('', $status)
            ->header('Cache-Control', 'no-store')
            ->header('X-LiveMap-Proxy', '1')
            ->header('X-LiveMap-Reason', $grund);

        return $nochmalIn > 0 ? $antwort->header('Retry-After', (string) $nochmalIn) : $antwort;
    }

    private function sanitizeExceptionMessage(\Throwable $e): string
    {
        // Keep upstream error fingerprints readable but strip anything that
        // could leak the API key, server paths, URLs, query strings, or
        // control characters into cached error reasons / admin UI / logs.
        $message = (string) $e->getMessage();
        $message = preg_replace('/\bappid=[^&\s\'"]+/i', 'appid=REDACTED', $message);
        $message = preg_replace('/https?:\/\/\S+/i', '[url]', $message);
        $message = preg_replace('/[[:cntrl:]]/', ' ', $message);
        $message = mb_substr(trim((string) $message), 0, 200);

        return $message === '' ? 'unknown upstream error' : $message;
    }

    private function rememberUpstreamError(string $code, string $reason): void
    {
        WetterSpeicher::merke(self::CACHE_LAST_ERROR_CODE, strtoupper(trim($code)), 86400);
        WetterSpeicher::merke(self::CACHE_LAST_ERROR_REASON, mb_substr(trim($reason), 0, 300), 86400);
        WetterSpeicher::merke(self::CACHE_LAST_ERROR_AT, now()->toDateTimeString(), 86400);
    }

    private function lmGet(string $legacyKey, $default = null)
    {
        $sentinel = '__LIVEMAP_MISSING__';
        $settingValue = setting($legacyKey, $sentinel);
        if ($settingValue !== $sentinel) {
            return $settingValue;
        }

        // Legacy fall-through for pre-v4.6.4 installs whose values still sit in
        // storage/app/kvp.json. The admin page promotes these into the DB on
        // its next load, so this branch disappears on its own over time.
        $suffix = preg_replace('/^acars\.livemap_/', '', $legacyKey);
        if (!is_string($suffix) || trim($suffix) === '') {
            $suffix = str_replace('.', '_', $legacyKey);
        }

        $kvpValue = kvp(self::KVP_PREFIX.$suffix, $sentinel);
        if ($kvpValue !== $sentinel) {
            return $kvpValue;
        }

        return $default;
    }

    private function lmBool(string $legacyKey, bool $default = false): bool
    {
        $value = $this->lmGet($legacyKey, $default);
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return $default;
        }

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }
}
