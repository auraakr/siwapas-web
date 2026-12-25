<?php

namespace Database\Seeders;

use App\Domain\Content\Models\Testimonial;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;

class SampleTestimonialSeeder extends Seeder
{
    use GuardsSampleData;

    /**
     * Seed example visitor testimonials for demos. Every name is marked "Contoh" so the quotes are
     * never mistaken for real reviews; siwapas:purge-sample-data removes them by that label.
     */
    public function run(): void
    {
        if ($this->sampleDataBlocked()) {
            return;
        }

        $samples = [
            [
                'name' => 'Rina Marlina (Contoh)',
                'origin' => 'Bandung',
                'rating' => 5,
                'quote' => [
                    'id' => 'Suasananya tenang, dekat sungai, dan warganya ramah sekali. Anak-anak betah main di sini seharian.',
                    'en' => 'Calm surroundings by the river and very friendly locals. The kids happily played here all day.',
                ],
            ],
            [
                'name' => 'Dimas Pratama (Contoh)',
                'origin' => 'Jakarta',
                'rating' => 5,
                'quote' => [
                    'id' => 'Kami menyewa saung untuk gathering kantor. Pemesanannya mudah dan tempatnya bersih, cocok untuk rombongan.',
                    'en' => 'We rented a gazebo for our office gathering. Booking was easy and the place was clean, great for groups.',
                ],
            ],
            [
                'name' => 'Siti Aisyah (Contoh)',
                'origin' => 'Cimahi',
                'rating' => 4,
                'quote' => [
                    'id' => 'Jajanan UMKM-nya enak dan harganya bersahabat. Pasti kembali lagi bersama keluarga besar.',
                    'en' => 'The local snacks are tasty and fairly priced. We will definitely come back with the whole family.',
                ],
            ],
        ];

        foreach ($samples as $position => $sample) {
            Testimonial::query()->updateOrCreate(['name' => $sample['name']], $sample + [
                'sort_order' => $position + 1,
                'is_published' => true,
            ]);
        }
    }
}
