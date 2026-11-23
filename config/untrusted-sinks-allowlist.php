<?php

declare(strict_types=1);

/**
 * Raw sink calls of this package that are fine, each with its reason (Core skill ddd-untrusted-input-specialist).
 * Checked by tests/UntrustedSinkScanTest.php.
 */
return [
    ['file' => 'src/Domain/Batch/Services/Geo/GoogleGeoService.php', 'sink' => 'http-client', 'reason' => 'fixed-host client of the Google geocoding APIs'],
    ['file' => 'src/Domain/Batch/Services/Geo/GooglePlacesService.php', 'sink' => 'http-client', 'reason' => 'fixed-host client of the Google Places API'],
];
