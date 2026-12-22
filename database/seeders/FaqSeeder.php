<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'Jam berapa waktu check-in dan check-out?',
                'answer' => 'Check-in bebas, bisa datang kapan saja asal kamar sudah siap (kabari kami lewat WhatsApp sebelum tiba). Check-out paling lambat jam 13.00 WITA. Jika perlu pulang lebih sore, tanyakan dulu ke kami.',
                'category' => 'Pemesanan',
                'sort_order' => 1,
            ],
            [
                'question' => 'Apakah tersedia layanan antar-jemput?',
                'answer' => 'Saat ini kami tidak menyediakan layanan antar-jemput resmi. Namun, kami bisa membantu mencarikan transportasi lokal jika dibutuhkan.',
                'category' => 'Fasilitas',
                'sort_order' => 2,
            ],
            [
                'question' => 'Metode pembayaran apa saja yang diterima?',
                'answer' => 'Kami menerima pembayaran melalui transfer bank (Virtual Account), e-Wallet (GoPay, OVO, Dana), dan pembayaran tunai di tempat bagi tamu yang melakukan booking langsung di resepsionis.',
                'category' => 'Pembayaran',
                'sort_order' => 3,
            ],
            [
                'question' => 'Apakah sarapan termasuk dalam harga kamar?',
                'answer' => 'Harga kamar yang tertera belum termasuk sarapan (Room Only), namun di sekitar penginapan banyak terdapat warung makan yang bisa dijangkau dengan mudah.',
                'category' => 'Fasilitas',
                'sort_order' => 4,
            ],
            [
                'question' => 'Bagaimana kebijakan pembatalan (cancellation policy) di sini?',
                'answer' => 'Pembatalan dapat dilakukan tanpa biaya jika dilakukan maksimal H-2 sebelum tanggal check-in. Pembatalan setelah itu atau No-Show akan dikenakan biaya 1 malam pertama.',
                'category' => 'Kebijakan',
                'sort_order' => 5,
            ],
            [
                'question' => 'Bagaimana cara kerja poin member?',
                'answer' => 'Setiap kali selesai menginap sebagai member, Anda otomatis mendapat poin sebesar 5% dari total pembayaran. Nilai poin setara Rupiah dan berlaku selama 18 bulan.',
                'category' => 'Poin Loyalitas',
                'sort_order' => 6,
            ],
            [
                'question' => 'Bagaimana cara memakai poin untuk potongan harga?',
                'answer' => 'Poin bisa langsung dipakai di halaman checkout mulai dari 5.000 poin (Rp5.000), maksimal 20% dari harga kamar. Poin tidak bisa digabung dengan kode promo dalam satu pesanan.',
                'category' => 'Poin Loyalitas',
                'sort_order' => 7,
            ],
        ];

        foreach ($faqs as $faq) {
            \App\Models\Faq::firstOrCreate(
                ['question' => $faq['question']],
                $faq
            );
        }
    }
}
