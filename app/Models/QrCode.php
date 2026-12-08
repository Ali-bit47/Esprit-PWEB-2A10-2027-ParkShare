<?php

final class QrCode
{
    private const VERSIONS = [
        1  => [26, 10, [[1, 16]]],
        2  => [44, 16, [[1, 28]]],
        3  => [70, 26, [[1, 44]]],
        4  => [100, 18, [[2, 32]]],
        5  => [134, 24, [[2, 43]]],
        6  => [172, 16, [[4, 27]]],
        7  => [196, 18, [[4, 31]]],
        8  => [242, 22, [[2, 38], [2, 39]]],
        9  => [292, 22, [[3, 36], [2, 37]]],
        10 => [346, 26, [[4, 43], [1, 44]]],
    ];
    private const ALIGN = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34],
        7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    public static function svg(string $text, int $border = 4): string
    {
        $m = self::matrix($text);
        $n = count($m);
        $size = $n + 2 * $border;
        $path = '';
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($m[$y][$x]) {
                    $path .= 'M' . ($x + $border) . ',' . ($y + $border) . 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" shape-rendering="crispEdges" role="img" aria-label="QR code de la réservation">'
            . '<rect width="' . $size . '" height="' . $size . '" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
    }

    public static function matrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $version = 0;
        foreach (self::VERSIONS as $v => [$total, $ec, $groups]) {
            $dataCw = 0;
            foreach ($groups as [$blocks, $cw]) {
                $dataCw += $blocks * $cw;
            }
            if (4 + ($v < 10 ? 8 : 16) + 8 * count($bytes) <= $dataCw * 8) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            throw new InvalidArgumentException('Texte trop long pour le QR code.');
        }
        [$total, $ecLen, $groups] = self::VERSIONS[$version];
        $dataCw = 0;
        foreach ($groups as [$blocks, $cw]) {
            $dataCw += $blocks * $cw;
        }

        $bits = [];
        $push = static function (int $value, int $len) use (&$bits): void {
            for ($i = $len - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };
        $push(4, 4);
        $push(count($bytes), $version < 10 ? 8 : 16);
        foreach ($bytes as $b) {
            $push($b, 8);
        }
        $push(0, min(4, $dataCw * 8 - count($bits)));
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $data = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $data[] = $byte;
        }
        for ($pad = 0xEC; count($data) < $dataCw; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }

        $divisor = self::divisor($ecLen);
        $dataBlocks = [];
        $ecBlocks = [];
        $pos = 0;
        foreach ($groups as [$blocks, $cw]) {
            for ($b = 0; $b < $blocks; $b++) {
                $chunk = array_slice($data, $pos, $cw);
                $pos += $cw;
                $dataBlocks[] = $chunk;
                $ecBlocks[] = self::remainder($chunk, $divisor);
            }
        }
        $final = [];
        $maxData = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$i])) {
                    $final[] = $blk[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($ecBlocks as $blk) {
                $final[] = $blk[$i];
            }
        }

        $size = 17 + 4 * $version;
        $modules = array_fill(0, $size, array_fill(0, $size, 0));
        $isFn = array_fill(0, $size, array_fill(0, $size, false));
        $set = static function (int $x, int $y, bool $dark) use (&$modules, &$isFn, $size): void {
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                $modules[$y][$x] = $dark ? 1 : 0;
                $isFn[$y][$x] = true;
            }
        };

        for ($i = 0; $i < $size; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $dist !== 2 && $dist !== 4);
                }
            }
        }
        $al = self::ALIGN[$version];
        $last = count($al) - 1;
        foreach ($al as $i => $ax) {
            foreach ($al as $j => $ay) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        self::drawFormat($set, $size, 0);
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $vbits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($vbits >> $i) & 1) === 1;
                $a = $size - 11 + $i % 3;
                $b = intdiv($i, 3);
                $set($a, $b, $bit);
                $set($b, $a, $bit);
            }
        }

        $i = 0;
        $totalBits = count($final) * 8;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vert : $vert;
                    if (!$isFn[$y][$x] && $i < $totalBits) {
                        $modules[$y][$x] = ($final[$i >> 3] >> (7 - ($i & 7))) & 1;
                        $i++;
                    }
                }
            }
        }

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $trial = self::applyMask($modules, $isFn, $size, $mask);
            $score = self::penalty($trial, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
            }
        }
        $result = self::applyMask($modules, $isFn, $size, $bestMask);
        $set2 = static function (int $x, int $y, bool $dark) use (&$result, $size): void {
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                $result[$y][$x] = $dark ? 1 : 0;
            }
        };
        self::drawFormat($set2, $size, $bestMask);
        return $result;
    }

    private static function drawFormat(callable $set, int $size, int $mask): void
    {
        $data = (0 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, $bit($i));
        }
        $set(8, 7, $bit(6));
        $set(8, 8, $bit(7));
        $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, $bit($i));
        }
        $set(8, $size - 8, true);
    }

    private static function applyMask(array $modules, array $isFn, int $size, int $mask): array
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFn[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if ($invert) {
                    $modules[$y][$x] ^= 1;
                }
            }
        }
        return $modules;
    }

    private static function penalty(array $m, int $size): int
    {
        $score = 0;
        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            $row = implode('', $m[$y]);
            $col = '';
            for ($x = 0; $x < $size; $x++) {
                $col .= $m[$x][$y];
                $dark += $m[$y][$x];
            }
            foreach ([$row, $col] as $line) {
                if (preg_match_all('/0{5,}|1{5,}/', $line, $runs)) {
                    foreach ($runs[0] as $run) {
                        $score += 3 + strlen($run) - 5;
                    }
                }
                $score += 40 * (preg_match_all('/(?=10111010000|00001011101)/', $line));
            }
        }
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        $total = $size * $size;
        $k = (int) ceil(abs($dark * 20 - $total * 10) / $total) - 1;
        return $score + max(0, $k) * 10;
    }

    private static function mul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    private static function divisor(int $degree): array
    {
        $result = array_fill(0, $degree - 1, 0);
        $result[] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::mul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::mul($root, 0x02);
        }
        return $result;
    }

    private static function remainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::mul($coef, $factor);
            }
        }
        return $result;
    }
}
