<?php

namespace App\Services\Media;

use GdImage;

/**
 * Draws simple flat garment illustrations for DEMO data only (in the spirit of the brief's reference designs).
 * Real product photos replace these through the admin.
 */
class DemoGarmentRenderer
{
    private const W = 1200;
    private const H = 1500;

    /** @param  string  $style  kurta|top|dress|shirt|set */
    public function render(string $style, string $hex, int $variant = 0): GdImage
    {
        $img = imagecreatetruecolor(self::W, self::H);
        imagealphablending($img, true);

        // Soft backdrop: warm sand vertical gradient plus a floor shadow.
        $backdrops = [[244, 239, 231], [236, 241, 238], [241, 236, 243]];
        [$r, $g, $b] = $backdrops[$variant % 3];
        for ($y = 0; $y < self::H; $y++) {
            $t = $y / self::H;
            $c = imagecolorallocate($img, (int) ($r - 14 * $t), (int) ($g - 14 * $t), (int) ($b - 14 * $t));
            imageline($img, 0, $y, self::W, $y, $c);
        }
        $shadow = imagecolorallocatealpha($img, 0, 0, 0, 112);
        imagefilledellipse($img, self::W / 2, 1380, 760, 70, $shadow);

        [$cr, $cg, $cb] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');
        $main = imagecolorallocate($img, $cr, $cg, $cb);
        $dark = imagecolorallocate($img, (int) ($cr * 0.78), (int) ($cg * 0.78), (int) ($cb * 0.78));
        $light = imagecolorallocatealpha($img, 255, 255, 255, 100);

        $shape = $this->shape($style);

        // Angle variants: shift and scale slightly so gallery images differ.
        $dx = [0, -30, 30][$variant % 3];
        $scale = [1.0, 0.94, 0.97][$variant % 3];
        $points = [];
        foreach (array_chunk($shape['body'], 2) as [$x, $y]) {
            $points[] = (int) (self::W / 2 + ($x - 600) * $scale + $dx);
            $points[] = (int) (120 + ($y - 120) * $scale);
        }

        imagefilledpolygon($img, $points, $main);

        foreach ($shape['details'] ?? [] as $detail) {
            $pts = [];
            foreach (array_chunk($detail, 2) as [$x, $y]) {
                $pts[] = (int) (self::W / 2 + ($x - 600) * $scale + $dx);
                $pts[] = (int) (120 + ($y - 120) * $scale);
            }
            imagefilledpolygon($img, $pts, $dark);
        }

        // Highlight sheen down one side for depth.
        $sheen = [];
        foreach (array_chunk($shape['sheen'] ?? [], 2) as [$x, $y]) {
            $sheen[] = (int) (self::W / 2 + ($x - 600) * $scale + $dx);
            $sheen[] = (int) (120 + ($y - 120) * $scale);
        }
        if (count($sheen) >= 6) {
            imagefilledpolygon($img, $sheen, $light);
        }

        imagesetthickness($img, 4);
        foreach ($shape['lines'] ?? [] as [$x1, $y1, $x2, $y2]) {
            imageline(
                $img,
                (int) (self::W / 2 + ($x1 - 600) * $scale + $dx), (int) (120 + ($y1 - 120) * $scale),
                (int) (self::W / 2 + ($x2 - 600) * $scale + $dx), (int) (120 + ($y2 - 120) * $scale),
                $dark,
            );
        }

        return $img;
    }

    /** Polygon coordinates on a 1200×1500 canvas, centred on x=600. */
    private function shape(string $style): array
    {
        return match ($style) {
            'kurta' => [
                'body' => [470, 180, 730, 180, 930, 300, 1010, 620, 880, 660, 820, 470, 860, 1340, 340, 1340, 380, 470, 320, 660, 190, 620, 270, 300],
                'details' => [[540, 180, 660, 180, 600, 280]],
                'sheen' => [400, 480, 460, 480, 430, 1320, 360, 1320],
                'lines' => [[600, 280, 600, 560], [340, 1290, 860, 1290]],
            ],
            'set' => [
                'body' => [470, 180, 730, 180, 930, 300, 1010, 600, 880, 640, 820, 460, 850, 1050, 790, 1050, 770, 1380, 650, 1380, 610, 1080, 590, 1080, 550, 1380, 430, 1380, 410, 1050, 350, 1050, 380, 460, 320, 640, 190, 600, 270, 300],
                'details' => [[540, 180, 660, 180, 600, 270], [350, 1000, 850, 1000, 850, 1050, 350, 1050]],
                'sheen' => [400, 470, 460, 470, 440, 990, 370, 990],
                'lines' => [[600, 270, 600, 520]],
            ],
            'dress' => [
                'body' => [500, 180, 700, 180, 790, 260, 770, 520, 720, 640, 980, 1340, 220, 1340, 480, 640, 430, 520, 410, 260],
                'details' => [[540, 180, 660, 180, 600, 250], [470, 620, 730, 620, 740, 680, 460, 680]],
                'sheen' => [450, 700, 520, 700, 340, 1320, 260, 1320],
                'lines' => [],
            ],
            'top' => [
                'body' => [470, 260, 730, 260, 920, 360, 990, 640, 860, 680, 800, 500, 820, 1080, 380, 1080, 400, 500, 340, 680, 210, 640, 280, 360],
                'details' => [[530, 260, 670, 260, 600, 350]],
                'sheen' => [410, 510, 470, 510, 450, 1060, 390, 1060],
                'lines' => [[380, 1040, 820, 1040]],
            ],
            default => [ // shirt
                'body' => [480, 230, 720, 230, 920, 330, 1000, 760, 870, 790, 810, 480, 830, 1200, 370, 1200, 390, 480, 330, 790, 200, 760, 280, 330],
                'details' => [[480, 230, 600, 330, 560, 380, 450, 250], [720, 230, 600, 330, 640, 380, 750, 250]],
                'sheen' => [420, 500, 480, 500, 460, 1180, 400, 1180],
                'lines' => [[600, 330, 600, 1200], [560, 450, 575, 450], [560, 600, 575, 600], [560, 750, 575, 750], [560, 900, 575, 900], [560, 1050, 575, 1050]],
            ],
        };
    }
}
