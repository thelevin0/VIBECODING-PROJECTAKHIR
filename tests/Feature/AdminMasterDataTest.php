<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Faq;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'service_unit_id' => ServiceUnit::create(['name' => 'Akademik'])->id,
        ]);
    }

    public function test_public_faq_only_shows_published_entries(): void
    {
        $unit = ServiceUnit::firstOrFail();
        Faq::create([
            'question' => 'FAQ_PUBLIK',
            'answer' => 'Jawaban yang dipublikasikan.',
            'service_unit_id' => $unit->id,
            'is_published' => true,
        ]);
        Faq::create([
            'question' => 'FAQ_DRAFT_RAHASIA',
            'answer' => 'Jawaban draft.',
            'is_published' => false,
        ]);

        $this->get(route('faq.index'))
            ->assertOk()
            ->assertSee('FAQ_PUBLIK')
            ->assertDontSee('FAQ_DRAFT_RAHASIA');

        $this->get(route('faq.index', ['service_unit_id' => 99999]))
            ->assertDontSee('FAQ_PUBLIK');
    }

    public function test_only_admin_can_open_master_data_pages(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $routes = [
            'admin.service-units.index',
            'admin.categories.index',
            'admin.faqs.index',
            'admin.users.index',
        ];

        foreach ($routes as $route) {
            $this->actingAs($this->staff)->get(route($route))->assertForbidden();
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
    }

    public function test_service_unit_crud_and_delete_guard(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.service-units.store'), [
                'name' => 'Perpustakaan',
                'description' => 'Layanan peminjaman buku.',
            ])
            ->assertRedirect(route('admin.service-units.index'));

        $unit = ServiceUnit::where('name', 'Perpustakaan')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.service-units.update', $unit), [
                'name' => 'Perpustakaan Pusat',
                'description' => 'Deskripsi baru.',
            ])
            ->assertRedirect(route('admin.service-units.index'));

        $this->assertSame('Perpustakaan Pusat', $unit->fresh()->name);

        // Menyimpan nama yang tidak diubah harus tetap lolos.
        $this->actingAs($this->admin)
            ->put(route('admin.service-units.update', $unit), ['name' => 'Perpustakaan Pusat'])
            ->assertRedirect(route('admin.service-units.index'));

        // Duplikat nama ditolak.
        $this->actingAs($this->admin)
            ->post(route('admin.service-units.store'), ['name' => 'Perpustakaan Pusat'])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->admin)
            ->delete(route('admin.service-units.destroy', $unit))
            ->assertRedirect(route('admin.service-units.index'));

        $this->assertDatabaseMissing('service_units', ['id' => $unit->id]);
    }

    public function test_unit_used_by_ticket_or_staff_cannot_be_deleted(): void
    {
        $unitWithTicket = ServiceUnit::create(['name' => 'Keuangan']);
        $this->makeTicket(['service_unit_id' => $unitWithTicket->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.service-units.destroy', $unitWithTicket))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('service_units', ['id' => $unitWithTicket->id]);

        $unitWithStaff = ServiceUnit::create(['name' => 'Fasilitas']);
        User::factory()->create(['role' => 'staff', 'service_unit_id' => $unitWithStaff->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.service-units.destroy', $unitWithStaff))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('service_units', ['id' => $unitWithStaff->id]);
    }

    public function test_category_crud_and_delete_guard(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['name' => 'KRS'])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'KRS')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['name' => 'KRS & Registrasi'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('KRS & Registrasi', $category->fresh()->name);

        $this->makeTicket(['category_id' => $category->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $empty = Category::create(['name' => 'Belum Dipakai']);
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $empty))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }

    public function test_admin_can_manage_faq_publication(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.faqs.store'), [
                'question' => 'Bagaimana cara melacak laporan?',
                'answer' => 'Gunakan nomor tiket dan kode lacak pada halaman lacak.',
                'is_published' => '0',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $faq = Faq::firstOrFail();
        $this->assertFalse($faq->is_published);
        $this->get(route('faq.index'))->assertDontSee('Bagaimana cara melacak laporan?');

        $this->actingAs($this->admin)
            ->put(route('admin.faqs.update', $faq), [
                'question' => 'Bagaimana cara melacak laporan?',
                'answer' => 'Gunakan nomor tiket dan kode lacak pada halaman lacak.',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertTrue($faq->fresh()->is_published);
        $this->get(route('faq.index'))->assertSee('Bagaimana cara melacak laporan?');

        $this->actingAs($this->admin)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_admin_can_manage_users_roles_and_units(): void
    {
        $unit = ServiceUnit::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Petugas Baru',
                'email' => 'petugas-baru@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'role' => 'staff',
                'service_unit_id' => $unit->id,
            ])
            ->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'petugas-baru@example.com')->firstOrFail();
        $this->assertTrue($created->isStaff());
        $this->assertSame($unit->id, $created->service_unit_id);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        // Staff tanpa unit ditolak.
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Petugas Tanpa Unit',
                'email' => 'tanpa-unit@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'role' => 'staff',
            ])
            ->assertSessionHasErrors('service_unit_id');

        // Email duplikat ditolak.
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Duplikat',
                'email' => 'petugas-baru@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'role' => 'user',
            ])
            ->assertSessionHasErrors('email');

        // Update peran ke user menghapus unit, password dikosongkan tetap lama.
        $oldPassword = $created->password;
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $created), [
                'name' => 'Petugas Baru',
                'email' => 'petugas-baru@example.com',
                'password' => '',
                'role' => 'user',
            ])
            ->assertRedirect(route('admin.users.index'));

        $created->refresh();
        $this->assertSame('user', $created->role);
        $this->assertNull($created->service_unit_id);
        $this->assertSame($oldPassword, $created->password);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'ticket_number' => 'HD-20261119-'.Str::upper(Str::random(5)),
            'tracking_code' => Str::upper(Str::random(8)),
            'type' => 'complaint',
            'service_unit_id' => ServiceUnit::firstOrFail()->id,
            'title' => 'Laporan penguji delete guard',
            'description' => 'Deskripsi laporan penguji delete guard.',
        ], $overrides));
    }
}
