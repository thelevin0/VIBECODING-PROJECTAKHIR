<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ServiceUnit;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\TicketAuditService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TicketSeeder extends Seeder
{
    /**
     * Sepuluh laporan contoh: campuran complaint, help_request, dan suggestion.
     */
    public function run(): void
    {
        $reporter = User::where('email', 'user@example.com')->firstOrFail();
        $staff = User::where('email', 'petugas@example.com')->firstOrFail();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $unit = fn (string $name): int => ServiceUnit::where('name', $name)->firstOrFail()->id;
        $category = fn (string $name): int => Category::where('name', $name)->firstOrFail()->id;

        $tickets = [
            [
                'date' => '2026-09-12',
                'type' => 'complaint',
                'unit' => 'Akademik',
                'category' => 'KRS & Registrasi',
                'title' => 'Pengisian KRS gagal disimpan',
                'description' => 'Saya mencoba mengisi KRS semester ganjil tetapi tombol simpan tidak merespons. Sudah dicoba di dua browser berbeda.',
                'priority' => 'high',
                'status' => 'resolved',
                'anonymous' => false,
                'official_response' => 'Tim Akademik telah memperbaiki sinkronisasi data KRS. Silakan coba mengisi kembali KRS Anda.',
                'rating' => 5,
                'feedback' => 'Respons cepat dan solusinya jelas. Terima kasih.',
                'assigned' => true,
                'internal_note' => 'Sudah koordinasi dengan admin SIAKAD, perbaikan diterapkan pukul 15.00.',
            ],
            [
                'date' => '2026-09-25',
                'type' => 'help_request',
                'unit' => 'Perpustakaan',
                'category' => 'Peminjaman Buku',
                'title' => 'Tidak bisa memperpanjang pinjaman buku',
                'description' => 'Tombol perpanjangan tidak muncul di portal perpustakaan padahal buku belum jatuh tempo.',
                'priority' => 'medium',
                'status' => 'closed',
                'anonymous' => false,
                'official_response' => 'Masa pinjaman telah diperpanjang 7 hari melalui sistem. Silakan cek kembali portal perpustakaan.',
                'rating' => 4,
                'feedback' => 'Sudah terbantu, terima kasih.',
                'assigned' => false,
            ],
            [
                'date' => '2026-10-03',
                'type' => 'help_request',
                'unit' => 'Sistem Informasi / IT',
                'category' => 'Kerusakan IT & Jaringan',
                'title' => 'Wi-Fi kampus putus di Gedung B',
                'description' => 'Jaringan Wi-Fi di Gedung B lantai 2 tidak bisa diakses sejak pagi. SSID terlihat tetapi tidak ada koneksi internet.',
                'priority' => 'urgent',
                'status' => 'in_progress',
                'anonymous' => false,
                'assigned' => true,
                'internal_note' => 'Vendor jaringan sudah dijadwalkan datang tanggal 5 Oktober untuk pemeriksaan access point.',
            ],
            [
                'date' => '2026-10-11',
                'type' => 'complaint',
                'unit' => 'Keuangan',
                'category' => 'Pembayaran',
                'title' => 'Pembayaran UKT belum terkonfirmasi',
                'description' => 'Bukti pembayaran UKT sudah diunggah lima hari lalu tetapi status tagihan masih belum lunas.',
                'priority' => 'high',
                'status' => 'resolved',
                'anonymous' => false,
                'official_response' => 'Konfirmasi pembayaran telah diproses manual dan status tagihan kini sudah lunas.',
                'rating' => 3,
                'feedback' => 'Cukup lama, tetapi akhirnya selesai.',
                'assigned' => true,
            ],
            [
                'date' => '2026-10-20',
                'type' => 'suggestion',
                'unit' => 'Kemahasiswaan',
                'category' => 'Lainnya',
                'title' => 'Usulan jam layanan beasiswa diperpanjang',
                'description' => 'Mengusulkan jam layanan beasiswa diperpanjang sampai pukul 16.00 agar mahasiswa yang kuliah sore tetap bisa mengurus.',
                'priority' => 'low',
                'status' => 'rejected',
                'anonymous' => false,
                'rejection_reason' => 'Usulan akan dibahas pada rapat unit berikutnya; untuk sementara jam layanan belum dapat diubah.',
                'assigned' => false,
            ],
            [
                'date' => '2026-11-02',
                'type' => 'complaint',
                'unit' => 'Gedung & Fasilitas',
                'category' => 'Kerusakan Gedung & Fasilitas',
                'title' => 'Proyektor kelas 302 tidak menyala',
                'description' => 'Proyektor di kelas 302 tidak menyala saat digunakan untuk perkuliahan pagi ini.',
                'priority' => 'medium',
                'status' => 'open',
                'anonymous' => false,
                'assigned' => false,
            ],
            [
                'date' => '2026-11-06',
                'type' => 'help_request',
                'unit' => 'Sistem Informasi / IT',
                'category' => 'Kendala Login',
                'title' => 'Akun email kampus tidak bisa login',
                'description' => 'Password email kampus sudah benar tetapi tetap ditolak. Perlu bantuan reset akun.',
                'priority' => 'high',
                'status' => 'in_progress',
                'anonymous' => false,
                'assigned' => true,
                'internal_note' => 'Tautan reset password sudah dikirim, menunggu konfirmasi dari pelapor.',
            ],
            [
                'date' => '2026-11-10',
                'type' => 'suggestion',
                'unit' => 'Akademik',
                'category' => 'Lainnya',
                'title' => 'Saran penambahan jadwal konsultasi dosen',
                'description' => 'Usulan agar tersedia jadwal konsultasi dosen wali di luar jam kuliah, misalnya sore hari.',
                'priority' => 'medium',
                'status' => 'resolved',
                'anonymous' => false,
                'official_response' => 'Jadwal konsultasi dosen wali ditambahkan setiap Rabu pukul 13.00-15.00 mulai semester ini.',
                'rating' => 5,
                'feedback' => 'Usulan diterima dengan cepat, sangat membantu.',
                'assigned' => true,
            ],
            [
                'date' => '2026-11-14',
                'type' => 'complaint',
                'unit' => 'Sistem Informasi / IT',
                'category' => 'Kendala Login',
                'title' => 'SIAKAD error saat membuka KHS',
                'description' => 'Halaman KHS menampilkan pesan error 500 ketika dibuka melalui browser HP.',
                'priority' => 'high',
                'status' => 'open',
                'anonymous' => true,
                'reporter_name' => 'Mahasiswa Anonim',
                'assigned' => false,
            ],
            [
                'date' => '2026-11-18',
                'type' => 'help_request',
                'unit' => 'Lainnya',
                'category' => 'Lainnya',
                'title' => 'Permintaan surat keterangan aktif kuliah',
                'description' => 'Saya memerlukan surat keterangan aktif kuliah untuk keperluan administrasi beasiswa.',
                'priority' => 'low',
                'status' => 'open',
                'anonymous' => true,
                'reporter_email' => 'anonim@example.com',
                'assigned' => false,
            ],
        ];

        foreach ($tickets as $index => $data) {
            $createdAt = Carbon::parse($data['date'].' 09:00:00');
            $isHandled = in_array($data['status'], ['in_progress', 'resolved', 'closed'], true);
            $isResolved = in_array($data['status'], ['resolved', 'closed'], true);

            $ticket = Ticket::create([
                'ticket_number' => sprintf('HD-%s-%04d', str_replace('-', '', $data['date']), $index + 1),
                'tracking_code' => Str::upper(Str::random(8)),
                'type' => $data['type'],
                'user_id' => $data['anonymous'] ? null : $reporter->id,
                'is_anonymous' => $data['anonymous'],
                'reporter_name' => $data['reporter_name'] ?? null,
                'reporter_email' => $data['reporter_email'] ?? null,
                'service_unit_id' => $unit($data['unit']),
                'category_id' => $category($data['category']),
                'assigned_to' => ! empty($data['assigned']) ? $staff->id : null,
                'title' => $data['title'],
                'description' => $data['description'],
                'incident_date' => $data['date'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'official_response' => $data['official_response'] ?? null,
                'responded_at' => ($isHandled || $data['status'] === 'rejected')
                    ? $createdAt->copy()->addDay()
                    : null,
                'rating' => $data['rating'] ?? null,
                'feedback' => $data['feedback'] ?? null,
                'resolved_at' => $isResolved ? $createdAt->copy()->addDays(2) : null,
                // Batas waktu mengikuti aturan SLA yang sama dengan tiket baru.
                'due_at' => $createdAt->copy()->addHours((int) config('sla.hours.'.$data['priority'], 24)),
            ]);

            $ticket->created_at = $createdAt;
            $ticket->updated_at = $createdAt;
            $ticket->save();

            $this->addHistory($ticket, null, 'open', 'Laporan dibuat oleh pelapor.', null, $createdAt);

            if ($isHandled) {
                $this->addHistory(
                    $ticket,
                    'open',
                    'in_progress',
                    'Laporan sedang ditangani oleh petugas.',
                    $staff->id,
                    $createdAt->copy()->addHours(6)
                );
            }

            if ($isResolved) {
                $this->addHistory(
                    $ticket,
                    'in_progress',
                    'resolved',
                    $data['official_response'],
                    $staff->id,
                    $createdAt->copy()->addDays(2)
                );
            }

            if ($data['status'] === 'closed') {
                $this->addHistory(
                    $ticket,
                    'resolved',
                    'closed',
                    'Laporan ditutup setelah tanggapan resmi diberikan.',
                    $admin->id,
                    $createdAt->copy()->addDays(3)
                );
            }

            if ($data['status'] === 'rejected') {
                $this->addHistory(
                    $ticket,
                    'open',
                    'rejected',
                    $data['rejection_reason'],
                    $admin->id,
                    $createdAt->copy()->addDay()
                );
            }

            if (! $data['anonymous'] && $isHandled) {
                $this->addComment(
                    $ticket,
                    $reporter->id,
                    'Terima kasih atas tindak lanjutnya.',
                    false,
                    $createdAt->copy()->addDay()
                );
            }

            if (! empty($data['internal_note'])) {
                $this->addComment(
                    $ticket,
                    $staff->id,
                    $data['internal_note'],
                    true,
                    $createdAt->copy()->addHours(8)
                );
            }
        }
    }

    private function addHistory(
        Ticket $ticket,
        ?string $from,
        string $to,
        string $note,
        ?int $userId,
        Carbon $at
    ): void {
        // Audit append-only: data contoh tetap ditulis lewat service yang sama.
        app(TicketAuditService::class)->record(
            ticket: $ticket,
            action: TicketHistory::ACTION_STATUS_CHANGED,
            fromStatus: $from,
            toStatus: $to,
            note: $note,
            actor: $userId ? User::find($userId) : null,
            at: $at,
        );
    }

    private function addComment(Ticket $ticket, int $userId, string $body, bool $internal, Carbon $at): void
    {
        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $userId,
            'body' => $body,
            'is_internal' => $internal,
        ]);

        $comment->created_at = $at;
        $comment->updated_at = $at;
        $comment->save();
    }
}
