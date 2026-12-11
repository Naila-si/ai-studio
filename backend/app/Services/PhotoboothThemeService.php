<?php

namespace App\Services;

class PhotoboothThemeService
{
    public function all(): array
    {
        $negative =
            "person, people, human, woman, man, face, portrait, " .
            "body, human silhouette, character, model, text, watermark, " .
            "blurry, low quality, distorted architecture";

        return [
            'graduation' => [
                'name' => 'Wisuda',
                'description' => 'Studio Graduation Portrait',
                'background_prompt' =>
                    'empty elegant graduation photography studio background, ' .
                    'luxurious academic photo studio, black and gold decorations, ' .
                    'graduation caps and diploma decorations on the sides, ' .
                    'beautiful gold curtains, elegant flowers, ' .
                    'professional photography studio, ' .
                    'warm soft lighting, realistic photography, ' .
                    'empty center area for a person, vertical composition',
                'outfit_prompt' =>
                    'elegant black graduation gown, gold graduation sash, ' .
                    'formal academic robe, realistic fabric folds, ' .
                    'professional graduation attire',
                'negative_prompt' => $negative,
            ],

            'corporate' => [
                'name' => 'Professional Headshot',
                'description' => 'Corporate and LinkedIn Portrait',
                'background_prompt' =>
                    'empty modern corporate photography studio, ' .
                    'minimalist elegant office interior, ' .
                    'large windows, soft daylight, neutral beige and gray colors, ' .
                    'professional architectural background, ' .
                    'empty center area for a person, vertical composition',
                'outfit_prompt' =>
                    'elegant formal black business blazer, white formal shirt, ' .
                    'professional corporate business attire',
                'negative_prompt' => $negative,
            ],

            'cyberpunk' => [
                'name' => 'Cyberpunk',
                'description' => 'Futuristic Neon Portrait',
                'background_prompt' =>
                    'empty futuristic cyberpunk city photography background, ' .
                    'neon purple and blue lights, futuristic architecture, ' .
                    'glowing signs without readable text, cinematic atmosphere, ' .
                    'wet reflective streets, empty center foreground, ' .
                    'vertical composition',
                'outfit_prompt' =>
                    'futuristic cyberpunk fashion jacket, detailed neon accents, ' .
                    'black futuristic clothing, realistic fabric',
                'negative_prompt' => $negative,
            ],

            'wedding' => [
                'name' => 'Prewedding',
                'description' => 'Romantic Wedding Aesthetic',
                'background_prompt' =>
                    'empty romantic wedding photography studio background, ' .
                    'luxurious flower garden, white roses, elegant floral arch, ' .
                    'soft natural sunlight, dreamy romantic atmosphere, ' .
                    'beautiful pastel colors, empty center area for a couple, ' .
                    'vertical composition',
                'outfit_prompt' =>
                    'elegant luxury wedding dress, beautiful lace details, ' .
                    'realistic bridal fabric',
                'negative_prompt' => $negative,
            ],

            'anime' => [
                'name' => 'Anime Illustration',
                'description' => 'Anime Inspired Fantasy Portrait',
                'background_prompt' =>
                    'beautiful empty Japanese anime fantasy landscape, ' .
                    'magical green garden, beautiful flowers, ' .
                    'dreamy blue sky, soft pastel colors, ' .
                    'Japanese hand painted animation aesthetic, ' .
                    'empty foreground, vertical composition',
                'outfit_prompt' =>
                    'beautiful fantasy anime inspired elegant outfit, ' .
                    'detailed colorful clothing',
                'negative_prompt' => $negative,
            ],

            'yearbook' => [
                'name' => 'Yearbook 90s',
                'description' => '1990s Retro School Portrait',
                'background_prompt' =>
                    'empty 1990s retro school photography studio background, ' .
                    'classic blue and purple gradient backdrop, ' .
                    'vintage school portrait studio, nostalgic 1990s aesthetic, ' .
                    'soft flash photography, empty center area for a person, ' .
                    'vertical composition',
                'outfit_prompt' =>
                    'classic 1990s school fashion, vintage formal outfit, ' .
                    'retro clothing style',
                'negative_prompt' => $negative,
            ],
        ];
    }

    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }
}