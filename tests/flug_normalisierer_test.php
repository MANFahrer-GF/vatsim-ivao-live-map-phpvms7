<?php

// Tests fuer LiveMap/Support/FlugNormalisierer.php — ohne Laravel, ohne Pakete:
//
//     php tests/flug_normalisierer_test.php
//
// Endet mit Code 1, sobald eine Pruefung scheitert.

require __DIR__.'/../LiveMap/Support/FlugNormalisierer.php';

use Modules\LiveMap\Support\FlugNormalisierer as N;

$fehler = 0;
$anzahl = 0;
function pruefe(string $name, bool $ok, $ist = null): void
{
    global $fehler, $anzahl;
    $anzahl++;
    if ($ok) {
        echo "ok   $name\n";
    } else {
        $fehler++;
        echo "FAIL $name".($ist !== null ? ' — ist: '.json_encode($ist, JSON_UNESCAPED_UNICODE) : '')."\n";
    }
}

// Ein Eintrag, wie live ihn liefert (flightRowToDto), plus Felder, die NICHT
// auf die oeffentliche Seite gehoeren.
$live = [
    'va_prefix' => 'GSG', 'pilot_id' => '1003', 'display_name' => 'Kenji Mori',
    'callsign' => 'JAL7', 'aircraft_icao' => '', 'dep' => 'panc', 'arr' => 'RJAA',
    'dep_gate' => 'N5', 'arr_gate' => null, 'current_phase' => 'CLIMB', 'status' => 'online',
    'last_seen' => 1793325000000, 'started_at' => 1793314200000, 'shadow_segment' => 'level',
    'acars' => 'AeroACARS',
    'mqtt_password' => 'darf-nie-raus', 'payload_json' => '{"geheim":1}',
    'last_position' => [
        'lat' => 55.49, 'lon' => 170.13, 'alt_ft' => 39000, 'ias_kt' => 260, 'gs_kt' => 505, 'vs_fpm' => 0,
        'hdg_true' => 238, 'mach' => 0.85, 'qnh_hpa' => 1013.25, 'aircraft_icao' => 'B789',
        'aircraft_registration' => 'JA861J', 'simulator' => 'XPLANE12', 'spoilers_armed' => null,
        'ap_master' => true, 'gear_position' => 0, 'interne_notiz' => 'nicht zeigen',
    ],
];
$f = N::ausLive($live);

pruefe('Kennung va/pilot', $f['id'] === 'GSG/1003', $f['id']);
pruefe('Flugzeug aus der Position, wenn die Spalte leer ist (wie pickAircraftLabel)', $f['aircraft_icao'] === 'B789', $f['aircraft_icao']);
pruefe('Flughafen in Grossbuchstaben', $f['dep'] === 'PANC', $f['dep']);
pruefe('rohe Phase + Level-Segment durchgereicht', $f['phase'] === 'CLIMB' && $f['shadow_segment'] === 'level', [$f['phase'], $f['shadow_segment']]);
pruefe('Name gekuerzt: voller Nachname verlaesst den Server nicht', $f['pilot_name'] === 'Kenji M.', $f['pilot_name']);
pruefe('Sim und Kennzeichen aus der Position', $f['sim'] === 'XPLANE12' && $f['registration'] === 'JA861J');
pruefe('Stand Abflug, Ankunft leer', $f['dep_gate'] === 'N5' && $f['arr_gate'] === null);
pruefe('Position mit Werten der Webapp', $f['pos']['alt_ft'] === 39000 && $f['pos']['mach'] === 0.85 && $f['pos']['ap_master'] === true);
pruefe('SPL unbekannt bleibt unbekannt (null, nicht false)', $f['pos']['spoilers_armed'] === null);

$json = json_encode($f);
pruefe('nichts ausser der Feldliste: kein Passwort', strpos($json, 'darf-nie-raus') === false);
pruefe('nichts ausser der Feldliste: kein payload_json', strpos($json, 'geheim') === false);
pruefe('nichts ausser der Feldliste: keine unbekannten Positionsfelder', strpos($json, 'interne_notiz') === false);
pruefe('Feldliste genau festgelegt', array_keys($f) === [
    'id', 'va', 'pilot', 'callsign', 'pilot_name', 'aircraft_icao', 'registration', 'sim', 'acars',
    'dep', 'arr', 'dep_gate', 'arr_gate', 'phase', 'shadow_segment', 'status', 'last_seen', 'started_at', 'pos',
], array_keys($f));

// 0/0 ist keine Position (Golf von Guinea), Gabun schon
$nullinsel = $live;
$nullinsel['last_position']['lat'] = 0.0;
$nullinsel['last_position']['lon'] = 0.0;
pruefe('0/0 → keine Position, Flug bleibt in der Liste', N::ausLive($nullinsel)['pos'] === null);
pruefe('0°N/9.7°O (Libreville) ist gueltig', N::nutzbar(0.0, 9.7));
pruefe('ueber 180 ist ungueltig', !N::nutzbar(10, 181));

// Kennungen, die in eine Adresse gehen
pruefe('Kennung mit Schraegstrich abgelehnt', N::ausLive(array_merge($live, ['pilot_id' => '../x'])) === null);
pruefe('Kennung mit Zeilenumbruch am Ende abgelehnt ("$" erlaubt sonst ein \n)', !N::kennungGueltig("1003\n"));
pruefe('Kennung zu lang abgelehnt', !N::kennungGueltig(str_repeat('a', 41)));
pruefe('Steuerzeichen aus Texten entfernt', N::ausLive(array_merge($live, ['callsign' => "JAL\x007"]))['callsign'] === 'JAL7');
pruefe('Phase mit fremden Zeichen verworfen', N::ausLive(array_merge($live, ['current_phase' => '<b>']))['phase'] === null);
pruefe('status offline bleibt offline, alles andere online', N::ausLive(array_merge($live, ['status' => 'offline']))['status'] === 'offline'
    && N::ausLive(array_merge($live, ['status' => 'weird']))['status'] === 'online');

// Kurzname
pruefe('Kurzname mehrteilig', N::kurzname('Anna Maria Fischer') === 'Anna F.', N::kurzname('Anna Maria Fischer'));
pruefe('Kurzname einteilig', N::kurzname('Kenji') === 'Kenji');
pruefe('Kurzname leer', N::kurzname('  ') === null);

// Spur: unbrauchbare Punkte raus, Laengen bleiben roh (Weiterzaehlen macht das Widget)
$spur = N::spur([['lat' => 61, 'lon' => 179.5], ['lat' => 0, 'lon' => 0], ['lat' => 61, 'lon' => -179.5], 'mist', ['lat' => null, 'lon' => 3]]);
pruefe('Spur ohne 0/0 und ohne kaputte Zeilen', $spur === [[61.0, 179.5], [61.0, -179.5]], $spur);

$route = N::route(['waypoints' => [['ident' => 'PANC', 'lat' => 61.17, 'lon' => -149.99], ['name' => 'NIPPI', 'lat' => 50, 'lon' => 179.9], ['lat' => 'x']]]);
pruefe('Route mit ident/name', $route === [[61.17, -149.99, 'PANC'], [50.0, 179.9, 'NIPPI']], $route);
pruefe('leere Route', N::route(['waypoints' => [], 'count' => 0, 'source' => null]) === []);

// Quelle phpVMS: Status → Phase der Webapp
$soll = ['BST' => 'BOARDING', 'PBT' => 'PUSHBACK', 'TXI' => 'TAXI_OUT', 'TOF' => 'TAKEOFF', 'ICL' => 'CLIMB',
    'ENR' => 'CRUISE', 'TEN' => 'APPROACH', 'FIN' => 'FINAL', 'LDG' => 'LANDING', 'LAN' => 'TAXI_IN',
    'ONB' => 'BLOCKS_ON', 'ARR' => 'ARRIVED', 'PSD' => null];
$alle = true;
foreach ($soll as $code => $phase) {
    $alle = $alle && N::phaseAusPhpvmsStatus($code) === $phase;
}
pruefe('phpVMS-Status → Phase', $alle);
$p = N::ausPhpvms(['pirep_id' => 'abc123', 'callsign' => 'GSG100', 'status' => 'ENR', 'lat' => 50, 'lon' => 8, 'altitude' => 35000, 'pilot_name' => 'Paul N.']);
// Beide gehen nur ueber oeffentlich() hinaus (LiveFlightsController::mitBeiwerk)
pruefe('phpVMS-Flug in derselben oeffentlichen Form', $p['id'] === 'phpvms/abc123' && $p['phase'] === 'CRUISE' && $p['pos']['alt_ft'] === 35000
    && array_keys(N::oeffentlich($p)) === array_keys(N::oeffentlich($f)), array_keys(N::oeffentlich($p)));
pruefe('oeffentlich: interne Pilotenzuordnung raus, Logo/PIREP-Link immer da', !array_key_exists('_pilot', N::oeffentlich($p))
    && array_key_exists('logo', N::oeffentlich($f)) && N::oeffentlich($f)['pirep_url'] === null);
$voll = N::ausPhpvms(['pirep_id' => 'abc124', 'callsign' => 'GSG101', 'status' => 'ENR', 'lat' => 50, 'lon' => 8, 'pilot_name' => 'Paul Peter Neumann']);
pruefe('phpVMS ohne name_private: voller Name wird gekürzt', $voll['pilot_name'] === 'Paul N.', $voll['pilot_name']);

// Quelle „Beide“: gleicher Pilot UND gleiches Rufzeichen (live mit Leerzeichen, phpVMS ohne)
$liveFlug = N::ausLive(array_merge($live, ['pilot_id' => '7', 'callsign' => 'ITY 4532', 'dep' => 'LIRF', 'arr' => 'EDDF']));
$pirep = N::ausPhpvms(['pirep_id' => 'p1', 'callsign' => 'ITY4532', 'status' => 'ENR', 'lat' => 48, 'lon' => 10,
    'user_id' => '7', 'user_pilot_id' => '42', 'registration' => 'EI-DTA', 'pirep_url' => 'https://va.test/pireps/p1', 'logo' => '/l/ity.png']);
$z = N::zusammenfuehren([$liveFlug], [$pirep]);
pruefe('Beide: ein Flug statt zwei, als zugeordnet gezaehlt', count($z['fluege']) === 1 && $z['zugeordnet'] === 1, $z['zugeordnet']);
pruefe('Beide: der AeroACARS-Flug bleibt (Phase/Position von live)', $z['fluege'][0]['id'] === 'GSG/7');
pruefe('Beide: PIREP-Link und Logo vom PIREP, eigene Registrierung bleibt', $z['fluege'][0]['pirep_url'] === 'https://va.test/pireps/p1'
    && $z['fluege'][0]['logo'] === '/l/ity.png' && $z['fluege'][0]['registration'] === 'JA861J', $z['fluege'][0]);
$ohneReg = N::ausLive(array_merge($live, ['pilot_id' => '7', 'callsign' => 'ITY 4532', 'last_position' => ['lat' => 48, 'lon' => 10]]));
pruefe('Beide: Registrierung vom PIREP, wenn live keine hat', N::zusammenfuehren([$ohneReg], [$pirep])['fluege'][0]['registration'] === 'EI-DTA');
$fremd = N::zusammenfuehren([N::ausLive(array_merge($live, ['pilot_id' => '43', 'callsign' => 'ITY4532']))], [$pirep]);
pruefe('Beide: gleiches Rufzeichen, anderer Pilot → zwei Fluege', count($fremd['fluege']) === 2 && $fremd['zugeordnet'] === 0);
$anderesCs = N::zusammenfuehren([N::ausLive(array_merge($live, ['pilot_id' => '7', 'callsign' => 'ITY4533']))], [$pirep]);
pruefe('Beide: gleicher Pilot, anderes Rufzeichen → zwei Fluege', count($anderesCs['fluege']) === 2);
pruefe('Beide: live traegt users.id — die Pilotnummer eines Kontos ordnet nicht zu', N::zusammenfuehren([N::ausLive(array_merge($live, ['pilot_id' => '42', 'callsign' => 'ITY4532']))], [$pirep])['zugeordnet'] === 0);
$ohneCsLive = N::ausLive(array_merge($live, ['pilot_id' => '7', 'callsign' => '', 'dep' => 'LIRF', 'arr' => 'EDDF']));
$ohneCsPirep = N::ausPhpvms(['pirep_id' => 'p2', 'callsign' => '', 'status' => 'ENR', 'lat' => 48, 'lon' => 10, 'user_id' => '7', 'user_pilot_id' => '42', 'dep' => 'LIRF', 'arr' => 'EDDF']);
pruefe('Beide: ohne Rufzeichen reichen Pilot + Abflug + Ziel', N::zusammenfuehren([$ohneCsLive], [$ohneCsPirep])['zugeordnet'] === 1);
$andersZiel = N::ausPhpvms(['pirep_id' => 'p3', 'callsign' => '', 'status' => 'ENR', 'lat' => 48, 'lon' => 10, 'user_id' => '7', 'user_pilot_id' => '42', 'dep' => 'LIRF', 'arr' => 'EDDM']);
pruefe('Beide: ohne Rufzeichen, anderes Ziel → zwei Fluege', N::zusammenfuehren([$ohneCsLive], [$andersZiel])['zugeordnet'] === 0);
pruefe('Beide: ein PIREP wird nur einmal vergeben', N::zusammenfuehren([$liveFlug, $liveFlug], [$pirep])['zugeordnet'] === 1);
pruefe('Beide: ohne live nur die PIREPs', count(N::zusammenfuehren([], [$pirep, $ohneCsPirep])['fluege']) === 2);

// Leichen (Thomas 13.12.2026): laufender AeroACARS-PIREP, dessen Pilot auf live keinen Flug hat → offline, bleibt in der Liste.
// Nur mit Schalter ($ab = Grenze in ms: Fluege, die davor begonnen haben); null = aus (Standard, andere VAs).
$t = 1_793_325_000_000; $ab = $t - 180_000;
$pp = fn (string $id, string $cs, string $uid, ?string $src, ?int $start) => N::ausPhpvms(['pirep_id' => $id, 'callsign' => $cs, 'status' => 'ENR', 'lat' => 48, 'lon' => 10,
    'user_id' => $uid, 'source_name' => $src, 'created_ms' => $start]);
$aaPirep = $pp('p9', 'MPH2', '2', 'AeroACARS/3.3.4', $t - 3_600_000);
$aaManuell = $pp('p8', 'MPH3', '3', 'AeroACARS/3.1.2 (manual)', $t - 3_600_000);
$stratos = $pp('p7', 'GSG77', '5', 'Stratos', $t - 3_600_000);
$ohneQuelle = $pp('p6', 'GSG66', '6', null, $t - 3_600_000);
$frisch = $pp('p5', 'GSG55', '8', 'AeroACARS/3.3.4', $t - 60_000);
$ohneStart = $pp('p4', 'GSG44', '9', 'AeroACARS/3.3.4', null);
$anderesRufz = $pp('p3', 'ITY9999', '7', 'AeroACARS/3.3.4', $t - 3_600_000); // Pilot 7 fliegt live als ITY 4532
$st = function (array $z, string $id) { foreach ($z['fluege'] as $f) { if ($f['id'] === $id) { return $f['status']; } } return 'fehlt'; };
$zl = N::zusammenfuehren([$liveFlug], [$pirep, $aaPirep, $aaManuell, $stratos, $ohneQuelle, $frisch, $ohneStart, $anderesRufz], $ab);
pruefe('Leiche: AeroACARS-PIREP ohne live-Flug → offline, bleibt sichtbar', $st($zl, 'phpvms/p9') === 'offline', $st($zl, 'phpvms/p9'));
pruefe('Leiche: auch AeroACARS „(manual)“ → offline', $st($zl, 'phpvms/p8') === 'offline');
pruefe('Leiche: fremdes ACARS (Stratos) bleibt online', $st($zl, 'phpvms/p7') === 'online');
pruefe('Leiche: PIREP ohne Quelle bleibt online', $st($zl, 'phpvms/p6') === 'online');
pruefe('Leiche: Flug juenger als die Karenz bleibt online', $st($zl, 'phpvms/p5') === 'online');
pruefe('Leiche: ohne Startzeit bleibt online', $st($zl, 'phpvms/p4') === 'online');
pruefe('Leiche: Pilot fliegt live unter anderem Rufzeichen → nicht offline', $st($zl, 'phpvms/p3') === 'online');
pruefe('Leiche: zugeordneter Flug bleibt online (live-Eintrag)', $zl['zugeordnet'] === 1 && $st($zl, 'GSG/7') === 'online', $zl['zugeordnet']);
pruefe('Leiche: niemand auf live → AeroACARS offline', $st(N::zusammenfuehren([], [$aaPirep], $ab), 'phpvms/p9') === 'offline');
pruefe('Leiche: Schalter aus / live nicht erreichbar (null) → nichts markiert', $st(N::zusammenfuehren([], [$aaPirep]), 'phpvms/p9') === 'online'
    && $st(N::zusammenfuehren([], [$aaPirep], null), 'phpvms/p9') === 'online');
$std = N::zusammenfuehren([$liveFlug], [$pirep, $aaPirep]);
pruefe('Leiche: ohne Schalter feste Werte (GSG/7 online, MPH2 online, 1 zugeordnet)', array_column($std['fluege'], 'status', 'id') === ['GSG/7' => 'online', 'phpvms/p9' => 'online'] && $std['zugeordnet'] === 1, array_column($std['fluege'], 'status', 'id'));
pruefe('istAeroacars', N::istAeroacars('AeroACARS/3.3.4') && N::istAeroacars(' aeroacars') && !N::istAeroacars('Stratos') && !N::istAeroacars(null) && !N::istAeroacars('PaxStudio'));

// Logo nur fuer Kennungen, die es in airlines gibt; danach muss eine Ziffer folgen
$logos = ['DLH' => '/l/dlh.svg', 'BA' => '/l/ba.svg', 'BAW' => '/l/baw.svg'];
pruefe('Logo: DLH400', N::logoFuerRufzeichen('DLH400', $logos) === '/l/dlh.svg');
pruefe('Logo: Leerzeichen egal', N::logoFuerRufzeichen('dlh 400', $logos) === '/l/dlh.svg');
pruefe('Logo: laengster Treffer gewinnt (BAW vor BA)', N::logoFuerRufzeichen('BAW12', $logos) === '/l/baw.svg');
pruefe('Logo: BA12 ueber BA', N::logoFuerRufzeichen('BA12', $logos) === '/l/ba.svg');
pruefe('Logo: DLHX4 hat keine Ziffer nach der Kennung', N::logoFuerRufzeichen('DLHX4', $logos) === null);
pruefe('Logo: unbekannte Kennung', N::logoFuerRufzeichen('XYZ1', $logos) === null);
pruefe('Logo: leer/null', N::logoFuerRufzeichen(null, $logos) === null && N::logoFuerRufzeichen('', $logos) === null);
pruefe('Rufzeichen-Schluessel wie im Widget', N::rufzeichenSchluessel(' ity-4532 ') === 'ITY4532');

// Adresse von AeroACARS Live: der Schluessel darf nur an live.kant.ovh gehen (SSRF)
pruefe('Standardadresse', N::liveBasis('', false) === 'https://live.kant.ovh');
pruefe('live.kant.ovh mit Schraegstrich', N::liveBasis('https://live.kant.ovh/', false) === 'https://live.kant.ovh');
$verboten = ['https://evil.example', 'https://live.kant.ovh.evil.example', 'https://evil.example/live.kant.ovh',
    'http://live.kant.ovh', 'https://live.kant.ovh/api', 'https://user@live.kant.ovh', 'https://live.kant.ovh?x=1',
    'https://live.kant.ovh:8443', 'https://10.0.0.5', 'http://169.254.169.254', 'http://127.0.0.1:8792', 'javascript:alert(1)'];
$alleAb = true;
foreach ($verboten as $u) {
    if (N::liveBasis($u, false) !== null) {
        $alleAb = false;
        echo "   durchgelassen: $u\n";
    }
}
pruefe('fremde, interne und unsaubere Adressen abgelehnt (Produktion)', $alleAb);
pruefe('Pruefserver nur ausserhalb der Produktion', N::liveBasis('http://127.0.0.1:8792', true) === 'http://127.0.0.1:8792'
    && N::liveBasis('http://10.0.0.5:80', true) === null);

// ── Shared Cockpit, Weg B (B2): ein Flugzeug, Kennzeichen am Gastgeber ──
// Regel wie SharedCockpit Http/Middleware/KernKarte: Spurtraeger UND fuehrender
// Bericht in der Liste, Gastgeber lebt (SharedCockpit Spurtraeger::gastgeberLebt,
// Heartbeat in Serverzeit). Die Crew-Felder liefert SharedCockpitQuelle.
$t0 = 1_793_325_000_000;
// pirep_updated_ms ist die PC-Uhr des Clients: absichtlich weit daneben, darf nichts aendern.
$scPirep = fn (string $id, int $userId, string $cs, ?int $pirepMs, string $name) => N::ausPhpvms(['pirep_id' => $id, 'callsign' => $cs,
    'status' => 'ENR', 'lat' => 48, 'lon' => 10, 'dep' => 'EDDF', 'arr' => 'LEBL', 'user_id' => (string) $userId, 'pilot_name' => $name,
    'updated_ms' => $t0 + 999_000, 'pirep_updated_ms' => $pirepMs]);
$gast = $scPirep('GASTp1', 1, 'GSG100', $t0, 'Thomas K.');
$spur = $scPirep('SPURp2', 7, 'GSG100', $t0 + 30_000, 'Peter M.');
$crew = ['status' => 'angenommen', 'spur_pirep_id' => 'SPURp2', 'fuehrender_pirep_id' => 'GASTp1', 'rolle_gastgeber' => 'PF', 'partner_name' => 'Peter M',
    'gastgeber_user_id' => 1, 'gastgeber_lebt' => true];
$tot = ['gastgeber_lebt' => false] + $crew;
$sichtbar = fn (array $fl) => array_values(array_map(fn ($f) => $f['id'], N::ohneSpurtraeger($fl)));
$mit = N::crewsAnwenden([$gast, $spur], [$crew]);
pruefe('SC: Spurtraeger faellt weg, Gastgeber bleibt', $sichtbar($mit) === ['phpvms/GASTp1'], $sichtbar($mit));
pruefe('SC: Gastgeber behaelt seinen Namen und bekommt das Kennzeichen (Kurzname wie kurzname())',
    $mit[0]['pilot_name'] === 'Thomas K.' && ($mit[0]['shared_cockpit'] ?? null) === ['rolle_gastgeber' => 'PF', 'partner_name' => 'Peter M.'], $mit[0]['shared_cockpit'] ?? null);
pruefe('SC: Kennzeichen nur am Gastgeber', !array_key_exists('shared_cockpit', $mit[1]));
$oeff = json_encode(array_map([N::class, 'oeffentlich'], N::ohneSpurtraeger($mit)));
pruefe('SC: oeffentlich ohne Spurtraeger-Bericht, crew_id, user_id und interne Felder',
    !str_contains($oeff, 'SPURp2') && !str_contains($oeff, 'crew_id') && !str_contains($oeff, 'user_id') && !str_contains($oeff, '"_'), $oeff);
pruefe('SC: oeffentliche Form = Form ohne Crew + Kennzeichen', array_keys(N::oeffentlich($mit[0])) === array_merge(array_keys(N::oeffentlich($gast)), ['shared_cockpit']));
pruefe('SC: Rolle nur PF/PM, sonst null', N::crewsAnwenden([$gast, $spur], [['rolle_gastgeber' => 'XX<b>'] + $crew])[0]['shared_cockpit']['rolle_gastgeber'] === null);
pruefe('SC: Crew nicht angenommen → beide', $sichtbar(N::crewsAnwenden([$gast, $spur], [['status' => 'abgelehnt'] + $crew])) === ['phpvms/GASTp1', 'phpvms/SPURp2']);
pruefe('SC: Crew nicht angenommen → keine Marke am Spurtraeger', !array_key_exists('_sc_gast', N::crewsAnwenden([$gast, $spur], [['status' => 'abgelehnt'] + $crew])[1]));
pruefe('SC: ohne Crews unveraendert', N::crewsAnwenden([$gast, $spur], []) === [$gast, $spur]);
pruefe('SC: Gastgeber fehlt in der Liste → Spurtraeger bleibt', $sichtbar(N::crewsAnwenden([$spur], [$crew])) === ['phpvms/SPURp2']
    && !array_key_exists('shared_cockpit', N::crewsAnwenden([$spur], [$crew])[0]));
pruefe('SC: ohne fuehrenden Bericht (Gastgeber noch nicht gestartet) → beide', $sichtbar(N::crewsAnwenden([$gast, $spur], [['fuehrender_pirep_id' => null] + $crew])) === ['phpvms/GASTp1', 'phpvms/SPURp2']);
// Frische nur aus gastgeber_lebt (Serverzeit), nie aus der PC-Uhr im PIREP
pruefe('SC: Gastgeber lebt nicht (eingefroren) → beide', $sichtbar(N::crewsAnwenden([$gast, $spur], [$tot])) === ['phpvms/GASTp1', 'phpvms/SPURp2']);
pruefe('SC: ohne gastgeber_lebt → beide', $sichtbar(N::crewsAnwenden([$gast, $spur], [array_diff_key($crew, ['gastgeber_lebt' => 1])])) === ['phpvms/GASTp1', 'phpvms/SPURp2']);
pruefe('SC: gastgeber_lebt nur echtes true (1/"1" zaehlt nicht)', $sichtbar(N::crewsAnwenden([$gast, $spur], [['gastgeber_lebt' => 1] + $crew])) === ['phpvms/GASTp1', 'phpvms/SPURp2']
    && $sichtbar(N::crewsAnwenden([$gast, $spur], [['gastgeber_lebt' => '1'] + $crew])) === ['phpvms/GASTp1', 'phpvms/SPURp2']);
$versatz = fn (?int $gastMs, ?int $spurMs, array $c) => $sichtbar(N::crewsAnwenden([$scPirep('GASTp1', 1, 'GSG100', $gastMs, 'Thomas K.'), $scPirep('SPURp2', 7, 'GSG100', $spurMs, 'Peter M.')], [$c]));
pruefe('SC: PC-Uhr des Gastgebers 3 min nach, Serverzeit frisch → zusammengelegt', $versatz($t0 - 180_000, $t0, $crew) === ['phpvms/GASTp1']);
pruefe('SC: PC-Uhr ohne Wert, Serverzeit frisch → zusammengelegt', $versatz(null, null, $crew) === ['phpvms/GASTp1']);
pruefe('SC: PC-Uhren gleich, Serverzeit eingefroren → beide', $versatz($t0, $t0, $tot) === ['phpvms/GASTp1', 'phpvms/SPURp2']);
pruefe('SC: PIREP-Zeit erscheint nicht mehr als internes Feld', !array_key_exists('_pirep_ms', $gast));
// Marke _sc_gast (users.id des Gastgebers) am Spurtraeger, auch ohne Zusammenlegung
pruefe('SC: Spurtraeger traegt _sc_gast, auch eingefroren', (N::crewsAnwenden([$gast, $spur], [$tot])[1]['_sc_gast'] ?? null) === '1');
pruefe('SC: Spurtraeger traegt _sc_gast, auch wenn der Gastgeber fehlt', (N::crewsAnwenden([$spur], [$crew])[0]['_sc_gast'] ?? null) === '1');
pruefe('SC: Gastgeber ohne _sc_gast', !array_key_exists('_sc_gast', $mit[0]));
pruefe('SC: oeffentlich streift _sc_gast ab', !array_key_exists('_sc_gast', N::oeffentlich(N::crewsAnwenden([$spur], [$crew])[0]))
    && !str_contains(json_encode(array_map([N::class, 'oeffentlich'], N::crewsAnwenden([$gast, $spur], [$tot]))), '"_'));

// Quelle „Beide“ ohne B3: live liefert den Partner-Flug weiter → ausblenden
$liveGast = N::ausLive(array_merge($live, ['pilot_id' => '1', 'callsign' => 'GSG 100', 'display_name' => 'Thomas Kant']));
$livePartner = N::ausLive(array_merge($live, ['pilot_id' => '7', 'callsign' => 'GSG 100', 'display_name' => 'Peter Meier']));
$liveFremd = N::ausLive(array_merge($live, ['pilot_id' => '55', 'callsign' => 'DLH1']));
$zb = N::zusammenfuehren([$liveGast, $livePartner, $liveFremd], $mit);
pruefe('SC Beide: Partner-Live-Eintrag und Spurtraeger weg, Gastgeber von live, Fremder bleibt',
    array_column($zb['fluege'], 'id') === ['GSG/1', 'GSG/55'], array_column($zb['fluege'], 'id'));
pruefe('SC Beide: Kennzeichen geht auf den Live-Gastgeber ueber', ($zb['fluege'][0]['shared_cockpit'] ?? null) === ['rolle_gastgeber' => 'PF', 'partner_name' => 'Peter M.'], $zb['fluege'][0]);
pruefe('SC Beide: zugeordnet zaehlt Gastgeber und ausgeblendeten Partner', $zb['zugeordnet'] === 2, $zb['zugeordnet']);
$scAA = fn (array $f) => array_merge($f, ['acars' => 'AeroACARS/3.3.4', 'started_at' => 1]);
$zbo = N::zusammenfuehren([$liveGast, $livePartner, $liveFremd], array_map($scAA, $mit), PHP_INT_MAX);
pruefe('SC Beide mit Offline-Schalter: gleiche Fluege, keiner offline', array_column($zbo['fluege'], 'id') === ['GSG/1', 'GSG/55']
    && !in_array('offline', array_column($zbo['fluege'], 'status'), true), $zbo['fluege']);
$tote = N::crewsAnwenden([$gast, $spur], [$tot]);
$zbt = N::zusammenfuehren([$liveGast], array_map($scAA, $tote), PHP_INT_MAX);
pruefe('SC Beide mit Offline-Schalter: Partner ohne live-Flug, Gastgeber fliegt live → Spurtraeger weg, nichts offline',
    !in_array('offline', array_column($zbt['fluege'], 'status'), true), array_column($zbt['fluege'], 'status'));
pruefe('SC Beide: ohne Zusammenlegung (eingefroren) bleiben beide Live-Fluege', array_column(N::zusammenfuehren([$liveGast, $livePartner],
    N::crewsAnwenden([$gast, $spur], [$tot]))['fluege'], 'id') === ['GSG/1', 'GSG/7']);
pruefe('SC Beide: ohne Live-Treffer faellt der Spurtraeger trotzdem weg', array_column(N::zusammenfuehren([], $mit)['fluege'], 'id') === ['phpvms/GASTp1']);

// Quelle „Beide“ mit B3: live hat den Partner selbst ausgeblendet und traegt das Kennzeichen
$b3 = ['rolle_gastgeber' => 'PM', 'partner_name' => 'Peter M.'];
$liveGastB3 = N::ausLive(array_merge($live, ['pilot_id' => '1', 'callsign' => 'GSG 100', 'shared_cockpit' => $b3]));
pruefe('SC live: Kennzeichen aus der B3-Kurzfassung durchgereicht', ($liveGastB3['shared_cockpit'] ?? null) === $b3, $liveGastB3['shared_cockpit'] ?? null);
$zb3 = N::zusammenfuehren([$liveGastB3], $mit);
pruefe('SC Beide mit B3: ein Flug, Kennzeichen von live gilt', array_column($zb3['fluege'], 'id') === ['GSG/1'] && $zb3['fluege'][0]['shared_cockpit'] === $b3, $zb3['fluege']);
// B3 legt zusammen, LiveMap nicht (Gastgeber eingefroren / ohne Position): Spurtraeger nicht doppelt
$z = N::zusammenfuehren([$liveGastB3], N::crewsAnwenden([$gast, $spur], [$tot]));
pruefe('SC Beide mit B3, LiveMap legt nicht zusammen (eingefroren) → nur GSG/1', array_column($z['fluege'], 'id') === ['GSG/1'], array_column($z['fluege'], 'id'));
$z = N::zusammenfuehren([$liveGastB3], N::crewsAnwenden([$spur], [$crew]));
pruefe('SC Beide mit B3, Gastgeber-PIREP fehlt in der Liste → nur GSG/1', array_column($z['fluege'], 'id') === ['GSG/1'], array_column($z['fluege'], 'id'));
$z = N::zusammenfuehren([$liveGast], N::crewsAnwenden([$gast, $spur], [$tot]));
pruefe('SC Beide ohne B3-Kennzeichen, eingefroren → Gastgeber und Spurtraeger', array_column($z['fluege'], 'id') === ['GSG/1', 'phpvms/SPURp2'], array_column($z['fluege'], 'id'));
$z = N::zusammenfuehren([N::ausLive(array_merge($live, ['pilot_id' => '9', 'callsign' => 'DLH 9', 'shared_cockpit' => $b3]))], N::crewsAnwenden([$gast, $spur], [$tot]));
pruefe('SC Beide: B3-Kennzeichen eines anderen Piloten blendet den Spurtraeger nicht aus', in_array('phpvms/SPURp2', array_column($z['fluege'], 'id'), true), array_column($z['fluege'], 'id'));
pruefe('SC Beide mit B3: keine internen Felder nach oeffentlich()', !str_contains(json_encode(array_map([N::class, 'oeffentlich'],
    N::zusammenfuehren([$liveGast], N::crewsAnwenden([$gast, $spur], [$tot]))['fluege'])), '"_'));

// Regression (Pruefer-Nachstellung): Partner/fremder Pilot live mit anderem Flug bleibt sichtbar
$lv = fn (string $pid, ?string $cs, string $dep = 'EDDF') => N::ausLive(['va_prefix' => 'GSG', 'pilot_id' => $pid, 'callsign' => $cs, 'dep' => $dep, 'arr' => 'LEBL',
    'current_phase' => 'CRUISE', 'status' => 'online', 'last_position' => ['lat' => 48, 'lon' => 10]]);
pruefe('SC Beide: Partner fliegt live einen anderen Flug (GSG 200) → bleibt', array_column(N::zusammenfuehren([$lv('1', 'GSG 100'), $lv('7', 'GSG 200')], $mit)['fluege'], 'id') === ['GSG/1', 'GSG/7']);
$mit70 = N::crewsAnwenden([$gast, $scPirep('SPURp2', 70, 'GSG100', null, 'Peter M.')], [$crew]);
pruefe('SC Beide: fremder Pilot 7 mit gleichem Rufzeichen (Spurtraeger ist users.id 70) → bleibt', array_column(N::zusammenfuehren([$lv('1', 'GSG 100'), $lv('7', 'GSG 100')], $mit70)['fluege'], 'id') === ['GSG/1', 'GSG/7']);
pruefe('SC Beide: Partner live ohne Rufzeichen, andere Strecke → bleibt', array_column(N::zusammenfuehren([$lv('1', 'GSG 100'), $lv('7', null, 'EDDM')], $mit)['fluege'], 'id') === ['GSG/1', 'GSG/7']);
pruefe('SC live: ohne Feld kein Schluessel (Antwort wie heute)', !array_key_exists('shared_cockpit', N::ausLive($live)));
pruefe('SC live: kein Objekt → kein Schluessel', !array_key_exists('shared_cockpit', N::ausLive(array_merge($live, ['shared_cockpit' => 'PF']))));
$schmutz = N::ausLive(array_merge($live, ['shared_cockpit' => ['rolle_gastgeber' => 'pf<script>', 'partner_name' => "Peter\x07 Meierhofer-".str_repeat('x', 200),
    'crew_id' => 12, 'partner_pilot_id' => 'GSG0007']]))['shared_cockpit'] ?? null;
pruefe('SC live: nur zwei Felder, Rolle geprueft, Name gekuerzt', $schmutz === ['rolle_gastgeber' => null, 'partner_name' => 'Peter M.'], $schmutz);
pruefe('SC live: Name kein Text → null', (N::ausLive(array_merge($live, ['shared_cockpit' => ['rolle_gastgeber' => 'PF', 'partner_name' => ['x']]]))['shared_cockpit'] ?? null)
    === ['rolle_gastgeber' => 'PF', 'partner_name' => null]);

echo "\n$anzahl Pruefungen, $fehler fehlgeschlagen\n";
exit($fehler === 0 ? 0 : 1);
