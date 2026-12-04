<?php

/**
 * SPIKE jetable : l'hébergeur laisse-t-il passer un flux montant (`curl -sNT.`) en direct ?
 * Usage : curl -sNT. https://<site>/_spike-duplex.php  puis taper des lignes. À supprimer après le test.
 */
@ini_set('zlib.output_compression', '0');
@ini_set('output_buffering', '0');
@ini_set('implicit_flush', '1');
set_time_limit(60);

while (ob_get_level() > 0) {
    ob_end_flush();
}

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

$started = microtime(true);
$stamp = static fn (): string => sprintf('[%5.2fs] ', microtime(true) - $started);

echo $stamp().'SAPI='.PHP_SAPI.' — connecté, tape une ligne puis Entrée (60 s max).'."\n";
echo str_repeat(' ', 4096)."\n";
flush();

$input = fopen('php://input', 'rb');

while ($input !== false && ! feof($input) && microtime(true) - $started < 60) {
    $line = fgets($input);

    if ($line === false) {
        break;
    }

    echo $stamp().'reçu : '.rtrim($line)."\n";
    flush();
}

echo $stamp().'fin du flux montant.'."\n";
