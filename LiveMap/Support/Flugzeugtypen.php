<?php

namespace Modules\LiveMap\Support;

/**
 * Lesbare Namen zu ICAO-Typkuerzeln (ICAO Doc 8643) fuer die Flugkachel.
 *
 * Eigene Liste statt Datenbank: aircraft.name ist oft ein Taufname oder das
 * Kennzeichen, und die SimBrief-Tabelle ist nicht ueberall gefuellt und
 * lueckenhaft (Concorde fehlt). Unbekannte Kuerzel zeigt die Karte als Kuerzel.
 */
class Flugzeugtypen
{
    public const NAMEN = [
        // Airbus
        'A124' => 'Antonov An-124', 'A139' => 'AgustaWestland AW139', 'A109' => 'AgustaWestland AW109',
        'A148' => 'Antonov An-148', 'A19N' => 'Airbus A319neo', 'A20N' => 'Airbus A320neo', 'A21N' => 'Airbus A321neo',
        'A225' => 'Antonov An-225', 'A306' => 'Airbus A300-600', 'A30B' => 'Airbus A300', 'A310' => 'Airbus A310',
        'A318' => 'Airbus A318', 'A319' => 'Airbus A319', 'A320' => 'Airbus A320', 'A321' => 'Airbus A321',
        'A332' => 'Airbus A330-200', 'A333' => 'Airbus A330-300', 'A337' => 'Airbus Beluga XL', 'A338' => 'Airbus A330-800neo',
        'A339' => 'Airbus A330-900neo', 'A342' => 'Airbus A340-200', 'A343' => 'Airbus A340-300', 'A345' => 'Airbus A340-500',
        'A346' => 'Airbus A340-600', 'A359' => 'Airbus A350-900', 'A35K' => 'Airbus A350-1000', 'A388' => 'Airbus A380-800',
        'A3ST' => 'Airbus Beluga', 'A400' => 'Airbus A400M', 'BCS1' => 'Airbus A220-100', 'BCS3' => 'Airbus A220-300',
        // Boeing, McDonnell Douglas, Lockheed
        'B37M' => 'Boeing 737 MAX 7', 'B38M' => 'Boeing 737 MAX 8', 'B39M' => 'Boeing 737 MAX 9', 'B3XM' => 'Boeing 737 MAX 10',
        'B701' => 'Boeing 707-100', 'B703' => 'Boeing 707-300', 'B712' => 'Boeing 717-200', 'B721' => 'Boeing 727-100',
        'B722' => 'Boeing 727-200', 'B732' => 'Boeing 737-200', 'B733' => 'Boeing 737-300', 'B734' => 'Boeing 737-400',
        'B735' => 'Boeing 737-500', 'B736' => 'Boeing 737-600', 'B737' => 'Boeing 737-700', 'B738' => 'Boeing 737-800',
        'B739' => 'Boeing 737-900', 'B741' => 'Boeing 747-100', 'B742' => 'Boeing 747-200', 'B743' => 'Boeing 747-300',
        'B744' => 'Boeing 747-400', 'B748' => 'Boeing 747-8', 'B74S' => 'Boeing 747SP', 'BLCF' => 'Boeing Dreamlifter',
        'B752' => 'Boeing 757-200', 'B753' => 'Boeing 757-300', 'B762' => 'Boeing 767-200', 'B763' => 'Boeing 767-300',
        'B764' => 'Boeing 767-400', 'B772' => 'Boeing 777-200', 'B77L' => 'Boeing 777-200LR/F', 'B773' => 'Boeing 777-300',
        'B77W' => 'Boeing 777-300ER', 'B778' => 'Boeing 777-8', 'B779' => 'Boeing 777-9', 'B788' => 'Boeing 787-8',
        'B789' => 'Boeing 787-9', 'B78X' => 'Boeing 787-10', 'C17' => 'Boeing C-17', 'C130' => 'Lockheed C-130 Hercules',
        'C30J' => 'Lockheed C-130J Hercules', 'L101' => 'Lockheed L-1011 TriStar', 'CONI' => 'Lockheed Constellation',
        'DC3' => 'Douglas DC-3', 'DC6' => 'Douglas DC-6', 'DC10' => 'McDonnell Douglas DC-10', 'MD11' => 'McDonnell Douglas MD-11',
        'MD81' => 'McDonnell Douglas MD-81', 'MD82' => 'McDonnell Douglas MD-82', 'MD83' => 'McDonnell Douglas MD-83',
        'MD87' => 'McDonnell Douglas MD-87', 'MD88' => 'McDonnell Douglas MD-88', 'MD90' => 'McDonnell Douglas MD-90',
        // Regional
        'AT43' => 'ATR 42-300', 'AT45' => 'ATR 42-500', 'AT46' => 'ATR 42-600', 'AT72' => 'ATR 72-200', 'AT75' => 'ATR 72-500',
        'AT76' => 'ATR 72-600', 'B461' => 'BAe 146-100', 'B462' => 'BAe 146-200', 'B463' => 'BAe 146-300',
        'RJ70' => 'Avro RJ70', 'RJ85' => 'Avro RJ85', 'RJ1H' => 'Avro RJ100', 'CRJ2' => 'Bombardier CRJ200', 'CRJ7' => 'Bombardier CRJ700',
        'CRJ9' => 'Bombardier CRJ900', 'CRJX' => 'Bombardier CRJ1000', 'DH8A' => 'Dash 8-100', 'DH8B' => 'Dash 8-200',
        'DH8C' => 'Dash 8-300', 'DH8D' => 'Dash 8-400', 'DHC6' => 'DHC-6 Twin Otter', 'DHC2' => 'DHC-2 Beaver',
        'E135' => 'Embraer ERJ-135', 'E145' => 'Embraer ERJ-145', 'E170' => 'Embraer E170', 'E75L' => 'Embraer E175', 'E75S' => 'Embraer E175',
        'E190' => 'Embraer E190', 'E195' => 'Embraer E195', 'E290' => 'Embraer E190-E2', 'E295' => 'Embraer E195-E2',
        'E120' => 'Embraer EMB 120 Brasilia', 'F28' => 'Fokker F28', 'F50' => 'Fokker 50', 'F70' => 'Fokker 70', 'F100' => 'Fokker 100',
        'JS41' => 'BAe Jetstream 41', 'SB20' => 'Saab 2000', 'SF34' => 'Saab 340', 'SU95' => 'Sukhoi Superjet 100',
        // Klassiker und Militaer
        'CONC' => 'Concorde', 'VULC' => 'Avro Vulcan', 'EUFI' => 'Eurofighter Typhoon', 'AN2' => 'Antonov An-2', 'AN24' => 'Antonov An-24',
        'AN26' => 'Antonov An-26', 'IL62' => 'Ilyushin Il-62', 'IL76' => 'Ilyushin Il-76', 'IL96' => 'Ilyushin Il-96',
        'T134' => 'Tupolev Tu-134', 'T154' => 'Tupolev Tu-154', 'T204' => 'Tupolev Tu-204', 'JU52' => 'Junkers Ju 52', 'YK40' => 'Yakovlev Yak-40',
        // Geschaeftsreise
        'ASTR' => 'Gulfstream G100', 'G280' => 'Gulfstream G280', 'GLF4' => 'Gulfstream IV', 'GLF5' => 'Gulfstream V', 'GLF6' => 'Gulfstream G650',
        'CL30' => 'Bombardier Challenger 300', 'CL35' => 'Bombardier Challenger 350', 'CL60' => 'Bombardier Challenger 600/650',
        'GL5T' => 'Bombardier Global 5000', 'GLEX' => 'Bombardier Global Express', 'GL7T' => 'Bombardier Global 7500',
        'LJ35' => 'Learjet 35', 'LJ45' => 'Learjet 45', 'LJ60' => 'Learjet 60', 'LJ75' => 'Learjet 75', 'C25A' => 'Cessna Citation CJ2',
        'C25B' => 'Cessna Citation CJ3', 'C25C' => 'Cessna Citation CJ4', 'C510' => 'Cessna Citation Mustang', 'C525' => 'Cessna Citation CJ1',
        'C550' => 'Cessna Citation II', 'C560' => 'Cessna Citation V', 'C56X' => 'Cessna Citation Excel', 'C680' => 'Cessna Citation Sovereign',
        'C68A' => 'Cessna Citation Latitude', 'C700' => 'Cessna Citation Longitude', 'C750' => 'Cessna Citation X',
        'E35L' => 'Embraer Legacy 600', 'E13L' => 'Embraer Legacy 650', 'E50P' => 'Embraer Phenom 100', 'E55P' => 'Embraer Phenom 300', 'E545' => 'Embraer Praetor 500', 'E550' => 'Embraer Praetor 600',
        'FA50' => 'Dassault Falcon 50', 'FA7X' => 'Dassault Falcon 7X', 'FA8X' => 'Dassault Falcon 8X', 'F900' => 'Dassault Falcon 900',
        'F2TH' => 'Dassault Falcon 2000', 'FA20' => 'Dassault Falcon 20', 'FA10' => 'Dassault Falcon 10',
        'H25B' => 'Hawker 800', 'HDJT' => 'HondaJet', 'SF50' => 'Cirrus Vision Jet', 'PC24' => 'Pilatus PC-24', 'BE40' => 'Beechjet 400', 'PRM1' => 'Beechcraft Premier I',
        // Propeller und Allgemeine Luftfahrt
        'AC11' => 'Rockwell Commander 112/114', 'AEST' => 'Piper Aerostar', 'B190' => 'Beechcraft 1900', 'B350' => 'Beechcraft King Air 350',
        'BE9L' => 'Beechcraft King Air 90', 'BE20' => 'Beechcraft King Air 200', 'BE24' => 'Beechcraft Sierra', 'BE33' => 'Beechcraft Bonanza 33', 'BE35' => 'Beechcraft Bonanza 35',
        'BE36' => 'Beechcraft Bonanza 36', 'BE58' => 'Beechcraft Baron 58', 'BE60' => 'Beechcraft Duke', 'BN2P' => 'Britten-Norman Islander', 'C152' => 'Cessna 152', 'C172' => 'Cessna 172',
        'C182' => 'Cessna 182', 'C185' => 'Cessna 185', 'C206' => 'Cessna 206', 'C208' => 'Cessna 208 Caravan', 'C310' => 'Cessna 310', 'C337' => 'Cessna Skymaster',
        'C404' => 'Cessna 404 Titan', 'C408' => 'Cessna SkyCourier', 'C414' => 'Cessna 414', 'DA40' => 'Diamond DA40', 'DA42' => 'Diamond DA42', 'DA50' => 'Diamond DA50',
        'DA62' => 'Diamond DA62', 'DR40' => 'Robin DR400', 'E230' => 'Extra 230', 'GA8' => 'GippsAero GA8 Airvan', 'KODI' => 'Daher Kodiak 100', 'M20P' => 'Mooney M20', 'M20T' => 'Mooney M20 Turbo',
        'MU2' => 'Mitsubishi MU-2', 'P06T' => 'Tecnam P2006T', 'P180' => 'Piaggio P.180 Avanti', 'P28A' => 'Piper PA-28', 'P28R' => 'Piper PA-28R Arrow', 'P46T' => 'Piper Malibu Meridian',
        'P68' => 'Partenavia P.68', 'PA24' => 'Piper Comanche', 'PA34' => 'Piper Seneca', 'PA44' => 'Piper Seminole', 'PC12' => 'Pilatus PC-12', 'PC6T' => 'Pilatus PC-6', 'SR20' => 'Cirrus SR20',
        'SR22' => 'Cirrus SR22', 'S22T' => 'Cirrus SR22T', 'TBM7' => 'Socata TBM 700', 'TBM8' => 'Socata TBM 850', 'TBM9' => 'Daher TBM 900', 'YK18' => 'Yakovlev Yak-18',
        // Hubschrauber
        'EC35' => 'Airbus H135', 'H145' => 'Airbus H145', 'EC45' => 'Airbus H145', 'EC75' => 'Airbus H175', 'AS50' => 'Airbus H125', 'B06' => 'Bell 206 JetRanger', 'B407' => 'Bell 407',
        'R22' => 'Robinson R22', 'R44' => 'Robinson R44', 'R66' => 'Robinson R66', 'S92' => 'Sikorsky S-92', 'UH60' => 'Sikorsky UH-60 Black Hawk',
    ];
}
