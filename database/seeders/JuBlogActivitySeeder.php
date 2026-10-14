<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\ActivityModerationHistory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Imports the ten Sustainability Office blog posts from https://ju.ion.bd/blog
 * as published activities, each with a generated cover image and a source link.
 */
class JuBlogActivitySeeder extends Seeder
{
    protected const COVER_WIDTH = 1200;

    protected const COVER_HEIGHT = 630;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tag::ensurePredefined();

        $author = User::where('email', 'admin@juniv.edu')->first() ?? User::firstOrFail();

        /** @var list<array{slug: string, title: string, intro: string, category: string, color: string, published_at: string, author: string, source_url: string, activity_types: list<string>, sdg_goals: list<int>, description: string}> $posts */
        $posts = json_decode((string) file_get_contents(database_path('seeders/data/ju-blog-posts.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($posts as $post) {
            $publishedAt = Carbon::parse($post['published_at'])->setTime(10, 0);

            $activity = Activity::firstOrNew(['title' => $post['title']]);
            $activity->fill([
                'user_id' => $activity->user_id ?? $author->id,
                'intro' => $post['intro'],
                'description' => $post['description'],
                'activity_types' => $post['activity_types'],
                'sdg_goals' => $post['sdg_goals'],
                'evidence_url' => $post['source_url'],
                'status' => Activity::STATUS_PUBLISH,
                'reviewed_by' => $author->id,
                'reviewed_at' => $publishedAt,
            ]);
            $activity->created_at = $publishedAt;
            $activity->updated_at = $publishedAt;
            $activity->save();

            $activity->syncTags([$post['category']]);

            $this->attachCoverImage($activity, $post);

            $activity->attachments()->updateOrCreate(
                ['type' => ActivityAttachment::TYPE_LINK, 'url' => $post['source_url']],
                ['title' => 'Original post on ju.ion.bd ('.$post['author'].')'],
            );

            if (! $activity->moderationHistories()->exists()) {
                ActivityModerationHistory::create([
                    'activity_id' => $activity->id,
                    'user_id' => $author->id,
                    'status' => Activity::STATUS_PUBLISH,
                    'comment' => 'Imported from the JU Sustainability Office blog.',
                    'action' => 'approved',
                ]);
            }
        }
    }

    /**
     * Render and attach a cover image mirroring the source post header.
     *
     * @param  array{slug: string, title: string, category: string, color: string, sdg_goals: list<int>}  $post
     */
    protected function attachCoverImage(Activity $activity, array $post): void
    {
        $path = 'activities/attachments/ju-blog-'.$post['slug'].'.png';

        Storage::disk('public')->put($path, $this->renderCover($post));

        $activity->attachments()->updateOrCreate(
            ['type' => ActivityAttachment::TYPE_IMAGE, 'file_path' => $path],
            [
                'title' => 'Cover: '.$post['title'],
                'file_name' => basename($path),
                'file_size' => Storage::disk('public')->size($path),
                'mime_type' => 'image/png',
            ],
        );
    }

    /**
     * Draw a PNG cover: SDG-colour gradient, category pill, title and goal chips.
     *
     * @param  array{title: string, category: string, color: string, sdg_goals: list<int>}  $post
     */
    protected function renderCover(array $post): string
    {
        $width = self::COVER_WIDTH;
        $height = self::COVER_HEIGHT;
        $fontBold = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $fontRegular = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');

        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);

        [$r, $g, $b] = sscanf($post['color'], '#%02x%02x%02x');
        $dark = [0x04, 0x10, 0x1F];

        // Diagonal gradient from the SDG colour to a 70/30 mix with deep navy.
        for ($x = 0; $x < $width + $height; $x++) {
            $t = $x / ($width + $height);
            $mix = fn (int $channel, int $darkChannel): int => (int) round($channel + ($channel * 0.7 + $darkChannel * 0.3 - $channel) * $t);
            $lineColor = imagecolorallocate($image, $mix($r, $dark[0]), $mix($g, $dark[1]), $mix($b, $dark[2]));
            imageline($image, $x, 0, $x - $height, $height, $lineColor);
            imageline($image, $x + 1, 0, $x + 1 - $height, $height, $lineColor);
        }

        $glow = imagecolorallocatealpha($image, 255, 255, 255, 112);
        imagefilledellipse($image, 60, 40, 520, 520, $glow);
        $ring = imagecolorallocatealpha($image, 255, 255, 255, 105);
        imagesetthickness($image, 3);
        imageellipse($image, $width - 120, $height - 60, 560, 560, $ring);
        imageellipse($image, $width - 120, $height - 60, 380, 380, $ring);

        $white = imagecolorallocate($image, 255, 255, 255);
        $softWhite = imagecolorallocatealpha($image, 255, 255, 255, 30);
        $ink = imagecolorallocate($image, 0x0A, 0x1F, 0x3A);

        // Category pill.
        $label = mb_strtoupper($post['category']);
        $labelBox = imagettfbbox(15, 0, $fontBold, $label);
        $pillWidth = $labelBox[2] - $labelBox[0] + 40;
        imagefilledrectangle($image, 80 + 18, 80, 80 + $pillWidth - 18, 120, $white);
        imagefilledellipse($image, 80 + 18, 100, 40, 40, $white);
        imagefilledellipse($image, 80 + $pillWidth - 18, 100, 40, 40, $white);
        imagettftext($image, 15, 0, 100, 108, $ink, $fontBold, $label);

        // Title, word-wrapped.
        $lines = $this->wrapText($post['title'], $fontBold, 44, $width - 220);
        $y = 210;
        foreach (array_slice($lines, 0, 4) as $line) {
            imagettftext($image, 44, 0, 80, $y, $white, $fontBold, $line);
            $y += 64;
        }

        // SDG goal chips.
        $chipX = 80;
        foreach ($post['sdg_goals'] as $goal) {
            $chip = 'SDG '.$goal;
            $chipBox = imagettfbbox(14, 0, $fontBold, $chip);
            $chipWidth = $chipBox[2] - $chipBox[0] + 28;
            imagefilledrectangle($image, $chipX, $height - 120, $chipX + $chipWidth, $height - 86, $softWhite);
            imagettftext($image, 14, 0, $chipX + 14, $height - 96, $ink, $fontBold, $chip);
            $chipX += $chipWidth + 12;
        }

        imagettftext($image, 15, 0, 80, $height - 44, $white, $fontRegular, 'Jahangirnagar University · Sustainability Office');

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }

    /**
     * Split text into lines that fit within the given pixel width.
     *
     * @return list<string>
     */
    protected function wrapText(string $text, string $font, int $size, int $maxWidth): array
    {
        $lines = [];
        $current = '';

        foreach (explode(' ', $text) as $word) {
            $candidate = trim($current.' '.$word);
            $box = imagettfbbox($size, 0, $font, $candidate);

            if ($current !== '' && ($box[2] - $box[0]) > $maxWidth) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }
}
