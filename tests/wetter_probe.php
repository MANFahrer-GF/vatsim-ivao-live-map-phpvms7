<?php

// Featuretests fuer LiveMap/Http/Controllers/WeatherProxyController.php durch
// den echten Router des lokalen phpVMS, mit Http::fake() statt OpenWeatherMap:
//
//     php tests/wetter_probe.php
//
// Keine Datenbank: Einstellungen sind eine Attrappe, storage/ ist ein
// Wegwerfordner. Der Standard-Cache steht auf `null` wie auf GSG — die Kacheln
// muessen trotzdem zwischengespeichert werden.

error_reporting(E_ALL & ~E_DEPRECATED);
define('LARAVEL_START', microtime(true));
chdir(getenv('PHPVMS_DIR') ?: (getenv('HOME').'/Claude/phpvms-7'));
require 'vendor/autoload.php';
$modulOrdner = dirname(__DIR__).'/LiveMap';
spl_autoload_register(static function (string $class) use ($modulOrdner): void {
    $prefix = 'Modules\\LiveMap\\';
    if (str_starts_with($class, $prefix)) {
        $pfad = $modulOrdner.'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
        if (is_file($pfad)) {
            require_once $pfad;
        }
    }
}, true, true);
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use App\Exceptions\SettingNotFound;
use App\Repositories\SettingRepository;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Modules\LiveMap\Http\Controllers\WeatherProxyController;
use Modules\LiveMap\Support\WetterSpeicher;

$app->instance('request', Request::create('/', 'GET'));
$kernel->bootstrap();
$lager = sys_get_temp_dir().'/livemap-wetter-'.getmypid();
mkdir($lager.'/framework/cache', 0777, true);
$app->useStoragePath($lager);
config(['cache.default' => 'null', 'cache.stores.null' => ['driver' => 'null'],
    'logging.default' => 'p', 'logging.channels.p' => ['driver' => 'single', 'path' => $lager.'/log', 'level' => 'debug']]);
$app['env'] = 'dev';

$fehler = $anzahl = 0;
$fertig = false;
register_shutdown_function(static function () use ($lager): void {
    (new Illuminate\Filesystem\Filesystem())->deleteDirectory($lager);
    if (!$GLOBALS['fertig']) {
        echo "\nABBRUCH vor der Summenzeile\n";
        exit(1);
    }
});
function pruefe(string $name, $ist, $soll): void
{
    global $fehler, $anzahl;
    $anzahl++;
    if ($ist === $soll) {
        echo "ok   $name\n";
    } else {
        $fehler++;
        echo "FAIL $name — ist ".json_encode($ist).', soll '.json_encode($soll)."\n";
    }
}

$einstellungen = ['acars.livemap_owm_api_key' => 'geheim1', 'acars.livemap_weather_proxy_enabled' => '1'];
$app->instance(SettingRepository::class, (new ReflectionClass(new class() extends SettingRepository {
    public function __construct()
    {
    }

    public function retrieve($key)
    {
        if (!array_key_exists($key, $GLOBALS['einstellungen'])) {
            throw new SettingNotFound($key);
        }

        return $GLOBALS['einstellungen'][$key];
    }
}))->newInstanceWithoutConstructor());

Route::get('/probe-wetter/{layer}/{z}/{x}/{y}.png', [WeatherProxyController::class, 'tile'])
    ->where(['z' => '[0-9]+', 'x' => '[0-9]+', 'y' => '[0-9]+']);
Route::getRoutes()->refreshNameLookups();

$owm = null;        // was OpenWeatherMap antwortet
$abrufe = [];       // welche Adressen gefragt wurden
Http::swap(new Factory());
Http::fake(function ($anfrage) use (&$owm, &$abrufe) {
    $abrufe[] = parse_url($anfrage->url(), PHP_URL_PATH);
    if ($owm === 'netz') {
        throw new ConnectException('timeout https://x/?appid=geheim1', new GuzzleHttp\Psr7\Request('GET', 'x'));
    }

    return $owm === 200 ? Http::response('PNG', 200, ['Content-Type' => 'image/png']) : Http::response('{}', $owm, ['Content-Type' => 'application/json']);
});
function hole(string $pfad): array
{
    global $app;
    $r = $app->make('router')->dispatch(Request::create('/probe-wetter/'.$pfad.'.png', 'GET'));

    return [$r->getStatusCode(), $r->headers->get('X-LiveMap-Cache') ?? $r->headers->get('X-LiveMap-Reason'), $r->headers->get('Retry-After'), $r->getContent()];
}
/** Alle gemerkten Kacheln um so viele Sekunden aelter machen. */
function altere(string $schluessel, int $s): void
{
    $k = WetterSpeicher::lies($schluessel);
    $k['geholt'] -= $s;
    WetterSpeicher::merke($schluessel, $k, 3600);
}
$ohnePause = static fn () => WetterSpeicher::vergiss('livemap:owm:upstream-failed');

$owm = 200;
pruefe('erste Kachel kommt von OpenWeatherMap', hole('clouds_new/3/4/2'), [200, 'MISS', null, 'PNG']);
pruefe('zweite aus dem Zwischenspeicher trotz CACHE_DRIVER=null', hole('clouds_new/3/4/2'), [200, 'HIT', null, 'PNG']);
pruefe('nur ein Abruf', count($abrufe), 1);

foreach ([[401, [502, 'api-key-rejected', '60', '']], [429, [429, 'upstream-429', '15', '']], [500, [503, 'upstream-500', '5', '']], ['netz', [503, 'upstream-network', '20', '']]] as $i => [$status, $soll]) {
    $owm = $status;
    $abrufe = [];
    $ohnePause();
    pruefe("OWM $status: ehrlicher Fehler", hole('pressure_new/3/1/'.$i), $soll);
    pruefe("OWM $status: keine andere Ebene statt Luftdruck", $abrufe, ['/map/pressure_new/3/1/'.$i.'.png']);
    $zweite = hole('wind_new/3/1/'.$i);
    pruefe("OWM $status: waehrend der Pause kein weiterer Abruf", [$zweite[0], $zweite[1], count($abrufe)], [$soll[0], $soll[1], 1]);
}
pruefe('Schluessel nicht im Protokoll', str_contains((string) file_get_contents($lager.'/log'), 'geheim1'), false);
pruefe('Fehlergrund ohne Schluessel', str_contains((string) WetterSpeicher::lies('livemap:owm:last_error_reason'), 'geheim1'), false);

$ohnePause();
altere('livemap:owm:clouds_new:3:4:2', 900);
$owm = 500;
pruefe('OWM weg: alte Kachel hilft aus', hole('clouds_new/3/4/2'), [200, 'STALE', null, 'PNG']);
pruefe('auch waehrend der Pause', hole('clouds_new/3/4/2'), [200, 'STALE', null, 'PNG']);
$owm = 200;
$einstellungen['acars.livemap_owm_api_key'] = 'geheim2';
pruefe('neuer Schluessel gilt sofort, ohne die Pause abzuwarten', hole('clouds_new/3/4/2'), [200, 'MISS', null, 'PNG']);

$abrufe = [];
pruefe('unbekannte Ebene', array_slice(hole('snow_new/3/4/2'), 0, 2), [404, 'invalid-layer']);
pruefe('Kachel ausserhalb der Welt', array_slice(hole('clouds_new/3/8/2'), 0, 2), [404, 'tile-out-of-range']);
$einstellungen['acars.livemap_owm_api_key'] = '';
pruefe('ohne Schluessel', array_slice(hole('clouds_new/3/4/2'), 0, 2), [502, 'api-key-missing']);
$einstellungen['acars.livemap_weather_proxy_enabled'] = '0';
pruefe('Wetter abgeschaltet', array_slice(hole('clouds_new/3/4/2'), 0, 2), [404, 'proxy-disabled']);
pruefe('dafuer keine Abrufe', $abrufe, []);

// Nicht beschreibbarer Ordner (Webspace): Wetter geht ohne Zwischenspeicher weiter
$einstellungen = ['acars.livemap_owm_api_key' => 'geheim2', 'acars.livemap_weather_proxy_enabled' => '1'];
(new Illuminate\Filesystem\Filesystem())->deleteDirectory(WetterSpeicher::ordner());
file_put_contents(WetterSpeicher::ordner(), 'Datei statt Ordner');
pruefe('Ordner nicht beschreibbar: Kachel kommt trotzdem', hole('clouds_new/3/4/2'), [200, 'MISS', null, 'PNG']);

$fertig = true;
echo "\n$anzahl Pruefungen, $fehler Fehler\n";
exit($fehler ? 1 : 0);
