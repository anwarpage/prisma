<?php

namespace App\Services;

/**
 * Generator QR Code SVG lokal (ISO/IEC 18004, Byte Mode, ECC Level M, Versi 1–10).
 * Dipakai untuk memindai akun PRISMA di Google Authenticator / Authy secara 100% offline.
 */
class QrCodeSvgService
{
    /**
     * Spesifikasi ECC Level M untuk Versi 1..10:
     * [totalCodewords, eccPerBlock, blocksGroup1, dataCwGroup1, blocksGroup2, dataCwGroup2]
     *
     * @var array<int, array{0:int,1:int,2:int,3:int,4:int,5:int}>
     */
    private const VERSION_SPEC_M = [
        1 => [26, 10, 1, 16, 0, 0],
        2 => [44, 16, 1, 28, 0, 0],
        3 => [70, 26, 1, 44, 0, 0],
        4 => [100, 18, 2, 32, 0, 0],
        5 => [134, 24, 2, 43, 0, 0],
        6 => [172, 16, 4, 27, 0, 0],
        7 => [196, 18, 4, 31, 0, 0],
        8 => [242, 22, 2, 38, 2, 39],
        9 => [292, 22, 3, 36, 2, 37],
        10 => [346, 26, 4, 43, 1, 44],
    ];

    /** @var array<int, list<int>> */
    private const ALIGNMENT_CENTERS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** @var array<int, int> */
    private const VERSION_INFO_BITS = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    public function renderSvg(string $payload, int $quietZone = 3): string
    {
        $matrix = $this->encode($payload);
        $size = count($matrix);
        $viewSize = $size + ($quietZone * 2);

        $pathParts = [];
        for ($y = 0; $y < $size; $y++) {
            $x = 0;
            while ($x < $size) {
                if (! $matrix[$y][$x]) {
                    $x++;

                    continue;
                }
                $runStart = $x;
                while ($x < $size && $matrix[$y][$x]) {
                    $x++;
                }
                $runLen = $x - $runStart;
                $px = $runStart + $quietZone;
                $py = $y + $quietZone;
                $pathParts[] = "M{$px} {$py}h{$runLen}v1h-{$runLen}z";
            }
        }

        $d = implode('', $pathParts);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$viewSize.' '.$viewSize.'" shape-rendering="crispEdges" role="img" aria-label="QR Code Google Authenticator">'
            .'<rect width="'.$viewSize.'" height="'.$viewSize.'" fill="#ffffff"/>'
            .'<path d="'.$d.'" fill="#0f172a"/>'
            .'</svg>';
    }

    /**
     * @return list<list<bool>>
     */
    public function encode(string $data): array
    {
        $len = strlen($data);
        $version = $this->pickVersion($len);
        $spec = self::VERSION_SPEC_M[$version];
        $totalDataCw = ($spec[2] * $spec[3]) + ($spec[4] * $spec[5]);

        // 1. Encode bitstream (Mode 0100 = Byte, Char Count 8-bit for V1..V9 / 16-bit for V10)
        $bits = [];
        $this->appendBits($bits, 0b0100, 4);
        $this->appendBits($bits, $len, $version >= 10 ? 16 : 8);
        for ($i = 0; $i < $len; $i++) {
            $this->appendBits($bits, ord($data[$i]), 8);
        }

        $capacityBits = $totalDataCw * 8;
        $terminatorLen = min(4, $capacityBits - count($bits));
        $this->appendBits($bits, 0, $terminatorLen);

        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($b = 0; $b < 8; $b++) {
                $byte = ($byte << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $byte;
        }

        $padToggle = true;
        while (count($dataCodewords) < $totalDataCw) {
            $dataCodewords[] = $padToggle ? 0xEC : 0x11;
            $padToggle = ! $padToggle;
        }

        // 2. Split into blocks & compute Reed-Solomon ECC
        $eccLen = $spec[1];
        $dataBlocks = [];
        $eccBlocks = [];
        $offset = 0;

        for ($g = 0; $g < 2; $g++) {
            $numBlocks = $g === 0 ? $spec[2] : $spec[4];
            $cwPerBlock = $g === 0 ? $spec[3] : $spec[5];
            for ($b = 0; $b < $numBlocks; $b++) {
                $block = array_slice($dataCodewords, $offset, $cwPerBlock);
                $offset += $cwPerBlock;
                $dataBlocks[] = $block;
                $eccBlocks[] = $this->rsComputeEcc($block, $eccLen);
            }
        }

        // 3. Interleave data & ECC codewords
        $allCodewords = [];
        $maxDataLen = max($spec[3], $spec[5]);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $allCodewords[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $eccLen; $i++) {
            foreach ($eccBlocks as $ecc) {
                $allCodewords[] = $ecc[$i];
            }
        }

        // 4. Build base matrix with function patterns
        $size = ($version * 4) + 17;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunc = array_fill(0, $size, array_fill(0, $size, false));

        $this->drawFunctionPatterns($modules, $isFunc, $version, $size);
        $this->placeCodewords($modules, $isFunc, $allCodewords, $size);

        // 5. Evaluate all 8 masks & pick lowest penalty
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $modules;
            $this->applyMask($candidate, $isFunc, $mask, $size);
            $this->drawFormatBits($candidate, $mask, $size);
            $penalty = $this->computePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix;
    }

    private function pickVersion(int $byteLen): int
    {
        foreach (self::VERSION_SPEC_M as $version => $spec) {
            $totalDataCw = ($spec[2] * $spec[3]) + ($spec[4] * $spec[5]);
            $headerBits = 4 + ($version >= 10 ? 16 : 8);
            $maxBytes = (int) floor((($totalDataCw * 8) - $headerBits) / 8);
            if ($byteLen <= $maxBytes) {
                return $version;
            }
        }

        throw new \InvalidArgumentException('Payload QR terlalu panjang (maksimal 213 byte).');
    }

    /**
     * @param  list<int>  $bits
     */
    private function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private function rsComputeEcc(array $data, int $degree): array
    {
        $generator = $this->rsGeneratorPoly($degree);
        $remainder = array_fill(0, $degree, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $remainder[$i] ^= $this->gfMul($generator[$i], $factor);
            }
        }

        return $remainder;
    }

    /**
     * @return list<int>
     */
    private function rsGeneratorPoly(int $degree): array
    {
        $poly = array_fill(0, $degree, 0);
        $poly[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $poly[$j] = $this->gfMul($poly[$j], $root);
                if ($j + 1 < $degree) {
                    $poly[$j] ^= $poly[$j + 1];
                }
            }
            $root = $this->gfMul($root, 0x02);
        }

        return $poly;
    }

    private function gfMul(int $a, int $b): int
    {
        $result = 0;
        for ($i = 7; $i >= 0; $i--) {
            $result = ($result << 1) ^ (($result >> 7) * 0x11D);
            if ((($b >> $i) & 1) !== 0) {
                $result ^= $a;
            }
        }

        return $result;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunc
     */
    private function drawFunctionPatterns(array &$modules, array &$isFunc, int $version, int $size): void
    {
        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            $this->setFunc($modules, $isFunc, 6, $i, ($i % 2) === 0);
            $this->setFunc($modules, $isFunc, $i, 6, ($i % 2) === 0);
        }

        // 3 Finder patterns + separators
        $this->drawFinder($modules, $isFunc, 3, 3, $size);
        $this->drawFinder($modules, $isFunc, $size - 4, 3, $size);
        $this->drawFinder($modules, $isFunc, 3, $size - 4, $size);

        // Alignment patterns
        $centers = self::ALIGNMENT_CENTERS[$version];
        $num = count($centers);
        for ($i = 0; $i < $num; $i++) {
            for ($j = 0; $j < $num; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $num - 1) || ($i === $num - 1 && $j === 0)) {
                    continue;
                }
                $this->drawAlignment($modules, $isFunc, $centers[$i], $centers[$j]);
            }
        }

        // Reserve format information areas + dark module
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $this->setFunc($modules, $isFunc, 8, $i, false);
                $this->setFunc($modules, $isFunc, $i, 8, false);
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $this->setFunc($modules, $isFunc, $size - 1 - $i, 8, false);
            $this->setFunc($modules, $isFunc, 8, $size - 1 - $i, false);
        }
        $this->setFunc($modules, $isFunc, 8, $size - 8, true);

        // Version information (V >= 7)
        if ($version >= 7 && isset(self::VERSION_INFO_BITS[$version])) {
            $bits = self::VERSION_INFO_BITS[$version];
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) !== 0;
                $a = $size - 11 + ($i % 3);
                $b = intdiv($i, 3);
                $this->setFunc($modules, $isFunc, $a, $b, $bit);
                $this->setFunc($modules, $isFunc, $b, $a, $bit);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunc
     */
    private function setFunc(array &$modules, array &$isFunc, int $x, int $y, bool $dark): void
    {
        $modules[$y][$x] = $dark;
        $isFunc[$y][$x] = true;
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunc
     */
    private function drawFinder(array &$modules, array &$isFunc, int $cx, int $cy, int $size): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx), abs($dy));
                $dark = $dist !== 2 && $dist !== 4;
                $this->setFunc($modules, $isFunc, $x, $y, $dark);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunc
     */
    private function drawAlignment(array &$modules, array &$isFunc, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $this->setFunc($modules, $isFunc, $cx + $dx, $cy + $dy, $dist !== 1);
            }
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunc
     * @param  list<int>  $codewords
     */
    private function placeCodewords(array &$modules, array &$isFunc, array $codewords, int $size): void
    {
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $y = $upward ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if (! $isFunc[$y][$x]) {
                        $dark = false;
                        if ($bitIndex < $totalBits) {
                            $cw = $codewords[intdiv($bitIndex, 8)];
                            $dark = (($cw >> (7 - ($bitIndex % 8))) & 1) !== 0;
                            $bitIndex++;
                        }
                        $modules[$y][$x] = $dark;
                    }
                }
            }
            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<bool>>  $modules
     * @param  list<list<bool>>  $isFunc
     */
    private function applyMask(array &$modules, array &$isFunc, int $mask, int $size): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunc[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($x + $y) % 2) === 0,
                    1 => ($y % 2) === 0,
                    2 => ($x % 3) === 0,
                    3 => (($x + $y) % 3) === 0,
                    4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                    5 => (($x * $y) % 2) + (($x * $y) % 3) === 0,
                    6 => (((($x * $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                    7 => (((($x + $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $modules[$y][$x] = ! $modules[$y][$x];
                }
            }
        }
    }

    /**
     * Format info untuk ECC Level M (format bits = 00 << 3 | mask).
     *
     * @param  list<list<bool>>  $modules
     */
    private function drawFormatBits(array &$modules, int $mask, int $size): void
    {
        // Level M = 00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // Copy 1 (top-left)
        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[7][8] = (($bits >> 6) & 1) !== 0;
        $modules[8][8] = (($bits >> 7) & 1) !== 0;
        $modules[8][7] = (($bits >> 8) & 1) !== 0;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = (($bits >> $i) & 1) !== 0;
        }

        // Copy 2 (top-right & bottom-left)
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = (($bits >> $i) & 1) !== 0;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[$size - 8][8] = true;
    }

    /**
     * @param  list<list<bool>>  $modules
     */
    private function computePenalty(array $modules, int $size): int
    {
        $penalty = 0;

        // Rule 1: runs of 5+ same color
        for ($y = 0; $y < $size; $y++) {
            $runColor = $modules[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }
        for ($x = 0; $x < $size; $x++) {
            $runColor = $modules[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        // Rule 2: 2x2 blocks of same color
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $modules[$y][$x];
                if ($c === $modules[$y][$x + 1] && $c === $modules[$y + 1][$x] && $c === $modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // Rule 4: dark ratio balance
        $darkCount = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($modules[$y][$x]) {
                    $darkCount++;
                }
            }
        }
        $total = $size * $size;
        $k = (int) floor(abs(($darkCount * 20) - ($total * 10)) / $total);
        $penalty += $k * 10;

        return $penalty;
    }
}
