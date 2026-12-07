<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Booking;
use App\Models\TicketType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@lawangsewu.id'],
            [
                'name' => 'Admin Museum Lawang Sewu',
                'username' => 'admin',
                'role' => 'admin',
                'password' => 'admin123',
            ]
        );

        $visitor = User::updateOrCreate(
            ['email' => 'pengunjung@lawangsewu.id'],
            [
                'name' => 'Pengunjung Lawang Sewu',
                'username' => 'pengunjung',
                'role' => 'visitor',
                'password' => 'pengunjung123',
            ]
        );

        $ticketTypes = [
            [
                'slug' => 'reguler',
                'name' => 'Tiket Reguler',
                'ribbon_label' => 'REGULAR',
                'subtitle' => 'Untuk umum',
                'short_desc' => 'Akses masuk reguler seluruh area museum umum.',
                'full_desc' => 'Tiket masuk standar untuk pengunjung umum. Berlaku untuk satu orang pada tanggal dan jam kunjungan yang dipilih (08.00 - 16.00 WIB). Tunjukkan QR Code kepada petugas di pintu masuk.',
                'price' => 20000,
                'active' => true,
                'image_pos' => '18% 62%',
                'sort_order' => 1,
            ],
            [
                'slug' => 'vip',
                'name' => 'Tiket VIP',
                'ribbon_label' => 'VIP',
                'subtitle' => 'Akses prioritas & pemandu eksklusif',
                'short_desc' => 'Jalur masuk prioritas dan pemandu sejarah eksklusif.',
                'full_desc' => 'Pengalaman kunjungan premium dengan jalur masuk prioritas dan pendampingan pemandu eksklusif. Berlaku untuk satu orang pada tanggal dan jam kunjungan yang dipilih. Tunjukkan QR Code kepada petugas di pintu masuk.',
                'price' => 50000,
                'active' => true,
                'image_pos' => '58% 70%',
                'sort_order' => 2,
            ],
            [
                'slug' => 'pelajar',
                'name' => 'Tiket Pelajar',
                'ribbon_label' => 'PELAJAR',
                'subtitle' => 'Dengan kartu pelajar / mahasiswa',
                'short_desc' => 'Tarif khusus pelajar & mahasiswa aktif dengan kartu identitas.',
                'full_desc' => 'Tiket khusus pelajar dan mahasiswa aktif. Wajib menunjukkan kartu pelajar atau KTM yang masih berlaku saat masuk, dengan nama yang sesuai data pemesanan. Jika tidak dapat menunjukkan kartu, pengunjung membayar selisih harga dengan tiket reguler. Satu tiket berlaku untuk satu orang.',
                'price' => 10000,
                'active' => true,
                'image_pos' => '82% 48%',
                'sort_order' => 3,
            ],
            [
                'slug' => 'rombongan',
                'name' => 'Tiket Rombongan',
                'ribbon_label' => 'ROMBONGAN',
                'subtitle' => 'Untuk rombongan minimal 20 orang',
                'short_desc' => 'Tarif hemat khusus kunjungan rombongan sekolah atau instansi.',
                'full_desc' => 'Tarif khusus untuk rombongan wisata, sekolah, atau instansi dengan minimal 20 pengunjung dalam satu pemesanan.',
                'price' => 12000,
                'active' => true,
                'image_pos' => '40% 85%',
                'sort_order' => 4,
            ],
        ];

        $typesBySlug = [];
        foreach ($ticketTypes as $typeData) {
            $typesBySlug[$typeData['slug']] = TicketType::updateOrCreate(
                ['slug' => $typeData['slug']],
                $typeData
            );
        }

        $today = Carbon::today();

        $bookings = [
            [
                'code' => 'LW-20261215-001',
                'user_id' => $visitor->id,
                'ticket_type_id' => $typesBySlug['reguler']->id,
                'visitor_name' => $visitor->name,
                'ticket_name' => 'Tiket Reguler',
                'variant' => 'reguler',
                'visit_date' => $today->copy()->addDays(5)->format('Y-m-d'),
                'qty' => 2,
                'unit_price' => 20000,
                'total_price' => 40000,
                'payment_method' => 'E-Wallet',
                'status' => 'Dikonfirmasi',
                'used' => false,
            ],
            [
                'code' => 'LW-20261210-002',
                'user_id' => $visitor->id,
                'ticket_type_id' => $typesBySlug['vip']->id,
                'visitor_name' => $visitor->name,
                'ticket_name' => 'Tiket VIP',
                'variant' => 'vip',
                'visit_date' => $today->copy()->format('Y-m-d'),
                'qty' => 1,
                'unit_price' => 50000,
                'total_price' => 50000,
                'payment_method' => 'Transfer Bank',
                'status' => 'Dikonfirmasi',
                'used' => true,
                'used_at' => $today->copy()->setTime(9, 30),
            ],
            [
                'code' => 'LW-20261118-003',
                'user_id' => $visitor->id,
                'ticket_type_id' => $typesBySlug['pelajar']->id,
                'visitor_name' => $visitor->name,
                'ticket_name' => 'Tiket Pelajar',
                'variant' => 'pelajar',
                'visit_date' => $today->copy()->subDays(12)->format('Y-m-d'),
                'qty' => 1,
                'unit_price' => 10000,
                'total_price' => 10000,
                'payment_method' => 'Midtrans (VA, E-Wallet, Qris)',
                'status' => 'Dikonfirmasi',
                'used' => false,
            ],
            [
                'code' => 'LW-20261201-004',
                'user_id' => $visitor->id,
                'ticket_type_id' => $typesBySlug['reguler']->id,
                'visitor_name' => $visitor->name,
                'ticket_name' => 'Tiket Reguler',
                'variant' => 'reguler',
                'visit_date' => $today->copy()->subDays(2)->format('Y-m-d'),
                'qty' => 1,
                'unit_price' => 20000,
                'total_price' => 20000,
                'payment_method' => 'E-Wallet',
                'status' => 'Dibatalkan',
                'used' => false,
            ],
            [
                'code' => 'LW-20261207-005',
                'user_id' => null,
                'ticket_type_id' => $typesBySlug['reguler']->id,
                'visitor_name' => 'Andi Pratama',
                'ticket_name' => 'Tiket Reguler',
                'variant' => 'reguler',
                'visit_date' => $today->copy()->format('Y-m-d'),
                'qty' => 2,
                'unit_price' => 20000,
                'total_price' => 40000,
                'payment_method' => 'E-Wallet',
                'status' => 'Dikonfirmasi',
                'used' => false,
            ],
            [
                'code' => 'LW-20261208-006',
                'user_id' => null,
                'ticket_type_id' => $typesBySlug['pelajar']->id,
                'visitor_name' => 'Siti Nurhaliza',
                'ticket_name' => 'Tiket Pelajar',
                'variant' => 'pelajar',
                'visit_date' => $today->copy()->addDays(1)->format('Y-m-d'),
                'qty' => 1,
                'unit_price' => 10000,
                'total_price' => 10000,
                'payment_method' => 'Transfer Bank',
                'status' => 'Menunggu',
                'used' => false,
            ],
            [
                'code' => 'LW-20261209-007',
                'user_id' => null,
                'ticket_type_id' => $typesBySlug['vip']->id,
                'visitor_name' => 'Abdul Hakim',
                'ticket_name' => 'Tiket VIP',
                'variant' => 'vip',
                'visit_date' => $today->copy()->addDays(2)->format('Y-m-d'),
                'qty' => 1,
                'unit_price' => 50000,
                'total_price' => 50000,
                'payment_method' => 'Kartu Kredit / Debit',
                'status' => 'Dikonfirmasi',
                'used' => false,
            ],
            [
                'code' => 'LW-20261206-008',
                'user_id' => null,
                'ticket_type_id' => $typesBySlug['rombongan']->id,
                'visitor_name' => 'Rina Marlina',
                'ticket_name' => 'Tiket Rombongan',
                'variant' => 'rombongan',
                'visit_date' => $today->copy()->subDays(1)->format('Y-m-d'),
                'qty' => 4,
                'unit_price' => 12000,
                'total_price' => 48000,
                'payment_method' => 'Transfer Bank',
                'status' => 'Dikonfirmasi',
                'used' => true,
                'used_at' => $today->copy()->subDays(1)->setTime(10, 15),
            ],
            [
                'code' => 'LW-20261205-009',
                'user_id' => null,
                'ticket_type_id' => $typesBySlug['reguler']->id,
                'visitor_name' => 'Dewi Lestari',
                'ticket_name' => 'Tiket Reguler',
                'variant' => 'reguler',
                'visit_date' => $today->copy()->subDays(3)->format('Y-m-d'),
                'qty' => 2,
                'unit_price' => 20000,
                'total_price' => 40000,
                'payment_method' => 'E-Wallet',
                'status' => 'Menunggu',
                'used' => false,
            ],
        ];

        foreach ($bookings as $bookingData) {
            Booking::updateOrCreate(
                ['code' => $bookingData['code']],
                $bookingData
            );
        }

        Announcement::updateOrCreate(
            ['title' => 'Sedang Ada Perbaikan'],
            [
                'category' => 'Perbaikan',
                'body' => 'Sebagian area Gedung B ditutup sementara untuk perbaikan atap. Jadwal operasional museum dapat berubah sewaktu-waktu, pastikan informasi terbaru sebelum memesan.',
                'start_date' => null,
                'end_date' => null,
                'active' => true,
            ]
        );

        Announcement::updateOrCreate(
            ['title' => 'Jadwal operasional berubah'],
            [
                'category' => 'Perubahan Jadwal',
                'body' => 'Jadwal museum dapat berubah sewaktu-waktu. Periksa informasi terbaru sebelum memesan.',
                'start_date' => null,
                'end_date' => null,
                'active' => true,
            ]
        );
    }
}
