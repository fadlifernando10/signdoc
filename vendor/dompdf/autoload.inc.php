<?php
/**
 * vendor/dompdf/autoload.inc.php
 * 
 * PLACEHOLDER — Install dompdf:
 * Via Composer: composer require dompdf/dompdf
 * OR download from: https://github.com/dompdf/dompdf/releases
 * 
 * Without dompdf, export_pdf.php outputs HTML that can be printed as PDF.
 * 
 * After installing via composer, require: vendor/autoload.php
 */

// If dompdf is installed via composer, use its autoloader
$composerAutoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}
