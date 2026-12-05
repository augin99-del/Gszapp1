<?php
declare(strict_types=1);
// Öffentliche Quittung per Link (für WhatsApp): nur mit zufälligem Schlüssel, 90 Tage gültig, keine weiteren Daten.
require dirname(__DIR__).'/private/web_public.php';
$pdo=gszWebPdo();if(!$pdo){http_response_code(503);exit('Gerade nicht erreichbar.');}
require_once dirname(__DIR__).'/private/lock_flow.php';
$j=gszLockFlowReady($pdo)?gszLockByToken($pdo,(string)($_GET['t']??'')):null;if(!$j){usleep(200000);http_response_code(404);header('Content-Type: text/plain; charset=utf-8');exit('Quittung nicht gefunden oder abgelaufen. Bitte beim Schlüsseldienst melden.');}
try{$pdf=gszLockReceiptPdf($pdo,$j);}catch(Throwable $e){error_log('GSZ quittung: '.$e->getMessage());http_response_code(500);exit('Quittung konnte nicht erstellt werden.');}
header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="Quittung-'.(int)$j['id'].'.pdf"');header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex');header('X-Content-Type-Options: nosniff');header("Content-Security-Policy: default-src 'none'");echo $pdf;
