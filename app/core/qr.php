<?php

function qrMatrix(string $text): array
{
    $table = [
        1 => [10, [[1, 16]]],
        2 => [16, [[1, 28]]],
 3 => [26, [[1, 44]]],
        4 => [18, [[2, 32]]],
 5 => [24, [[2, 43]]],
        6 => [16, [[4, 27]]],
        7 => [18, [[4, 31]]],
        8 => [22, [[2, 38], [2, 39]]],
 9 => [22, [[3, 36], [2, 37]]],
        10 => [26, [[4, 43], [1, 44]]],
    ];
    $alignment = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34],
 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    $bytes = array_values(unpack('C*', $text) ?: []);
    $version = 0;
    foreach ($table as $v => [$eccLen, $groups]) {
        $capacity = 0;
        foreach ($groups as [$count, $data]) {
     $capacity += $count * $data;
        }
 $needBits = 4 + ($v < 10 ? 8 : 16) + 8 * count($bytes);
        if ($needBits <= $capacity * 8) {
     $version = $v;
     break;
        }
    }
    if ($version === 0) {
        throw new InvalidArgumentException('Texte trop long pour le QR code.');
    }
    [$eccLen, $groups] = $table[$version];
    $dataCapacity = 0;
    foreach ($groups as [$count, $data]) {
        $dataCapacity += $count * $data;
    }

    $bits = [];
    $push = static function (int $value, int $length) use (&$bits): void {
 for ($i = $length - 1; $i >= 0; $i--) {
     $bits[] = ($value >> $i) & 1;
        }
    };
    $push(0b0100, 4);
    $push(count($bytes), $version < 10 ? 8 : 16);
    foreach ($bytes as $byte) {
        $push($byte, 8);
    }
    $push(0, min(4, $dataCapacity * 8 - count($bits)));
    while (count($bits) % 8 !== 0) {
        $bits[] = 0;
    }
    $codewords = [];
    foreach (array_chunk($bits, 8) as $chunk) {
        $codewords[] = bindec(implode('', $chunk));
    }
    for ($pad = 0xEC; count($codewords) < $dataCapacity; $pad ^= 0xEC ^ 0x11) {
 $codewords[] = $pad;
    }

    $divisor = qrRsDivisor($eccLen);
    $blocks = [];
    $offset = 0;
    foreach ($groups as [$count, $dataLen]) {
        for ($i = 0; $i < $count; $i++) {
     $data = array_slice($codewords, $offset, $dataLen);
     $offset += $dataLen;
     $blocks[] = ['data' => $data, 'ecc' => qrRsRemainder($data, $divisor)];
 }
    }
    $final = [];
    $maxData = max(array_map(static fn(array $b): int => count($b['data']), $blocks));
    for ($i = 0; $i < $maxData; $i++) {
        foreach ($blocks as $block) {
     if ($i < count($block['data'])) {
  $final[] = $block['data'][$i];
     }
        }
    }
    for ($i = 0; $i < $eccLen; $i++) {
 foreach ($blocks as $block) {
     $final[] = $block['ecc'][$i];
        }
    }

    $size = $version * 4 + 17;
    $modules = array_fill(0, $size, array_fill(0, $size, false));
    $isFunction = array_fill(0, $size, array_fill(0, $size, false));
    $set = static function (int $x, int $y, bool $dark) use (&$modules, &$isFunction, $size): void {
        if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
     $modules[$y][$x] = $dark;
     $isFunction[$y][$x] = true;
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
    $positions = $alignment[$version];
    $n = count($positions);
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
     if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
  continue;
     }
     for ($dy = -2; $dy <= 2; $dy++) {
         for ($dx = -2; $dx <= 2; $dx++) {
      $set($positions[$i] + $dx, $positions[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
         }
     }
        }
    }

    $drawFormat = static function (int $mask) use ($set, $size): void {
        $data = (0 << 3) | $mask;
 $rem = $data;
        for ($i = 0; $i < 10; $i++) {
     $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
 }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn(int $i): bool => (($bits >> $i) & 1) === 1;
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
    };
    $drawFormat(0);

    if ($version >= 7) {
 $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
     $dark = (($bits >> $i) & 1) === 1;
     $a = $size - 11 + $i % 3;
            $b = intdiv($i, 3);
     $set($a, $b, $dark);
     $set($b, $a, $dark);
        }
    }

    $index = 0;
    $total = count($final) * 8;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
     $right = 5;
        }
 for ($vert = 0; $vert < $size; $vert++) {
            for ($j = 0; $j < 2; $j++) {
         $x = $right - $j;
         $upward = (($right + 1) & 2) === 0;
  $y = $upward ? $size - 1 - $vert : $vert;
         if (!$isFunction[$y][$x] && $index < $total) {
      $modules[$y][$x] = ((($final[$index >> 3] >> (7 - ($index & 7))) & 1) === 1);
      $index++;
  }
     }
        }
    }

    $applyMask = static function (int $mask) use (&$modules, $isFunction, $size): void {
 for ($y = 0; $y < $size; $y++) {
     for ($x = 0; $x < $size; $x++) {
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
         if ($invert && !$isFunction[$y][$x]) {
      $modules[$y][$x] = !$modules[$y][$x];
  }
     }
        }
    };

    $bestMask = 0;
    $bestPenalty = PHP_INT_MAX;
    for ($mask = 0; $mask < 8; $mask++) {
        $applyMask($mask);
        $drawFormat($mask);
        $penalty = qrPenalty($modules, $size);
        if ($penalty < $bestPenalty) {
     $bestPenalty = $penalty;
     $bestMask = $mask;
 }
        $applyMask($mask);
    }
    $applyMask($bestMask);
    $drawFormat($bestMask);

    return $modules;
}

function qrGfMultiply(int $x, int $y): int
{
    $z = 0;
    for ($i = 7; $i >= 0; $i--) {
        $z = ($z << 1) ^ (($z >> 7) * 0x11D);
        $z ^= (($y >> $i) & 1) * $x;
    }
    return $z;
}

function qrRsDivisor(int $degree): array
{
    $result = array_fill(0, $degree, 0);
    $result[$degree - 1] = 1;
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        for ($j = 0; $j < $degree; $j++) {
     $result[$j] = qrGfMultiply($result[$j], $root);
     if ($j + 1 < $degree) {
  $result[$j] ^= $result[$j + 1];
     }
 }
        $root = qrGfMultiply($root, 0x02);
    }
    return $result;
}

function qrRsRemainder(array $data, array $divisor): array
{
    $result = array_fill(0, count($divisor), 0);
    foreach ($data as $byte) {
        $factor = $byte ^ array_shift($result);
        $result[] = 0;
        foreach ($divisor as $i => $coefficient) {
     $result[$i] ^= qrGfMultiply($coefficient, $factor);
        }
    }
    return $result;
}

function qrPenalty(array $m, int $size): int
{
    $penalty = 0;
    $dark = 0;
    for ($y = 0; $y < $size; $y++) {
 for ($x = 0; $x < $size; $x++) {
     $dark += $m[$y][$x] ? 1 : 0;
     if ($x < $size - 1 && $y < $size - 1 && $m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) {
         $penalty += 3;
     }
 }
    }
    foreach ([false, true] as $columns) {
        for ($a = 0; $a < $size; $a++) {
     $line = '';
     $run = 1;
     for ($b = 0; $b < $size; $b++) {
         $cell = $columns ? $m[$b][$a] : $m[$a][$b];
  $line .= $cell ? '1' : '0';
         if ($b > 0) {
      $prev = $columns ? $m[$b - 1][$a] : $m[$a][$b - 1];
      if ($prev === $cell) {
          $run++;
          if ($run === 5) {
       $penalty += 3;
   } elseif ($run > 5) {
       $penalty++;
          }
      } else {
          $run = 1;
      }
         }
     }
     $penalty += 40 * (substr_count($line, '10111010000') + substr_count($line, '00001011101'));
        }
    }
    $total = $size * $size;
    $penalty += (int) (ceil(abs($dark * 20 - $total * 10) / $total) - 1) * 10;
    return $penalty;
}

function qrSvg(string $text, int $pixels = 320, int $margin = 4, string $dark = '#0b0908', string $light = '#ffffff'): string
{
    $modules = qrMatrix($text);
    $size = count($modules);
    $full = $size + $margin * 2;
    $path = '';
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
     if ($modules[$y][$x]) {
  $path .= 'M' . ($x + $margin) . ',' . ($y + $margin) . 'h1v1h-1z';
     }
        }
    }
    $dark = preg_match('/^#[0-9a-f]{3,8}$/i', $dark) ? $dark : '#000000';
    $light = preg_match('/^#[0-9a-f]{3,8}$/i', $light) ? $light : '#ffffff';

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $full . ' ' . $full . '" width="' . $pixels . '" height="' . $pixels . '" shape-rendering="crispEdges" role="img" aria-label="QR code">'
        . '<rect width="100%" height="100%" fill="' . $light . '"/>'
        . '<path d="' . $path . '" fill="' . $dark . '"/></svg>';
}
