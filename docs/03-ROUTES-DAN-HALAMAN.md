# Routes & Halaman

## Publik (tanpa login)
- GET  /                    → landing page + tombol "Buat Pengaduan" & "Lacak Pengaduan"
- GET  /faq                 → daftar FAQ
- GET  /track               → form lacak (nomor tiket + kode lacak)
- POST /track               → tampil status, tanggapan resmi, timeline (tanpa catatan internal)
- GET  /report/anonymous    → form pengaduan anonim
- POST /report/anonymous    → simpan; tampilkan nomor tiket + kode lacak SATU KALI
- /login, /register         → Breeze

## User (auth)
- GET  /dashboard                 → ringkasan laporan saya
- GET  /tickets                   → daftar laporan saya (filter jenis/status)
- GET  /tickets/create            → form laporan (jenis, unit, kategori, dst.)
- POST /tickets                   → simpan
- GET  /tickets/{ticket}          → detail + tanggapan resmi + timeline + komentar
- POST /tickets/{ticket}/comments → balas
- POST /tickets/{ticket}/rate     → beri rating

## Staff/Admin (prefix /admin, middleware role)
- GET   /admin/sla                       → pemantauan SLA (terlambat / akan jatuh tempo; staff: unitnya)
- GET   /admin/tickets                   → daftar (staff: unitnya; admin: semua) + filter
- PATCH /admin/tickets/{ticket}/status   → ubah status (resolved wajib official_response, rejected wajib alasan)
- PATCH /admin/tickets/{ticket}/assign   → tugaskan petugas (admin)
- PATCH /admin/tickets/{ticket}/move     → pindahkan ke unit lain (admin)
- CRUD  /admin/service-units, /admin/categories, /admin/faqs, /admin/users (admin)
- GET   /admin/reports                   → rekap per unit/jenis/bulan, rata-rata waktu selesai & rating

## Struktur Folder yang Diharapkan
app/Models/{Ticket,ServiceUnit,Category,TicketComment,TicketAttachment,TicketHistory,Faq}.php
app/Http/Controllers/{TicketController,CommentController,FaqController,TrackController,AnonymousReportController}.php
app/Http/Controllers/Admin/{TicketController,SlaController,ServiceUnitController,CategoryController,FaqController,UserController,ReportController}.php
app/Http/Middleware/RoleMiddleware.php
app/Policies/TicketPolicy.php
app/Services/{TicketNumberGenerator,TicketCreationService,TicketStatusTransitionService,TicketManagementService,TicketAuditService,SlaService}.php
config/sla.php
resources/views/{layouts,tickets,track,admin,faq}/
