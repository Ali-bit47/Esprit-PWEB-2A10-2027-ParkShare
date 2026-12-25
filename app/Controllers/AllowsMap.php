<?php

trait AllowsMap
{
    protected function allowMap(): void
    {
        header("Content-Security-Policy: default-src 'self'; script-src 'self' https://unpkg.com; "
            . "style-src 'self' 'unsafe-inline' https://unpkg.com; "
            . "img-src 'self' data: https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://unpkg.com; "
            . "connect-src 'self' https://nominatim.openstreetmap.org https://photon.komoot.io");
    }
}
