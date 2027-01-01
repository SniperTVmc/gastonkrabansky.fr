<?php

final class MmdbReader
{
    private $handle;
    private array $meta = [];
    private int $nodeCount = 0;
    private int $recordSize = 0;
    private int $nodeBytes = 0;
    private int $treeSize = 0;
    private int $dataStart = 0;
    private int $ipVersion = 4;
    private int $ipv4Start = 0;

    public function __construct(string $file)
    {
        $handle = @fopen($file, 'rb');
        if ($handle === false) {
     throw new RuntimeException('Base de géolocalisation illisible.');
        }
        $this->handle = $handle;

        $size = (int) filesize($file);
 $tailLength = min($size, 131072);
        fseek($handle, $size - $tailLength);
        $tail = (string) fread($handle, $tailLength);
        $marker = strrpos($tail, "\xAB\xCD\xEFMaxMind.com");
        if ($marker === false) {
     throw new RuntimeException('Fichier MMDB invalide.');
        }
        $metaStart = $size - $tailLength + $marker + 14;
        [$meta] = $this->decode($metaStart, $metaStart);
        $this->meta = is_array($meta) ? $meta : [];

        $this->nodeCount = (int) ($this->meta['node_count'] ?? 0);
        $this->recordSize = (int) ($this->meta['record_size'] ?? 0);
        $this->ipVersion = (int) ($this->meta['ip_version'] ?? 4);
 if ($this->nodeCount <= 0 || !in_array($this->recordSize, [24, 28, 32], true)) {
     throw new RuntimeException('Métadonnées MMDB invalides.');
        }
        $this->nodeBytes = intdiv($this->recordSize * 2, 8);
        $this->treeSize = $this->nodeCount * $this->nodeBytes;
        $this->dataStart = $this->treeSize + 16;

        if ($this->ipVersion === 6) {
     $node = 0;
            for ($i = 0; $i < 96 && $node < $this->nodeCount; $i++) {
         $node = $this->record($node, 0);
     }
     $this->ipv4Start = $node;
        }
    }

    public function __destruct()
    {
 if (is_resource($this->handle)) {
     fclose($this->handle);
        }
    }

    public function metadata(): array
    {
        return $this->meta;
    }

    public function get(string $ip): ?array
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
     return null;
        }
        $length = strlen($packed);
 if ($length === 16 && $this->ipVersion === 4) {
     return null;
        }
        $node = ($length === 4 && $this->ipVersion === 6) ? $this->ipv4Start : 0;
        $bits = $length * 8;
        for ($i = 0; $i < $bits && $node < $this->nodeCount; $i++) {
     $bit = (ord($packed[$i >> 3]) >> (7 - ($i & 7))) & 1;
     $node = $this->record($node, $bit);
 }
        if ($node <= $this->nodeCount) {
     return null;
        }
 [$value] = $this->decode($this->treeSize + ($node - $this->nodeCount), $this->dataStart);
 return is_array($value) ? $value : null;
    }

    private function read(int $position, int $length): string
    {
        fseek($this->handle, $position);
        $data = $length > 0 ? fread($this->handle, $length) : '';
 if ($data === false || strlen($data) < $length) {
     throw new RuntimeException('Lecture MMDB incomplète.');
        }
 return $data;
    }

    private function record(int $node, int $bit): int
    {
        $b = array_values(unpack('C*', $this->read($node * $this->nodeBytes, $this->nodeBytes)));
        switch ($this->recordSize) {
     case 24:
  return $bit ? ($b[3] << 16 | $b[4] << 8 | $b[5]) : ($b[0] << 16 | $b[1] << 8 | $b[2]);
     case 28:
  return $bit
      ? (($b[3] & 0x0F) << 24 | $b[4] << 16 | $b[5] << 8 | $b[6])
      : (($b[3] & 0xF0) << 20 | $b[0] << 16 | $b[1] << 8 | $b[2]);
     default:
         return $bit
      ? ($b[4] << 24 | $b[5] << 16 | $b[6] << 8 | $b[7])
      : ($b[0] << 24 | $b[1] << 16 | $b[2] << 8 | $b[3]);
        }
    }

    private function decode(int $position, int $base): array
    {
        $control = ord($this->read($position, 1));
        $position++;
        $type = $control >> 5;

        if ($type === 1) {
     $ss = ($control >> 3) & 3;
     $vvv = $control & 7;
     $bytes = array_values(unpack('C*', $this->read($position, $ss + 1)));
     $position += $ss + 1;
     $pointer = match ($ss) {
         0 => ($vvv << 8) | $bytes[0],
  1 => (($vvv << 16) | ($bytes[0] << 8) | $bytes[1]) + 2048,
  2 => (($vvv << 24) | ($bytes[0] << 16) | ($bytes[1] << 8) | $bytes[2]) + 526336,
  default => ($bytes[0] << 24) | ($bytes[1] << 16) | ($bytes[2] << 8) | $bytes[3],
     };
     [$value] = $this->decode($base + $pointer, $base);
            return [$value, $position];
 }

 if ($type === 0) {
     $type = 7 + ord($this->read($position, 1));
            $position++;
 }

        $size = $control & 0x1F;
        if ($size === 29) {
     $size = 29 + ord($this->read($position, 1));
     $position += 1;
        } elseif ($size === 30) {
            $size = 285 + unpack('n', $this->read($position, 2))[1];
            $position += 2;
        } elseif ($size === 31) {
     $b = array_values(unpack('C*', $this->read($position, 3)));
     $size = 65821 + ($b[0] << 16 | $b[1] << 8 | $b[2]);
     $position += 3;
        }

 switch ($type) {
     case 2:
     case 4:
         return [$this->read($position, $size), $position + $size];
     case 3:
  return [unpack('E', $this->read($position, 8))[1], $position + 8];
     case 15:
         return [unpack('G', $this->read($position, 4))[1], $position + 4];
            case 5:
            case 6:
            case 8:
            case 9:
            case 10:
         $value = 0;
         foreach (array_values(unpack('C*', $this->read($position, $size)) ?: []) as $byte) {
      $value = ($value << 8) | $byte;
         }
         if ($type === 8 && $size === 4 && $value >= 0x80000000) {
      $value -= 0x100000000;
         }
  return [$value, $position + $size];
     case 7:
  $map = [];
  for ($i = 0; $i < $size; $i++) {
      [$key, $position] = $this->decode($position, $base);
      [$val, $position] = $this->decode($position, $base);
      $map[(string) $key] = $val;
         }
  return [$map, $position];
     case 11:
  $list = [];
  for ($i = 0; $i < $size; $i++) {
      [$val, $position] = $this->decode($position, $base);
      $list[] = $val;
  }
         return [$list, $position];
     case 14:
         return [$size !== 0, $position];
     default:
  throw new RuntimeException('Type MMDB non pris en charge : ' . $type);
        }
    }
}
