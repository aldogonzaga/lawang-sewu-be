<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_catalog_and_announcements_endpoints_return_seeded_data(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->getJson('/api/ticket-types')
            ->assertOk()
            ->assertJsonStructure([
                'ticketTypes' => [
                    ['id', 'name', 'price', 'active'],
                ],
            ]);

        $this->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonStructure([
                'announcements' => [
                    ['id', 'category', 'title', 'body', 'active'],
                ],
            ]);
    }

    public function test_visitor_can_register_login_book_ticket_and_view_history(): void
    {
        $regRes = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ])->assertCreated();

        $token = $regRes->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'budi@example.com');

        $bookingRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/bookings', [
                'ticketType' => 'vip',
                'date' => now()->addDays(3)->format('Y-m-d'),
                'qty' => 2,
                'paymentMethod' => 'E-Wallet',
                'simulateOutcome' => 'success',
            ])
            ->assertCreated();

        $code = $bookingRes->json('booking.code');
        $this->assertStringStartsWith('LW-', $code);
        $this->assertSame(100000, $bookingRes->json('booking.price'));
        $this->assertSame('Unused', $bookingRes->json('booking.status'));

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'bookings')
            ->assertJsonPath('bookings.0.code', $code);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_admin_can_manage_tickets_scan_qr_and_manage_announcements(): void
    {
        // Visitor cannot log in as admin
        $this->postJson('/api/admin/login', [
            'identifier' => 'pengunjung',
            'password' => 'pengunjung123',
        ])->assertForbidden();

        // Admin login
        $loginRes = $this->postJson('/api/admin/login', [
            'identifier' => 'admin',
            'password' => 'admin123',
        ])->assertOk();

        $adminToken = $loginRes->json('token');

        // Visitor creates a booking
        $visitorLogin = $this->postJson('/api/auth/login', [
            'identifier' => 'pengunjung',
            'password' => 'pengunjung123',
        ])->assertOk();
        $visitorToken = $visitorLogin->json('token');

        $created = $this->withHeader('Authorization', "Bearer {$visitorToken}")
            ->postJson('/api/bookings', [
                'ticketType' => 'reguler',
                'date' => now()->format('Y-m-d'),
                'qty' => 1,
                'paymentMethod' => 'E-Wallet',
            ])->assertCreated();

        $bookingCode = $created->json('booking.code');

        // Admin dashboard
        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->getJson('/api/admin/dashboard?range=7')
            ->assertOk()
            ->assertJsonStructure(['stats', 'trend', 'statusBreakdown']);

        // Admin scans visitor booking
        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson('/api/admin/scan', ['code' => $bookingCode])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('booking.used', true);

        // Scanning again fails
        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson('/api/admin/scan', ['code' => $bookingCode])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // Visitor now sees the booking as Used & locked
        $this->withHeader('Authorization', "Bearer {$visitorToken}")
            ->getJson("/api/bookings/{$bookingCode}")
            ->assertOk()
            ->assertJsonPath('booking.status', 'Used')
            ->assertJsonPath('booking.locked', true);

        // Admin creates a ticket type and it appears in public catalog
        $newType = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson('/api/admin/ticket-types', [
                'name' => 'Tiket Malam',
                'desc' => 'Tur malam museum.',
                'price' => 35000,
                'active' => true,
            ])->assertCreated();

        $typeId = $newType->json('ticketType.dbId');
        $this->getJson('/api/ticket-types')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Tiket Malam', 'price' => 35000]);

        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->deleteJson("/api/admin/ticket-types/{$typeId}")
            ->assertOk();

        // Admin creates and deletes an announcement
        $ann = $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson('/api/admin/announcements', [
                'category' => 'Pengumuman',
                'title' => 'Jam Buka Khusus',
                'body' => 'Buka hingga pukul 17.00 WIB.',
                'active' => true,
            ])->assertCreated();

        $annId = $ann->json('announcement.id');
        $this->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Jam Buka Khusus']);

        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->deleteJson("/api/admin/announcements/{$annId}")
            ->assertOk();
    }
}
