import { usePage } from '@inertiajs/react';

export type Locale = 'id' | 'en';

const id = {
    // Navigation
    'nav.home': 'Beranda',
    'nav.explore': 'Jelajah',
    'nav.explore.tourism': 'Wisata',
    'nav.explore.village': 'Karya Desa',
    'nav.destinations': 'Destinasi',
    'nav.activities': 'Pengalaman Wisata',
    'nav.products': 'Produk UMKM',
    'nav.stories': 'Cerita Desa',
    'nav.services': 'Layanan',
    'nav.services.booking': 'Pemesanan',
    'nav.facilities': 'Sewa Fasilitas',
    'nav.events': 'Event & Kegiatan',
    'nav.info': 'Informasi',
    'nav.info.visit': 'Kunjungan',
    'nav.info.contact': 'Kontak',
    'nav.visitInfo': 'Informasi Kunjungan',
    'nav.faq': 'Tanya Jawab',
    'nav.contact': 'Hubungi Kami',

    // Header
    'header.book': 'Pesan Sekarang',
    'header.language': 'Bahasa',
    'header.menuOpen': 'Buka menu',
    'header.menuClose': 'Tutup menu',

    // Footer
    'footer.about':
        'Sistem Informasi Wisata Pasirnanjung. Informasi destinasi, pemesanan fasilitas, dan pendaftaran acara Desa Wisata Pasirnanjung Geulis.',
    'footer.explore': 'Jelajah Desa',
    'footer.services': 'Layanan & Informasi',
    'footer.contact': 'Kontak',
    'footer.phone': 'Telepon',
    'footer.noContact': 'Informasi kontak akan segera tersedia.',
    'footer.rights': 'Seluruh hak cipta dilindungi.',
    'footer.credit':
        'Pengembangan dan pengelolaan website ini merupakan kerja sama BUMDes dan Mahasiswa Politeknik STIA LAN Bandung Angkatan 2024.',

    // Landing: meta and hero
    'meta.description':
        'Desa Wisata Pasirnanjung Geulis: jelajahi destinasi alam dan budaya, ikuti kegiatan bersama warga, sewa fasilitas desa, dan daftar acara secara online.',
    'hero.badge': 'Wisata Desa Pasirnanjung',
    'hero.description':
        'Menyatu dengan alam, budaya, dan warga desa. Jelajahi destinasi, ikuti kegiatan bersama masyarakat, dan sewa fasilitas desa untuk acaramu.',
    'hero.explore': 'Jelajahi Destinasi',
    'hero.rent': 'Sewa Fasilitas',
    'hero.video': 'Tonton Video',
    'hero.scroll': 'Gulir ke bawah',

    // Landing: about
    'about.eyebrow': 'Tentang Desa',
    'about.title': 'Mengenal Desa Wisata Pasirnanjung Geulis',
    'about.p1':
        'Desa Wisata Pasirnanjung Geulis merupakan destinasi wisata berbasis alam dan agrowisata yang terletak di Kecamatan Cimanggung, Kabupaten Sumedang, Jawa Barat. Dikelilingi suasana alam yang asri, Pasirnanjung Geulis menawarkan pengalaman berwisata yang tidak hanya menghadirkan keindahan alam, tetapi juga mengajak pengunjung mengenal kekayaan budaya dan kehidupan masyarakat pedesaan.',
    'about.p2':
        'Melalui perpaduan potensi alam, budaya tradisional, dan pemberdayaan masyarakat, Pasirnanjung Geulis terus berkembang menjadi ruang wisata yang menghadirkan pengalaman bermakna sekaligus memberikan manfaat bagi masyarakat lokal.',
    'about.point1': 'Pesan tanpa perlu membuat akun',
    'about.point2': 'Dikonfirmasi langsung oleh pengelola desa',
    'about.point3': 'Pembayaran lewat transfer atau QRIS',
    'about.imageAlt': 'Suasana Desa Wisata Pasirnanjung Geulis',

    // Landing: sections
    'destinations.eyebrow': 'Destinasi Wisata',
    'destinations.title': 'Jelajahi Pesona Alam & Warisan Pasirnanjung',
    'destinations.description':
        'Dari pemandangan alam hingga ruang budaya warga, temukan tempat-tempat yang paling berkesan di desa.',
    'activities.eyebrow': 'Pengalaman Wisata',
    'activities.title': 'Temukan Pengalamanmu di Desa',
    'activities.description':
        'Kegiatan seru bersama warga yang bisa kamu ikuti selama berkunjung.',
    'activities.needsReservation': 'Perlu reservasi',
    'activities.noReservation': 'Tanpa reservasi',
    'activities.ask': 'Tanya pengelola',
    'activities.askMessage': 'Halo, saya ingin bertanya tentang {name}.',
    'facilities.eyebrow': 'Layanan Desa',
    'facilities.back': 'Semua fasilitas',
    'facilities.title': 'Sewa Fasilitas Desa Wisata',
    'facilities.description':
        'Gunakan fasilitas desa untuk pertemuan, acara keluarga, atau kegiatan kelompokmu. Pilih tanggal, kirim pesanan, dan pengelola akan mengonfirmasinya setelah bukti pembayaran diverifikasi.',
    'facilities.from': 'mulai {price} / hari',
    'facilities.cta': 'Pesan Fasilitas',
    'products.eyebrow': 'Karya Warga Desa',
    'products.title': 'Produk Pilihan Desa',
    'products.description':
        'Oleh-oleh dan karya UMKM warga. Hubungi pembuatnya langsung untuk memesan.',
    'products.contact': 'Pesan via WhatsApp',
    'products.message':
        'Halo, saya ingin memesan {name}. Apakah produk ini masih tersedia?',
    'posters.eyebrow': 'Informasi Terbaru',
    'posters.title': 'Poster & Pengumuman',
    'posters.prev': 'Poster sebelumnya',
    'posters.next': 'Poster berikutnya',
    'events.eyebrow': 'Agenda Desa',
    'events.title': 'Event & Kegiatan Mendatang',
    'events.all': 'Lihat semua acara →',
    'events.free': 'Gratis',
    'events.register': 'Daftar',
    'stories.eyebrow': 'Kabar Desa',
    'stories.title': 'Cerita dari Pasirnanjung',
    'stories.description': 'Kabar, budaya, dan kisah warga desa wisata.',
    'stories.culture': 'Budaya',
    'stories.village_potential': 'Potensi Desa',
    'stories.community': 'Masyarakat',
    'visit.eyebrow': 'Informasi Kunjungan',
    'visit.title': 'Informasi Kunjungan & Tanya Jawab',
    'visit.map': 'Buka di Peta',
    'visit.mapTitle': 'Peta lokasi Desa Wisata Pasirnanjung Geulis',
    'visit.whatsapp': 'Hubungi WhatsApp',
    'testimonials.eyebrow': 'Kata pengunjung',
    'testimonials.title': 'Cerita dari para tamu',
    'testimonials.rating': '{rating} dari 5 bintang',
    'testimonials.more': 'Baca ulasan lainnya di Google Maps',
    'cta.title': 'Ayo Berkunjung ke Pasirnanjung',
    'cta.description':
        'Rencanakan kunjunganmu, pesan fasilitas, atau tanyakan langsung kepada pengelola desa.',
    'cta.contact': 'Hubungi Kami',

    // Navigation (pages)
    'nav.gallery': 'Galeri',
    'nav.about': 'Profil Desa',

    // Gallery
    'gallery.eyebrow': 'Galeri Desa',
    'gallery.title': 'Potret Alam, Budaya, dan Warga',
    'gallery.description':
        'Foto dan video kegiatan, alam, dan keseharian di Desa Wisata Pasirnanjung Geulis.',
    'gallery.all': 'Semua',
    'gallery.source.gallery': 'Galeri',
    'gallery.source.destination': 'Destinasi',
    'gallery.source.activity': 'Aktivitas',
    'gallery.source.facility': 'Fasilitas',
    'gallery.source.event': 'Event',
    'gallery.source.poster': 'Poster',
    'gallery.source.product': 'UMKM',
    'gallery.filter': 'Saring berdasarkan kategori',
    'gallery.empty': 'Galeri akan segera diisi.',
    'gallery.open': 'Buka {title}',
    'gallery.untitled': 'Foto galeri',
    'gallery.video': 'Video',
    'gallery.close': 'Tutup',
    'gallery.prev': 'Sebelumnya',
    'gallery.next': 'Berikutnya',

    // Destination pages
    'destinations.indexTitle': 'Destinasi & UMKM',
    'destinations.indexDescription':
        'Temukan tempat, kegiatan, dan karya UMKM warga yang bisa kamu nikmati selama berkunjung ke Pasirnanjung Geulis.',
    'destinations.empty': 'Destinasi akan segera tersedia.',
    'destinations.viewAll': 'Lihat semua destinasi →',
    'destinations.back': 'Semua destinasi',
    'destinations.about': 'Tentang tempat ini',
    'destinations.address': 'Alamat',
    'destinations.openingHours': 'Jam buka',
    'destinations.facilities': 'Fasilitas',
    'destinations.rules': 'Tata tertib',
    'destinations.openMap': 'Buka di peta',
    'destinations.watchVideo': 'Tonton video',
    'destinations.related': 'Destinasi lainnya',
    'destinations.photo': 'Foto {name}',
    'destinations.type.destination': 'Destinasi',
    'destinations.type.activity': 'Pengalaman',

    // Village profile
    'village.eyebrow': 'Profil Desa',
    'village.title': 'Mengenal Pasirnanjung Geulis Lebih Dekat',
    'village.description':
        'Cerita, nilai, dan orang-orang di balik desa wisata kami.',
    'village.story': 'Cerita Desa',
    'village.vision': 'Visi & Misi',
    'village.team': 'Pengelola & Tim',
    'village.teamDescription':
        'Warga yang mengelola desa wisata dan menyambut kedatanganmu.',

    // Contact page
    'contact.eyebrow': 'Hubungi Kami',
    'contact.title': 'Ada Pertanyaan? Tulis kepada Kami',
    'contact.description':
        'Tanyakan soal kunjungan, rombongan, atau kerja sama. Pengelola akan membalas secepatnya.',
    'contact.name': 'Nama',
    'contact.phone': 'Nomor WhatsApp',
    'contact.email': 'Email',
    'contact.subject': 'Subjek',
    'contact.message': 'Pesan',
    'contact.optional': '(opsional)',
    'contact.hint': 'Isi nomor WhatsApp atau email agar kami bisa membalas.',
    'contact.send': 'Kirim Pesan',
    'contact.sending': 'Mengirim…',
    'contact.sentTitle': 'Pesan terkirim',
    'contact.sentDescription':
        'Terima kasih! Pengelola desa akan menghubungimu secepatnya.',
    'contact.sendAnother': 'Kirim pesan lain',
    'contact.home': 'Kembali ke beranda',
    'contact.direct': 'Hubungi langsung',

    'facilities.capacity': 'Kapasitas {count} orang',
    'facilities.priceFrom': 'Mulai dari',
    'facilities.perDay': '/ hari',
    'facilities.perHours': '/ {hours} jam',
    'facilities.perPerson': '/ orang',
    'facilities.contactAdmin': 'Hubungi admin',
    'facilities.contactTitle': 'Pemesanan via WhatsApp',
    'facilities.contactText':
        'Fasilitas ini dipesan langsung melalui admin. Hubungi kami untuk menanyakan ketersediaan dan harga.',
    'facilities.contactCta': 'Pesan via WhatsApp',
    'facilities.step1': 'Pilih fasilitas & tanggal',
    'facilities.step2': 'Transfer atau bayar via QRIS',
    'facilities.step3': 'Dikonfirmasi pengelola',
    'facilities.all': 'Lihat Semua Fasilitas',
    'facilities.none': 'Belum ada fasilitas yang tersedia.',
    'units.tabFacilities': 'Fasilitas Sewa',
    'units.tabUnits': 'Unit Usaha',
    'units.eyebrow': 'Unit Usaha',
    'units.title': 'Fasilitas Penunjang Desa Wisata',
    'units.description':
        'Fasilitas penunjang yang bisa dinikmati pengunjung dan tidak disewakan, seperti taman bermain anak, mushola, dan toilet.',
    'units.emptyTitle': 'Unit usaha segera hadir',
    'units.emptyText':
        'Pengelola sedang menyiapkan daftar unit usaha. Silakan cek kembali nanti.',
    'units.photos': '{count} foto',
    'visit.moreQuestions': 'Belum menemukan jawabannya?',
    'booking.formTitle': 'Reservasi',
    'booking.unavailableTitle': 'Tanggal yang sudah terisi',
    'booking.unavailableNote':
        'Tanggal awal adalah check-in dan tanggal akhir adalah check-out. Kamu bisa check-in di hari check-out tamu lain.',
    'booking.checkIn': 'Check-in',
    'booking.checkOut': 'Check-out',
    'booking.guests': 'Jumlah tamu',
    'booking.name': 'Nama',
    'booking.phone': 'No. WhatsApp aktif',
    'booking.phoneHint': 'Format 08xxxxxxxxxx, tanpa spasi atau tanda hubung.',
    'booking.email': 'Email (opsional)',
    'booking.notes': 'Catatan (opsional)',
    'booking.submit': 'Pesan Sekarang',
    'booking.afterSubmit':
        'Tanpa perlu akun. Booking terkonfirmasi setelah bukti transfer DP diverifikasi pengelola.',
    'booking.rules': 'Tata tertib',
    'events.pageDescription':
        'Kegiatan budaya, alam, dan komunitas di Pasirnanjung Geulis. Daftar langsung secara online.',
    'events.none': 'Belum ada acara yang akan datang.',
    'events.perPerson': '{price} / peserta',
    'events.quotaLeft': 'Sisa kuota: {count}',
    'events.full': 'Kuota acara ini sudah penuh.',
    'events.requirements': 'Persyaratan',
    'events.organizer': 'Penyelenggara: {name}',
    'events.formTitle': 'Daftar',
    'events.responsible': 'Nama penanggung jawab',
    'events.participant': 'Peserta {number}',
    'events.addParticipant': 'Tambah peserta',
    'events.removeParticipant': 'Hapus peserta terakhir',
    'events.participantMax': 'Maksimal {count} peserta per pendaftaran.',
    'events.subtotal': 'Perkiraan subtotal: {amount}',
    'events.success': 'Pendaftaran berhasil. Kode pendaftaran kamu:',
    'order.title': 'Pesanan',
    'order.saveLinkTitle': 'Simpan tautan pesanan',
    'order.saveLinkText':
        'Kami tidak mengirim email. Simpan tautan halaman ini untuk memantau status pesananmu.',
    'order.copyLink': 'Salin tautan',
    'order.shareWhatsapp': 'Kirim ke WhatsApp',
    'order.shareText': 'Tautan pesanan {code}:',
    'order.status.pending_payment': 'Menunggu pembayaran',
    'order.status.awaiting_verification': 'Menunggu verifikasi',
    'order.status.paid': 'Dibayar',
    'order.status.confirmed': 'Terkonfirmasi',
    'order.status.rejected': 'Ditolak',
    'order.status.expired': 'Kedaluwarsa',
    'order.status.cancelled': 'Dibatalkan',
    'order.status.refunded': 'Dikembalikan',
    'order.step.pay': 'Bayar',
    'order.step.verify': 'Verifikasi',
    'order.step.done': 'Selesai',
    'order.confirmedNote':
        'Pesananmu sudah terkonfirmasi. Sampai jumpa di Pasirnanjung Geulis!',
    'order.ended.expired':
        'Pesanan ini sudah kedaluwarsa. Silakan buat pesanan baru.',
    'order.ended.cancelled': 'Pesanan ini telah dibatalkan.',
    'order.ended.refunded': 'Pembayaran untuk pesanan ini telah dikembalikan.',
    'order.rejected': 'Pembayaran ditolak: {reason}',
    'order.guests': '{count} tamu',
    'order.subtotal': 'Subtotal',
    'order.uniqueCode': 'Kode unik',
    'order.total': 'Total transfer',
    'order.exactAmount':
        'Transfer sesuai nominal tepat agar mudah diverifikasi.',
    'order.payVia': 'Bayar melalui',
    'order.payBefore': 'Bayar sebelum {time}',
    'order.accountHolder': 'a.n. {name}',
    'order.uploadTitle': 'Unggah bukti transfer',
    'order.proof': 'Bukti transfer (JPG, PNG, PDF, maks. 5 MB)',
    'order.sender': 'Nama pengirim (opsional)',
    'order.sendProof': 'Kirim Bukti',
    'order.verifying':
        'Bukti transfer diterima. Verifikasi paling lambat {hours} jam.',
    'copy.copy': 'Salin',
    'copy.done': 'Tersalin',
    'copy.failed': 'Gagal menyalin',

    'nav.profile': 'Profil Desa',
    'nav.visit': 'Kunjungan',
    'village.sections': 'Bagian halaman',
    'village.location': 'Lokasi',
    'visit.pageTitle': 'Rencanakan Kunjunganmu',
    'visit.pageDescription':
        'Jam buka, cara reservasi, dan ketentuan sebelum kamu datang ke Pasirnanjung Geulis.',
    'visit.hoursLabel': 'Jam operasional',
    'visit.steps': 'Tata Cara Reservasi',
    'visit.step1.title': 'Pilih fasilitas',
    'visit.step1.text': 'Tentukan fasilitas yang ingin kamu gunakan.',
    'visit.step2.title': 'Cek jadwal & isi formulir',
    'visit.step2.text':
        'Lihat tanggal yang masih tersedia di halaman fasilitas, lalu isi formulir pemesanan.',
    'visit.step3.title': 'Bayar & unggah bukti',
    'visit.step3.text':
        'Transfer atau bayar lewat QRIS sesuai nominal, lalu unggah bukti pembayaran.',
    'visit.step4.title': 'Dikonfirmasi pengelola',
    'visit.step4.text':
        'BUMDes memeriksa pembayaranmu dan mengonfirmasi pesanan.',
    'visit.seeFacilities': 'Lihat Fasilitas & Harga',
    'visit.needHelp': 'Masih ada yang ingin ditanyakan?',
    'visit.askMessage':
        'Halo, saya ingin bertanya tentang kunjungan dan reservasi di Desa Wisata Pasirnanjung Geulis.',
    // Destinations & UMKM page
    'umkm.tabDestinations': 'Destinasi',
    'umkm.tabProducts': 'Produk UMKM',
    'umkm.eyebrow': 'Produk UMKM',
    'umkm.title': 'Karya dari Tangan Warga',
    'umkm.description':
        'Aneka produk dan kuliner UMKM dibuat oleh warga desa sendiri. Setiap pembelian ikut mendukung usaha masyarakat.',
    'umkm.viewAll': 'Lihat Semua Produk',
    'umkm.details': 'Lihat detail {name}',
    'umkm.maker': 'Dibuat oleh',
    'umkm.photo': 'Foto {number} {name}',
    'umkm.noDescription':
        'Hubungi pembuatnya untuk informasi lengkap produk ini.',
    'umkm.emptyTitle': 'Produk UMKM segera hadir',
    'umkm.emptyText':
        'Pengelola sedang menyiapkan daftar produk warga. Kunjungi lagi halaman ini dalam waktu dekat.',

    // Down payment (DP) for facility reservations
    'booking.dpIntro':
        'Cukup bayar DP {percent}% dari harga lunas untuk mengamankan tanggalmu. Sisanya dibayar sebelum atau saat kedatangan. Pilih tanggal untuk melihat rinciannya.',
    'booking.date': 'Tanggal sewa',
    'booking.duration': 'Durasi sewa',
    'booking.hours': '{hours} jam',
    'booking.startTime': 'Jam mulai',
    'booking.pickStart': 'Pilih jam mulai',
    'booking.pickDateFirst': 'Pilih tanggal dulu',
    'booking.taken': 'terisi',
    'booking.endsAt': 'Selesai pukul {time} WIB',
    'booking.totalForHours': 'Harga lunas ({hours} jam)',
    'booking.slotsTitle': 'Jam yang sudah terisi',
    'booking.slotsNote':
        'Sewa per {hours} jam dan bisa diperpanjang berurutan. Jam yang terisi tidak bisa dipilih.',
    'booking.slotsNoteSingle': 'Jam yang terisi tidak bisa dipilih.',
    'booking.timeTaken':
        'Jam ini sudah terisi atau bentrok dengan pesanan lain. Silakan pilih jam lain.',
    'booking.tooSoonBlock':
        'Jam mulai ini terlalu dekat untuk membayar DP secara online. Pilih jam lain atau hubungi pengelola.',
    'booking.totalFor': 'Harga lunas ({nights} malam)',
    'booking.dpNow': 'DP {percent}% dibayar sekarang',
    'booking.remainingLater': 'Sisa pelunasan (nanti)',
    'booking.uniqueCodeNote':
        'Kode unik 1–999 rupiah ditambahkan ke transfer DP agar pembayaranmu mudah dikenali.',
    'booking.tooSoon':
        'Tanggal check-in ini terlalu dekat untuk membayar DP secara online. Pilih tanggal lain atau hubungi pengelola.',
    'booking.datesTaken':
        'Tanggal ini sudah terisi. Silakan pilih tanggal lain.',
    'booking.askManager': 'Hubungi pengelola via WhatsApp {phone}',
    'booking.askMessage':
        'Halo, saya ingin memesan {name} untuk tanggal dekat. Apakah masih bisa?',
    'order.status.dp_paid': 'DP lunas, booking terkonfirmasi',
    'order.status.awaiting_settlement_verification':
        'Menunggu verifikasi pelunasan',
    'order.status.paid_in_full': 'Lunas',
    'order.step.payDp': 'Bayar DP',
    'order.step.verifyDp': 'DP diverifikasi',
    'order.step.settle': 'Pelunasan',
    'order.step.paidInFull': 'Lunas',
    'order.ended.rejected':
        'Pesanan ini ditolak. Hubungi pengelola jika menurutmu ada kekeliruan.',
    'order.rejectedSettlement':
        'Bukti pelunasan ditolak: {reason}. Booking-mu tetap berlaku, silakan unggah bukti yang benar.',
    'order.uploadAgainBefore':
        'Silakan unggah bukti yang benar sebelum {time}.',
    'order.verifyingDp':
        'Bukti transfer DP diterima. Verifikasi paling lambat {hours} jam. Setelah itu booking-mu terkonfirmasi.',
    'order.dpPaidNote':
        'DP sudah kami terima, booking-mu terkonfirmasi! Sisa {amount} bisa ditransfer lalu unggah buktinya di bawah, atau dibayar tunai saat kedatangan.',
    'order.verifyingSettlement':
        'Bukti pelunasan diterima. Verifikasi paling lambat {hours} jam.',
    'order.paidInFullNote':
        'Pembayaran sudah lunas. Terima kasih, sampai jumpa di Pasirnanjung Geulis!',
    'order.paidInFullCash':
        'Pembayaran sudah lunas (tunai di lokasi). Terima kasih, sampai jumpa lagi di Pasirnanjung Geulis!',
    'order.settlementClosed':
        'Batas unggah bukti pelunasan sudah lewat (setelah tanggal check-out). Sisa {amount} belum tercatat lunas, silakan hubungi pengelola.',
    'order.contactManagers': 'Hubungi pengelola',
    'order.askManagerMessage':
        'Halo, saya ingin menyelesaikan pembayaran pesanan {code}.',
    'order.dpForfeited':
        'Sesuai ketentuan, DP tidak dapat dikembalikan untuk pembatalan oleh penyewa.',
    'order.fullPrice': 'Harga lunas',
    'order.dpPart': 'DP {percent}%',
    'order.uniqueCodeOnDp': 'Kode unik (ditambahkan ke DP)',
    'order.uniqueCodeWhat': 'Apa itu kode unik?',
    'order.uniqueCodeHelpDp':
        'Kode unik adalah angka kecil (1–999 rupiah) yang ditambahkan ke transfer DP. Karena nominalnya jadi khas, pengelola bisa langsung mengenali transfer milikmu di antara transfer lain. Kode ini hanya ditambahkan sekali di transfer DP; sisa pelunasan tidak berubah.',
    'order.uniqueCodeHelp':
        'Kode unik adalah angka kecil (1–999 rupiah) yang ditambahkan ke nominal transfer. Karena nominalnya jadi khas, pengelola bisa langsung mengenali transfer milikmu di antara transfer lain.',
    'order.remaining': 'Sisa pelunasan',
    'order.transferDp': 'Transfer DP sekarang',
    'order.transferSettlement': 'Transfer pelunasan',
    'order.settlementExact':
        'Transfer pelunasan sesuai nominal di atas, tanpa kode unik.',
    'order.payDpBefore': 'Bayar DP sebelum {time}',
    'order.settleOptions':
        'Transfer sisa pembayaran lalu unggah buktinya paling lambat {date} (tanggal check-out), atau bayar tunai di lokasi.',
    'order.uploadDpTitle': 'Unggah bukti transfer DP',
    'order.uploadSettlementTitle': 'Unggah bukti pelunasan',

    // Landing: experiences (official copy from the client), visit information, hosting an event
    'experience.eyebrow': 'Pengalaman Wisata',
    'experience.title':
        'Pengalaman Wisata dalam Harmoni Alam, Hiburan, dan Budaya',
    'experience.description':
        'Pasirnanjung Geulis menghadirkan pengalaman berwisata dengan suasana alam terbuka, beragam hiburan, serta kegiatan yang mempererat kebersamaan. Nikmati waktu berkualitas melalui berbagai aktivitas yang tersedia di kawasan wisata.',
    'experience.nature.title': 'Menikmati Keindahan Alam',
    'experience.nature.text':
        'Rasakan suasana alam yang asri dengan pemandangan terbuka yang cocok untuk bersantai dan melepas penat.',
    'experience.adventure.title': 'Aktivitas dan Petualangan',
    'experience.adventure.text':
        'Isi waktu dengan kegiatan camping, olahraga, dan aktivitas luar ruang bersama keluarga maupun teman.',
    'experience.culture.title': 'Hiburan dan Seni Budaya',
    'experience.culture.text':
        'Nikmati berbagai pertunjukan musik dan kesenian tradisional Sunda yang turut meramaikan suasana wisata.',
    'experience.together.title': 'Ruang untuk Kebersamaan',
    'experience.together.text':
        'Jadikan momen berkumpul lebih berkesan melalui family gathering, acara komunitas, dan berbagai kegiatan bersama.',
    'visitInfo.hours': 'Jam operasional',
    'visitInfo.hoursUnknown': 'Hubungi pengelola untuk jam buka.',
    'visitInfo.admission': 'HTM',
    'visitInfo.bookFacility': 'Reservasi Fasilitas',
    'visitInfo.rental': 'Sewa fasilitas',
    'visitInfo.rentalText':
        'Penyewaan fasilitas dikenakan biaya sesuai fasilitas dan tanggal yang dipilih.',
    'visitInfo.rentalLink': 'Lihat fasilitas & harga',
    'visitInfo.events': 'Event khusus',
    'visitInfo.eventsText':
        'Event khusus dapat memiliki tiket tersendiri. Cek detailnya di halaman event.',
    'visitInfo.eventsLink': 'Lihat event',
    'visitInfo.reachUs': 'Alamat & kontak',
    'hostEvent.eyebrow': 'Acara Sendiri',
    'hostEvent.title': 'Ingin Mengadakan Acara Sendiri?',
    'hostEvent.description':
        'Pasirnanjung Geulis terbuka untuk acara komunitas, family gathering, pertunjukan, dan kegiatan lainnya. Ceritakan rencanamu, pengelola akan membantu memilih tempat dan tanggal yang pas.',
    'hostEvent.contact': 'Hubungi Pengelola',
    'hostEvent.message':
        'Halo, saya ingin mengadakan acara di Pasirnanjung Geulis. Bisa dibantu informasi tempat dan tanggalnya?',
    'hostEvent.venues': 'Fasilitas yang cocok untuk acara',
    'hostEvent.allFacilities': 'Lihat semua fasilitas',

    // Navigation, village profile, events calendar and visit page structure
    'nav.explore.facilities': 'Fasilitas',
    'nav.explore.destinations': 'Destinasi & UMKM',
    'nav.explore.events': 'Event & Kalender',
    'about.more': 'Selengkapnya',
    'village.nav.about': 'Tentang Kami',
    'village.nav.history': 'Sejarah',
    'village.nav.vision': 'Visi & Misi',
    'village.nav.head': 'Kepala Desa',
    'village.nav.management': 'Pengelola',
    'village.nav.potential': 'Potensi Desa',
    'village.nav.location': 'Lokasi',
    'village.heading.about': 'Tentang Kami',
    'village.heading.history': 'Perjalanan Menuju Pasirnanjung Geulis',
    'village.heading.vision': 'Visi & Misi',
    'village.heading.head': 'Kepala Desa Pasirnanjung',
    'village.head.photoAlt': 'Potret {name}, Kepala Desa Pasirnanjung',
    'village.heading.management': 'Pengelola Desa Wisata',
    'village.heading.potential': 'Pasirnanjung Geulis, Tumbuh Bersama Warganya',
    'village.heading.location': 'Lokasi',
    'village.visionLabel': 'Visi',
    'village.missionLabel': 'Misi',
    'village.directions': 'Petunjuk Arah',
    'village.mapTitle': 'Peta lokasi Desa Wisata Pasirnanjung Geulis',
    'events.upcoming': 'Acara Mendatang',
    'events.details': 'Detail',
    'events.back': 'Semua acara',
    'events.nextCta': 'Lihat acara terdekat',
    'calendar.details': 'Lihat detail',
    'calendar.previous': 'Bulan sebelumnya',
    'calendar.next': 'Bulan berikutnya',
    'calendar.today': 'Hari ini',
    'calendar.eventCount': '{count} acara',
    'calendar.noEventsDay': 'Tidak ada acara di tanggal ini.',
    'calendar.noEventsMonth': 'Belum ada acara di bulan ini.',
    'visit.facilitiesTitle': 'Fasilitas & Harga',
    'visit.facilitiesDescription':
        'Harga dasar per satuan sewa. Harga akhir dihitung otomatis saat kamu memilih tanggal.',
    'visit.perDay': '/ hari',
    'visit.reserve': 'Reservasi',
    'visit.flow.choose.title': 'Pilih fasilitas & tanggal',
    'visit.flow.choose.text':
        'Buka halaman fasilitas dan pilih tanggal yang masih tersedia.',
    'visit.flow.form.title': 'Isi formulir',
    'visit.flow.form.text':
        'Tulis nama, nomor WhatsApp, dan jumlah tamu. Tidak perlu membuat akun.',
    'visit.flow.pay.title': 'Bayar DP {percent}% & unggah bukti',
    'visit.flow.pay.text':
        'Transfer DP sesuai nominal di halaman pesanan, lalu unggah bukti transfernya.',
    'visit.flow.verify.title': 'Tunggu verifikasi admin',
    'visit.flow.verify.text':
        'Pengelola memeriksa bukti transfermu, paling lambat 1×24 jam.',
    'visit.flow.confirmed.title': 'Booking terkonfirmasi',
    'visit.flow.confirmed.text':
        'Setelah DP diverifikasi, tanggalmu aman dan tidak bisa dipesan orang lain.',
    'visit.flow.settle.title': 'Pelunasan',
    'visit.flow.settle.text':
        'Lunasi sisanya lewat transfer (unggah bukti di halaman pesanan) atau tunai di lokasi.',
    'visit.shortNoticeTitle': 'Sewa mendadak atau per jam?',
    'visit.shortNoticeText':
        'Untuk sewa mendadak atau fasilitas per jam (misal saung/karaoke), hubungi pengelola via WhatsApp {phone}.',
    'visit.shortNoticeTextNoPhone':
        'Untuk sewa mendadak atau fasilitas per jam (misal saung/karaoke), hubungi pengelola via WhatsApp.',
    'visit.chatManagers': 'Chat pengelola',
    'visit.termsTitle': 'Ketentuan Reservasi',

    // Sign-in and account pages
    'auth.welcome':
        'Selamat datang. Masuk untuk mengelola kunjungan dan layanan desa wisata kami.',
    'auth.back': 'Kembali ke beranda',
    'auth.email': 'Alamat email',
    'auth.password': 'Kata sandi',
    'auth.newPassword': 'Kata sandi baru',
    'auth.passwordConfirmation': 'Ulangi kata sandi',
    'auth.name': 'Nama lengkap',
    'auth.showPassword': 'Tampilkan kata sandi',
    'auth.hidePassword': 'Sembunyikan kata sandi',
    'auth.remember': 'Ingat saya',
    'auth.forgotLink': 'Lupa password?',
    'auth.or': 'atau',
    'auth.noAccount': 'Belum punya akun?',
    'auth.haveAccount': 'Sudah punya akun?',
    'auth.backToLogin': 'Kembali ke halaman masuk',
    'auth.logout': 'Keluar',
    'auth.passkey.login': 'Masuk dengan passkey',
    'auth.passkey.confirm': 'Konfirmasi dengan passkey',
    'auth.passkey.verifying': 'Memverifikasi...',
    'auth.login.title': 'Masuk ke akunmu',
    'auth.login.description':
        'Masukkan email dan kata sandi untuk melanjutkan.',
    'auth.login.submit': 'Masuk',
    'auth.register.link': 'Daftar',
    'auth.register.title': 'Buat akun baru',
    'auth.register.description':
        'Isi data di bawah ini. Memesan fasilitas tetap bisa tanpa akun.',
    'auth.register.submit': 'Buat akun',
    'auth.forgot.title': 'Lupa password',
    'auth.forgot.description':
        'Tulis emailmu, kami kirim tautan untuk membuat kata sandi baru.',
    'auth.forgot.submit': 'Kirim tautan',
    'auth.reset.title': 'Buat kata sandi baru',
    'auth.reset.description': 'Pilih kata sandi yang belum pernah kamu pakai.',
    'auth.reset.submit': 'Simpan kata sandi',
    'auth.verify.title': 'Verifikasi email',
    'auth.verify.description':
        'Klik tautan verifikasi yang baru kami kirim ke emailmu.',
    'auth.verify.sent': 'Tautan verifikasi baru sudah dikirim ke emailmu.',
    'auth.verify.resend': 'Kirim ulang email verifikasi',
    'auth.confirm.title': 'Konfirmasi kata sandi',
    'auth.confirm.description':
        'Ini area aman. Masukkan kata sandimu untuk melanjutkan.',
    'auth.confirm.submit': 'Konfirmasi',
    'auth.otp.title': 'Kode autentikasi',
    'auth.otp.description': 'Masukkan 6 angka dari aplikasi autentikatormu.',
    'auth.otp.label': 'Kode 6 angka',
    'auth.otp.submit': 'Lanjutkan',
    'auth.otp.useRecovery': 'Pakai kode pemulihan',
    'auth.recovery.title': 'Kode pemulihan',
    'auth.recovery.description':
        'Masukkan salah satu kode pemulihan darurat milikmu.',
    'auth.recovery.label': 'Kode pemulihan',
    'auth.recovery.useCode': 'Pakai kode autentikator',

    // Booking mode, terms and partners
    'booking.waMessage': 'Halo, saya ingin memesan {name} ({price}).',
    'booking.waMessageDate':
        'Halo, saya ingin memesan {name} ({price}) untuk tanggal {date}.',
    'booking.waDate': 'Rencana tanggal (opsional)',
    'events.contactTitle': 'Pendaftaran via WhatsApp',
    'events.contactText':
        'Pendaftaran acara ini dilayani langsung oleh pengelola lewat WhatsApp.',
    'events.contactCta': 'Daftar via WhatsApp',
    'events.waMessage': 'Halo, saya ingin mendaftar acara {name} ({price}).',
    'events.waMessageDate':
        'Halo, saya ingin mendaftar acara {name} ({price}) pada {date}.',
    'terms.title': 'Ketentuan reservasi',
    'terms.hours': 'Jam operasional {hours}.',
    'terms.dp': 'Wajib DP {percent}% untuk mengunci jadwal.',
    'terms.refund':
        'Refund hanya berlaku jika pembatalan dilakukan oleh pihak pengelola.',
    'terms.forfeit':
        'Pembatalan oleh penyewa menyebabkan pembayaran dianggap hangus.',
    'partners.title': 'Dikelola oleh',

    // Facility cards and details
    'facilities.details': 'Lihat detail',
    'facilities.photoOf': 'Foto {number} dari {total}',
    'facilities.detailsTitle': 'Rincian fasilitas',
    'facilities.detail.capacity': 'Kapasitas',
    'facilities.detail.size': 'Ukuran',
    'facilities.detail.facilities': 'Fasilitas',
    'facilities.detail.includes': 'Termasuk',
    'booking.priceNote.day':
        'Harga per hari/malam. Total akhir dihitung otomatis dari tanggal yang kamu pilih, termasuk tarif akhir pekan atau musim bila ada.',
    'booking.priceNote.block':
        'Harga per {hours} jam. Total dihitung otomatis dari jumlah blok yang kamu pilih (1 blok = {hours} jam).',
    'booking.priceNote.package':
        'Harga per paket. Total akhir dihitung otomatis saat kamu memesan.',
    'booking.priceNote.person':
        'Harga per orang. Total dihitung otomatis dari jumlah orang.',
    'booking.priceNote.window':
        'Harga untuk satu kali Full Day. Area dipakai satu pemesan selama jam sewa Full Day.',
    'booking.days': 'Jumlah hari',
    'booking.people': 'Jumlah orang',
    'booking.activity': 'Jenis kegiatan/event',
    'booking.activityHint': 'Contoh: konser, gathering, pensi.',
    'booking.responsible': 'Nama penanggung jawab',
    'booking.cardIntro':
        'Isi form dalam 3 langkah singkat: info pemesan, detail sewa, lalu pembayaran.',
    'booking.open': 'Isi form reservasi',
    'booking.close': 'Tutup',
    'booking.next': 'Lanjut',
    'booking.back': 'Kembali',
    'booking.stepOf': 'Langkah {step} dari {total}',
    'booking.step.customer': 'Info pemesan',
    'booking.step.schedule': 'Detail sewa',
    'booking.step.payment': 'Pembayaran',
    'validation.generic':
        'Isian ini belum benar. Periksa kembali sebelum melanjutkan.',
    'validation.required': 'Bidang ini wajib diisi sebelum bisa melanjutkan.',
    'validation.customer_name':
        'Nama penanggung jawab wajib diisi, agar pengelola tahu siapa yang dihubungi untuk booking ini.',
    'validation.customer_phone':
        'Nomor WhatsApp wajib diisi, karena pengelola mengonfirmasi booking lewat WhatsApp.',
    'validation.customer_phone.pattern':
        'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx, tanpa spasi atau tanda hubung.',
    'validation.customer_email.type':
        'Format email tidak valid. Contoh yang benar: nama@email.com.',
    'validation.group': 'Nama group / komunitas wajib diisi untuk booking ini.',
    'validation.address':
        'Alamat wajib diisi, agar pengelola tahu asal rombongan.',
    'validation.date':
        'Pilih tanggal sewa dulu. Ketersediaan dan harga dihitung dari tanggal ini.',
    'validation.check_in':
        'Pilih tanggal check-in dulu. Ketersediaan dan harga dihitung dari tanggal ini.',
    'validation.check_out':
        'Pilih tanggal check-out dulu. Tanggalnya harus setelah check-in.',
    'validation.check_out.range':
        'Tanggal check-out harus setelah tanggal check-in.',
    'validation.start_time':
        'Pilih jam mulai dulu. Jam yang sudah terisi tidak bisa dipilih.',
    'validation.blocks': 'Pilih durasi sewa dulu.',
    'validation.days': 'Jumlah hari wajib diisi, minimal 1 dan maksimal 30.',
    'validation.guests': 'Jumlah tamu wajib diisi, minimal 1 orang.',
    'validation.guests.max':
        'Jumlah tamu melebihi kapasitas fasilitas ini (maksimal {max} orang).',
    'validation.activity':
        'Jenis kegiatan/event wajib diisi untuk fasilitas ini, agar pengelola menyiapkan tempatnya.',
    'validation.other_facilities': 'Fasilitas lainnya wajib diisi.',
    'validation.arrival_time':
        'Jam masuk wajib diisi, agar petugas siap menyambut rombongan.',
    'validation.departure_time':
        'Jam keluar wajib diisi, agar jadwal sewa tidak bentrok.',
    'validation.payment_preference':
        'Pilih cara pembayaran dulu: tunai atau transfer bank.',
    'validation.terms_accepted':
        'Centang persetujuan catatan & tata tertib dulu. Booking tidak bisa dikirim tanpa persetujuan ini.',
    'booking.group': 'Nama group / komunitas',
    'booking.address': 'Alamat',
    'booking.otherFacilities': 'Fasilitas lainnya',
    'booking.otherFacilitiesHint':
        'Contoh: sound system, tikar, peralatan BBQ.',
    'booking.arrivalTime': 'Masuk jam',
    'booking.departureTime': 'Keluar jam',
    'booking.paymentMethod': 'Pembayaran',
    'booking.payCash': 'Tunai (cash)',
    'booking.payTransfer': 'Transfer bank',
    'booking.payHint':
        'Tunai dibayarkan ke petugas di lokasi lalu dicatat pengelola. Transfer memakai kode unik dan unggah bukti pembayaran.',
    'booking.termsTitle': 'Catatan & tata tertib',
    'booking.agree':
        'Saya telah membaca dan menyetujui catatan & tata tertib di atas.',
    'booking.optionalSuffix': '(opsional)',
    'order.formPdf': 'Unduh form booking (PDF)',
    'order.receiptPdf': 'Unduh tanda terima (PDF)',
    'order.paymentMethod': 'Cara bayar',
    'order.payCash': 'Tunai (cash) ke petugas di lokasi',
    'order.cashDp': 'DP yang dibayar tunai',
    'history.title': 'Riwayat pembayaran',
    'history.type.dp': 'DP',
    'history.type.settlement': 'Pelunasan',
    'history.type.full': 'Pembayaran',
    'history.status.pending': 'Menunggu',
    'history.status.verified': 'Terverifikasi',
    'history.status.rejected': 'Ditolak',
    'history.method.cash': 'Tunai',
    'history.method.transfer': 'Transfer',
    'history.event.proof_uploaded': 'Bukti pembayaran diunggah',
    'history.event.verified': 'Pembayaran diverifikasi pengelola',
    'history.event.cash_recorded': 'Pembayaran tunai diterima petugas',
    'history.event.rejected': 'Pembayaran ditolak',
    'history.event.reopened':
        'Verifikasi dibatalkan, pembayaran diperiksa ulang',
    'history.event.reason_changed': 'Alasan penolakan diperbarui',
    'history.reopenedNotice':
        'Pengelola membatalkan verifikasi pembayaran ini dan sedang memeriksanya ulang. Alasan: {reason}',
    'history.note': 'Catatan pengelola',
    'order.cashTotal': 'Total yang dibayar tunai',
    'order.payTransfer': 'Transfer bank',
    'order.cashHint':
        'Bayar tunai ke petugas di lokasi sebelum batas waktu. Pengelola akan mencatat pembayaran dan memberi tanda terima.',
    'booking.windowInfo':
        'Full Day: pukul {open}–{close} WIB, satu pemesan selama jam tersebut.',
    'booking.startWindow':
        'Mulai {first}–{last} WIB, selesai paling lambat {close} WIB.',
    'terms.rentalHours': 'Jam sewa {hours}.',
    'booking.totalForDays': 'Harga lunas ({days} hari)',
    'lightbox.open': 'Perbesar foto',
    'lightbox.label': 'Foto {name}, tampilan diperbesar',
    'lightbox.zoomIn': 'Perbesar',
    'lightbox.zoomOut': 'Perkecil',
    'lightbox.reset': 'Atur ulang zoom',
    'lightbox.previous': 'Foto sebelumnya',
    'lightbox.next': 'Foto berikutnya',
    'lightbox.close': 'Tutup',
    'lightbox.counter': '{current} dari {total}',
    'panel.menu': 'Menu',
    'panel.dashboard': 'Dasbor',
    'panel.settings': 'Pengaturan',
    'panel.settingsDescription': 'Kelola profil dan pengaturan akunmu',
    'panel.profile': 'Profil',
    'panel.security': 'Keamanan',
    'panel.appearance': 'Tampilan',
    'panel.toggleSidebar': 'Buka atau tutup menu samping',
    'panel.sidebar': 'Menu samping',
    'panel.sidebarDescription': 'Menampilkan menu samping di layar kecil.',
    'panel.navigationMenu': 'Menu navigasi',
    'common.save': 'Simpan',
    'common.cancel': 'Batal',
    'common.somethingWrong': 'Terjadi kesalahan.',
    'security.title': 'Pengaturan keamanan',
    'security.password.title': 'Ubah kata sandi',
    'security.password.description':
        'Pakai kata sandi yang panjang dan acak agar akunmu tetap aman',
    'security.password.current': 'Kata sandi saat ini',
    'security.password.confirm': 'Ulangi kata sandi baru',
    'security.twoFactor.title': 'Autentikasi dua faktor',
    'security.twoFactor.description':
        'Kelola pengaturan autentikasi dua faktor',
    'security.twoFactor.enabledInfo':
        'Saat masuk, kamu akan diminta kode acak yang bisa dilihat di aplikasi autentikator (TOTP) di ponselmu.',
    'security.twoFactor.disabledInfo':
        'Jika autentikasi dua faktor aktif, kamu akan diminta kode saat masuk. Kode itu dilihat di aplikasi autentikator (TOTP) di ponselmu.',
    'security.twoFactor.disable': 'Matikan 2FA',
    'security.twoFactor.enable': 'Aktifkan 2FA',
    'security.twoFactor.continueSetup': 'Lanjutkan pengaturan',
    'security.codes.title': 'Kode pemulihan 2FA',
    'security.codes.description':
        'Kode pemulihan dipakai untuk masuk jika perangkat 2FA hilang. Simpan di pengelola kata sandi yang aman.',
    'security.codes.show': 'Lihat kode pemulihan',
    'security.codes.hide': 'Sembunyikan kode pemulihan',
    'security.codes.regenerate': 'Buat kode baru',
    'security.codes.list': 'Kode pemulihan',
    'security.codes.loading': 'Memuat kode pemulihan',
    'security.codes.note':
        'Setiap kode pemulihan hanya bisa dipakai sekali, lalu dihapus. Jika perlu kode tambahan, klik "Buat kode baru" di atas.',
    'security.setup.enabledTitle': 'Autentikasi dua faktor aktif',
    'security.setup.enabledDescription':
        'Autentikasi dua faktor sudah aktif. Pindai kode QR atau masukkan kunci pengaturan di aplikasi autentikatormu.',
    'security.setup.verifyTitle': 'Verifikasi kode autentikasi',
    'security.setup.enableTitle': 'Aktifkan autentikasi dua faktor',
    'security.setup.enableDescription':
        'Untuk menyelesaikan aktivasi, pindai kode QR atau masukkan kunci pengaturan di aplikasi autentikatormu.',
    'security.setup.close': 'Tutup',
    'security.setup.manual': 'atau masukkan kode secara manual',
    'security.setup.back': 'Kembali',
    'security.error.qrCode': 'Gagal memuat kode QR',
    'security.error.setupKey': 'Gagal memuat kunci pengaturan',
    'security.error.recoveryCodes': 'Gagal memuat kode pemulihan',
    'security.passkeys.title': 'Passkey',
    'security.passkeys.description':
        'Kelola passkey untuk masuk tanpa kata sandi',
    'security.passkeys.empty': 'Belum ada passkey',
    'security.passkeys.emptyHint':
        'Tambahkan passkey agar bisa masuk tanpa kata sandi',
    'security.passkeys.added': 'Ditambahkan {time}',
    'security.passkeys.lastUsed': 'Terakhir dipakai {time}',
    'security.passkeys.remove': 'Hapus',
    'security.passkeys.removeTitle': 'Hapus passkey',
    'security.passkeys.removeConfirm':
        'Yakin ingin menghapus passkey "{name}"? Passkey ini tidak bisa dipakai lagi untuk masuk.',
    'security.passkeys.removing': 'Menghapus...',
    'security.passkeys.unsupported': 'Browser ini tidak mendukung passkey.',
    'security.passkeys.add': 'Tambah passkey',
    'security.passkeys.name': 'Nama passkey',
    'security.passkeys.namePlaceholder': 'mis. MacBook Pro, iPhone',
    'security.passkeys.nameHint':
        'Nama membantu kamu mengenali passkey ini nanti.',
    'security.passkeys.defaultName': '{browser} di {os}',
    'security.passkeys.registering': 'Mendaftarkan...',
    'security.passkeys.register': 'Daftarkan passkey',
    'profile.pageTitle': 'Pengaturan profil',
    'profile.description': 'Ubah nama dan alamat emailmu',
    'profile.name': 'Nama',
    'profile.unverified': 'Alamat emailmu belum diverifikasi.',
    'profile.resend': 'Klik di sini untuk mengirim ulang email verifikasi.',
    'profile.delete.title': 'Hapus akun',
    'profile.delete.description': 'Hapus akunmu beserta seluruh datanya',
    'profile.delete.warning': 'Peringatan',
    'profile.delete.caution': 'Hati-hati, tindakan ini tidak bisa dibatalkan.',
    'profile.delete.confirmTitle': 'Yakin ingin menghapus akunmu?',
    'profile.delete.confirmDescription':
        'Setelah akun dihapus, seluruh datanya ikut terhapus permanen. Masukkan kata sandimu untuk memastikan.',
    'appearance.title': 'Pengaturan tampilan',
    'appearance.description': 'Atur tampilan untuk akunmu',
    'appearance.light': 'Terang',
    'appearance.dark': 'Gelap',
    'appearance.system': 'Ikut sistem',
} as const;

export type MessageKey = keyof typeof id;

const en: Record<MessageKey, string> = {
    'nav.home': 'Home',
    'nav.explore': 'Explore',
    'nav.explore.tourism': 'Tourism',
    'nav.explore.village': 'Village Works',
    'nav.destinations': 'Destinations',
    'nav.activities': 'Experiences',
    'nav.products': 'Local Products',
    'nav.stories': 'Village Stories',
    'nav.services': 'Services',
    'nav.services.booking': 'Booking',
    'nav.facilities': 'Facility Rental',
    'nav.events': 'Events & Activities',
    'nav.info': 'Information',
    'nav.info.visit': 'Visiting',
    'nav.info.contact': 'Contact',
    'nav.visitInfo': 'Visit Information',
    'nav.faq': 'FAQ',
    'nav.contact': 'Contact Us',

    'header.book': 'Book Now',
    'header.language': 'Language',
    'header.menuOpen': 'Open menu',
    'header.menuClose': 'Close menu',

    'footer.about':
        'Pasirnanjung Tourism Information System. Destination information, facility booking, and event registration for Pasirnanjung Geulis Tourism Village.',
    'footer.explore': 'Explore the Village',
    'footer.services': 'Services & Information',
    'footer.contact': 'Contact',
    'footer.phone': 'Phone',
    'footer.noContact': 'Contact information will be available soon.',
    'footer.rights': 'All rights reserved.',
    'footer.credit':
        'This website is developed and managed in cooperation between BUMDes and the 2024 cohort students of Politeknik STIA LAN Bandung.',

    'meta.description':
        'Pasirnanjung Geulis Tourism Village: explore natural and cultural destinations, join activities with the villagers, rent village facilities, and register for events online.',
    'hero.badge': 'Pasirnanjung Village Tourism',
    'hero.description':
        'Be one with nature, culture, and the villagers. Explore destinations, join community activities, and rent village facilities for your event.',
    'hero.explore': 'Explore Destinations',
    'hero.rent': 'Rent Facilities',
    'hero.video': 'Watch Video',
    'hero.scroll': 'Scroll down',

    'about.eyebrow': 'About the Village',
    'about.title': 'Get to Know Pasirnanjung Geulis Tourism Village',
    'about.p1':
        'Pasirnanjung Geulis Tourism Village is a nature and agritourism destination in Cimanggung District, Sumedang Regency, West Java. Surrounded by lush natural scenery, Pasirnanjung Geulis offers an experience that goes beyond natural beauty, inviting visitors to discover the rich culture and everyday life of the rural community.',
    'about.p2':
        'By combining natural potential, traditional culture, and community empowerment, Pasirnanjung Geulis keeps growing into a tourist space that offers meaningful experiences while benefiting the local community.',
    'about.point1': 'Book without creating an account',
    'about.point2': 'Confirmed directly by the village managers',
    'about.point3': 'Pay by bank transfer or QRIS',
    'about.imageAlt': 'The atmosphere of Pasirnanjung Geulis Tourism Village',

    'destinations.eyebrow': 'Tourist Destinations',
    'destinations.title': 'Discover the Nature & Heritage of Pasirnanjung',
    'destinations.description':
        'From natural scenery to the cultural spaces of the villagers, find the most memorable places in the village.',
    'activities.eyebrow': 'Experiences',
    'activities.title': 'Find Your Experience in the Village',
    'activities.description':
        'Fun activities with the villagers that you can join during your visit.',
    'activities.needsReservation': 'Reservation required',
    'activities.noReservation': 'No reservation needed',
    'activities.ask': 'Ask the manager',
    'activities.askMessage': 'Hello, I would like to ask about {name}.',
    'facilities.eyebrow': 'Village Services',
    'facilities.back': 'All facilities',
    'facilities.title': 'Rent Village Facilities',
    'facilities.description':
        'Use village facilities for meetings, family events, or group activities. Pick a date, send your order, and the managers will confirm it once the proof of payment is verified.',
    'facilities.from': 'from {price} / day',
    'facilities.cta': 'Book a Facility',
    'products.eyebrow': 'Made by Villagers',
    'products.title': 'Selected Village Products',
    'products.description':
        'Souvenirs and crafts by village micro-businesses. Contact the maker directly to order.',
    'products.contact': 'Order via WhatsApp',
    'products.message':
        'Hello, I would like to order {name}. Is it still available?',
    'posters.eyebrow': 'Latest Updates',
    'posters.title': 'Posters & Announcements',
    'posters.prev': 'Previous poster',
    'posters.next': 'Next poster',
    'events.eyebrow': 'Village Agenda',
    'events.title': 'Upcoming Events & Activities',
    'events.all': 'See all events →',
    'events.free': 'Free',
    'events.register': 'Register',
    'stories.eyebrow': 'Village News',
    'stories.title': 'Stories from Pasirnanjung',
    'stories.description': 'News, culture, and stories of the tourism village.',
    'stories.culture': 'Culture',
    'stories.village_potential': 'Village Potential',
    'stories.community': 'Community',
    'visit.eyebrow': 'Visit Information',
    'visit.title': 'Visit Information & FAQ',
    'visit.map': 'Open in Maps',
    'visit.mapTitle': 'Map of Pasirnanjung Geulis Tourism Village',
    'visit.whatsapp': 'Contact via WhatsApp',
    'testimonials.eyebrow': 'Visitor voices',
    'testimonials.title': 'Stories from our guests',
    'testimonials.rating': '{rating} out of 5 stars',
    'testimonials.more': 'Read more reviews on Google Maps',
    'cta.title': 'Come Visit Pasirnanjung',
    'cta.description':
        'Plan your visit, book a facility, or ask the village managers directly.',
    'cta.contact': 'Contact Us',

    'nav.gallery': 'Gallery',
    'nav.about': 'Village Profile',

    'gallery.eyebrow': 'Village Gallery',
    'gallery.title': 'Portraits of Nature, Culture, and People',
    'gallery.description':
        'Photos and videos of activities, nature, and daily life in Pasirnanjung Geulis Tourism Village.',
    'gallery.all': 'All',
    'gallery.source.gallery': 'Gallery',
    'gallery.source.destination': 'Destinations',
    'gallery.source.activity': 'Activities',
    'gallery.source.facility': 'Facilities',
    'gallery.source.event': 'Events',
    'gallery.source.poster': 'Posters',
    'gallery.source.product': 'Local products',
    'gallery.filter': 'Filter by category',
    'gallery.empty': 'The gallery will be filled soon.',
    'gallery.open': 'Open {title}',
    'gallery.untitled': 'Gallery photo',
    'gallery.video': 'Video',
    'gallery.close': 'Close',
    'gallery.prev': 'Previous',
    'gallery.next': 'Next',

    'destinations.indexTitle': 'Destinations & Local Products',
    'destinations.indexDescription':
        'Discover places, experiences, and products made by local businesses to enjoy during your visit to Pasirnanjung Geulis.',
    'destinations.empty': 'Destinations will be available soon.',
    'destinations.viewAll': 'See all destinations →',
    'destinations.back': 'All destinations',
    'destinations.about': 'About this place',
    'destinations.address': 'Address',
    'destinations.openingHours': 'Opening hours',
    'destinations.facilities': 'Facilities',
    'destinations.rules': 'House rules',
    'destinations.openMap': 'Open in Maps',
    'destinations.watchVideo': 'Watch video',
    'destinations.related': 'More to explore',
    'destinations.photo': 'Photo of {name}',
    'destinations.type.destination': 'Destination',
    'destinations.type.activity': 'Experience',

    'village.eyebrow': 'Village Profile',
    'village.title': 'Get to Know Pasirnanjung Geulis Better',
    'village.description':
        'The story, values, and people behind our tourism village.',
    'village.story': 'Our Story',
    'village.vision': 'Vision & Mission',
    'village.team': 'Managers & Team',
    'village.teamDescription':
        'The villagers who run the tourism village and welcome your visit.',

    'contact.eyebrow': 'Contact Us',
    'contact.title': 'Have a Question? Write to Us',
    'contact.description':
        'Ask about visits, group trips, or partnerships. The managers will reply as soon as possible.',
    'contact.name': 'Name',
    'contact.phone': 'WhatsApp number',
    'contact.email': 'Email',
    'contact.subject': 'Subject',
    'contact.message': 'Message',
    'contact.optional': '(optional)',
    'contact.hint': 'Enter a WhatsApp number or email so we can reply.',
    'contact.send': 'Send Message',
    'contact.sending': 'Sending…',
    'contact.sentTitle': 'Message sent',
    'contact.sentDescription':
        'Thank you! The village managers will get in touch soon.',
    'contact.sendAnother': 'Send another message',
    'contact.home': 'Back to home',
    'contact.direct': 'Reach us directly',

    'facilities.capacity': 'Capacity {count} people',
    'facilities.priceFrom': 'From',
    'facilities.perDay': '/ day',
    'facilities.perHours': '/ {hours} hours',
    'facilities.perPerson': '/ person',
    'facilities.contactAdmin': 'Contact the admin',
    'facilities.contactTitle': 'Booking via WhatsApp',
    'facilities.contactText':
        'This facility is booked directly through the admin. Contact us to ask about availability and prices.',
    'facilities.contactCta': 'Book via WhatsApp',
    'facilities.step1': 'Choose a facility & dates',
    'facilities.step2': 'Pay by transfer or QRIS',
    'facilities.step3': 'Confirmed by the managers',
    'facilities.all': 'See All Facilities',
    'facilities.none': 'No facilities are available yet.',
    'units.tabFacilities': 'Rentable Facilities',
    'units.tabUnits': 'Business Units',
    'units.eyebrow': 'Business Units',
    'units.title': 'Supporting Facilities of the Village',
    'units.description':
        "Supporting facilities that visitors can enjoy and that are not for rent, such as the children's playground, the prayer room, and the toilets.",
    'units.emptyTitle': 'Business units coming soon',
    'units.emptyText':
        'The managers are preparing the list of business units. Please check back soon.',
    'units.photos': '{count} photos',
    'visit.moreQuestions': "Didn't find your answer?",
    'booking.formTitle': 'Reservation',
    'booking.unavailableTitle': 'Dates already booked',
    'booking.unavailableNote':
        'The first date is check-in and the last is check-out. You can check in on another guest’s check-out day.',
    'booking.checkIn': 'Check-in',
    'booking.checkOut': 'Check-out',
    'booking.guests': 'Number of guests',
    'booking.name': 'Name',
    'booking.phone': 'Active WhatsApp number',
    'booking.phoneHint': 'Format 08xxxxxxxxxx, without spaces or dashes.',
    'booking.email': 'Email (optional)',
    'booking.notes': 'Notes (optional)',
    'booking.submit': 'Book Now',
    'booking.afterSubmit':
        'No account needed. Your booking is confirmed once the managers verify the down payment transfer.',
    'booking.rules': 'House rules',
    'events.pageDescription':
        'Cultural, nature, and community activities in Pasirnanjung Geulis. Register online.',
    'events.none': 'There are no upcoming events yet.',
    'events.perPerson': '{price} / person',
    'events.quotaLeft': 'Spots left: {count}',
    'events.full': 'This event is fully booked.',
    'events.requirements': 'Requirements',
    'events.organizer': 'Organizer: {name}',
    'events.formTitle': 'Register',
    'events.responsible': 'Name of the person in charge',
    'events.participant': 'Participant {number}',
    'events.addParticipant': 'Add participant',
    'events.removeParticipant': 'Remove last participant',
    'events.participantMax': 'Up to {count} participants per registration.',
    'events.subtotal': 'Estimated subtotal: {amount}',
    'events.success': 'Registration successful. Your registration code:',
    'order.title': 'Order',
    'order.saveLinkTitle': 'Save your order link',
    'order.saveLinkText':
        'We do not send emails. Save this page’s link to follow your order status.',
    'order.copyLink': 'Copy link',
    'order.shareWhatsapp': 'Send to WhatsApp',
    'order.shareText': 'Order link {code}:',
    'order.status.pending_payment': 'Awaiting payment',
    'order.status.awaiting_verification': 'Awaiting verification',
    'order.status.paid': 'Paid',
    'order.status.confirmed': 'Confirmed',
    'order.status.rejected': 'Rejected',
    'order.status.expired': 'Expired',
    'order.status.cancelled': 'Cancelled',
    'order.status.refunded': 'Refunded',
    'order.step.pay': 'Pay',
    'order.step.verify': 'Verify',
    'order.step.done': 'Done',
    'order.confirmedNote':
        'Your order is confirmed. See you in Pasirnanjung Geulis!',
    'order.ended.expired': 'This order has expired. Please place a new order.',
    'order.ended.cancelled': 'This order has been cancelled.',
    'order.ended.refunded': 'The payment for this order has been refunded.',
    'order.rejected': 'Payment rejected: {reason}',
    'order.guests': '{count} guests',
    'order.subtotal': 'Subtotal',
    'order.uniqueCode': 'Unique code',
    'order.total': 'Total to transfer',
    'order.exactAmount': 'Transfer the exact amount so it is easy to verify.',
    'order.payVia': 'Pay via',
    'order.payBefore': 'Pay before {time}',
    'order.accountHolder': 'Account name: {name}',
    'order.uploadTitle': 'Upload proof of transfer',
    'order.proof': 'Proof of transfer (JPG, PNG, PDF, max. 5 MB)',
    'order.sender': 'Sender name (optional)',
    'order.sendProof': 'Send Proof',
    'order.verifying':
        'Proof of transfer received. Verification takes at most {hours} hours.',
    'copy.copy': 'Copy',
    'copy.done': 'Copied',
    'copy.failed': 'Could not copy',

    'nav.profile': 'Village Profile',
    'nav.visit': 'Visit',
    'village.sections': 'Sections on this page',
    'village.location': 'Location',
    'visit.pageTitle': 'Plan Your Visit',
    'visit.pageDescription':
        'Opening hours, how to book, and the terms before you come to Pasirnanjung Geulis.',
    'visit.hoursLabel': 'Opening hours',
    'visit.steps': 'How to Book',
    'visit.step1.title': 'Choose a facility',
    'visit.step1.text': 'Decide which facility you would like to use.',
    'visit.step2.title': 'Check dates & fill in the form',
    'visit.step2.text':
        'See the available dates on the facility page, then fill in the booking form.',
    'visit.step3.title': 'Pay & upload proof',
    'visit.step3.text':
        'Pay by transfer or QRIS for the exact amount, then upload your proof of payment.',
    'visit.step4.title': 'Confirmed by the managers',
    'visit.step4.text':
        'The village enterprise (BUMDes) checks your payment and confirms the booking.',
    'visit.seeFacilities': 'See Facilities & Prices',
    'visit.needHelp': 'Still have a question?',
    'visit.askMessage':
        'Hello, I would like to ask about visiting and booking at Pasirnanjung Geulis Tourism Village.',
    'umkm.tabDestinations': 'Destinations',
    'umkm.tabProducts': 'Local Products',
    'umkm.eyebrow': 'Local Products',
    'umkm.title': "Made by Villagers' Hands",
    'umkm.description':
        'Local food and crafts made by the villagers themselves. Every purchase helps support community businesses.',
    'umkm.viewAll': 'See All Products',
    'umkm.details': 'View details of {name}',
    'umkm.maker': 'Made by',
    'umkm.photo': 'Photo {number} of {name}',
    'umkm.noDescription':
        'Contact the maker for full details about this product.',
    'umkm.emptyTitle': 'Local products coming soon',
    'umkm.emptyText':
        'The managers are preparing the list of village products. Please check back soon.',

    'booking.dpIntro':
        'Pay a {percent}% down payment of the full price to secure your dates. The rest is paid before or on arrival. Pick your dates to see the details.',
    'booking.date': 'Rental date',
    'booking.duration': 'Rental duration',
    'booking.hours': '{hours} hours',
    'booking.startTime': 'Start time',
    'booking.pickStart': 'Choose a start time',
    'booking.pickDateFirst': 'Choose a date first',
    'booking.taken': 'taken',
    'booking.endsAt': 'Ends at {time} (WIB)',
    'booking.totalForHours': 'Full price ({hours} hours)',
    'booking.slotsTitle': 'Times already booked',
    'booking.slotsNote':
        'Rented per {hours} hours, and consecutive blocks can be combined. Booked times cannot be chosen.',
    'booking.slotsNoteSingle': 'Booked times cannot be chosen.',
    'booking.timeTaken':
        'This time is already booked or overlaps another booking. Please choose another time.',
    'booking.tooSoonBlock':
        'This start time is too close to pay the down payment online. Choose another time or contact the managers.',
    'booking.totalFor': 'Full price ({nights} nights)',
    'booking.dpNow': '{percent}% down payment due now',
    'booking.remainingLater': 'Remaining balance (later)',
    'booking.uniqueCodeNote':
        'A unique code of 1–999 rupiah is added to the down payment transfer so we can recognise your payment.',
    'booking.tooSoon':
        'This check-in date is too close to pay the down payment online. Choose another date or contact the managers.',
    'booking.datesTaken':
        'These dates are already booked. Please choose other dates.',
    'booking.askManager': 'Contact the managers via WhatsApp {phone}',
    'booking.askMessage':
        'Hello, I would like to book {name} for a date soon. Is that still possible?',
    'order.status.dp_paid': 'Down payment received, booking confirmed',
    'order.status.awaiting_settlement_verification':
        'Awaiting balance verification',
    'order.status.paid_in_full': 'Paid in full',
    'order.step.payDp': 'Pay deposit',
    'order.step.verifyDp': 'Deposit verified',
    'order.step.settle': 'Balance',
    'order.step.paidInFull': 'Paid in full',
    'order.ended.rejected':
        'This order was rejected. Please contact the managers if you think this is a mistake.',
    'order.rejectedSettlement':
        'Balance proof rejected: {reason}. Your booking still stands; please upload the correct proof.',
    'order.uploadAgainBefore': 'Please upload the correct proof before {time}.',
    'order.verifyingDp':
        'Down payment proof received. Verification takes at most {hours} hours, then your booking is confirmed.',
    'order.dpPaidNote':
        'We received your down payment and your booking is confirmed! The remaining {amount} can be transferred with the proof uploaded below, or paid in cash on arrival.',
    'order.verifyingSettlement':
        'Balance proof received. Verification takes at most {hours} hours.',
    'order.paidInFullNote':
        'Your booking is paid in full. Thank you, see you in Pasirnanjung Geulis!',
    'order.paidInFullCash':
        'Your booking is paid in full (cash on site). Thank you, see you again in Pasirnanjung Geulis!',
    'order.settlementClosed':
        'The deadline to upload the balance proof has passed (after the check-out date). The remaining {amount} is not recorded as paid yet; please contact the managers.',
    'order.contactManagers': 'Contact the managers',
    'order.askManagerMessage':
        'Hello, I would like to settle the payment for order {code}.',
    'order.dpForfeited':
        'As stated in the terms, the down payment is not refunded when the tenant cancels.',
    'order.fullPrice': 'Full price',
    'order.dpPart': '{percent}% down payment',
    'order.uniqueCodeOnDp': 'Unique code (added to the down payment)',
    'order.uniqueCodeWhat': 'What is the unique code?',
    'order.uniqueCodeHelpDp':
        'The unique code is a small amount (1–999 rupiah) added to the down payment transfer. It makes your amount distinctive, so the managers can recognise your transfer among others right away. It is added once, to the down payment only; the remaining balance does not change.',
    'order.uniqueCodeHelp':
        'The unique code is a small amount (1–999 rupiah) added to the transfer. It makes your amount distinctive, so the managers can recognise your transfer among others right away.',
    'order.remaining': 'Remaining balance',
    'order.transferDp': 'Transfer the down payment now',
    'order.transferSettlement': 'Transfer the balance',
    'order.settlementExact':
        'Transfer the exact balance above, without a unique code.',
    'order.payDpBefore': 'Pay the down payment before {time}',
    'order.settleOptions':
        'Transfer the remaining balance and upload the proof by {date} (check-out date), or pay in cash on site.',
    'order.uploadDpTitle': 'Upload the down payment proof',
    'order.uploadSettlementTitle': 'Upload the balance proof',

    'experience.eyebrow': 'Experiences',
    'experience.title':
        'Tourism Experiences in Harmony with Nature, Entertainment and Culture',
    'experience.description':
        'Pasirnanjung Geulis offers a visit surrounded by open nature, with a variety of entertainment and activities that bring people closer together. Spend quality time through the many activities available in the tourism area.',
    'experience.nature.title': 'Enjoy the Beauty of Nature',
    'experience.nature.text':
        'Feel the fresh natural surroundings and open views, perfect for relaxing and unwinding.',
    'experience.adventure.title': 'Activities and Adventure',
    'experience.adventure.text':
        'Fill your time with camping, sports and outdoor activities with family and friends.',
    'experience.culture.title': 'Entertainment, Arts and Culture',
    'experience.culture.text':
        'Enjoy music performances and traditional Sundanese arts that liven up the atmosphere.',
    'experience.together.title': 'A Place for Togetherness',
    'experience.together.text':
        'Make get-togethers more memorable with family gatherings, community events and other shared activities.',
    'visitInfo.hours': 'Opening hours',
    'visitInfo.hoursUnknown': 'Contact the managers for opening hours.',
    'visitInfo.admission': 'Admission',
    'visitInfo.bookFacility': 'Book a Facility',
    'visitInfo.rental': 'Facility rental',
    'visitInfo.rentalText':
        'Renting a facility is charged according to the facility and the dates you choose.',
    'visitInfo.rentalLink': 'See facilities & prices',
    'visitInfo.events': 'Special events',
    'visitInfo.eventsText':
        'Special events may have their own tickets. See the event page for details.',
    'visitInfo.eventsLink': 'See events',
    'visitInfo.reachUs': 'Address & contact',
    'hostEvent.eyebrow': 'Your Own Event',
    'hostEvent.title': 'Want to Host Your Own Event?',
    'hostEvent.description':
        'Pasirnanjung Geulis welcomes community events, family gatherings, performances and more. Tell us your plans and the managers will help you find the right venue and date.',
    'hostEvent.contact': 'Contact the Managers',
    'hostEvent.message':
        'Hello, I would like to hold an event at Pasirnanjung Geulis. Could you help me with the venues and dates?',
    'hostEvent.venues': 'Facilities suited to events',
    'hostEvent.allFacilities': 'See all facilities',

    'nav.explore.facilities': 'Facilities',
    'nav.explore.destinations': 'Destinations & Local Products',
    'nav.explore.events': 'Events & Calendar',
    'about.more': 'Read more',
    'village.nav.about': 'About Us',
    'village.nav.history': 'History',
    'village.nav.vision': 'Vision & Mission',
    'village.nav.head': 'Village Head',
    'village.nav.management': 'Management',
    'village.nav.potential': 'Village Potential',
    'village.nav.location': 'Location',
    'village.heading.about': 'About Us',
    'village.heading.history': 'The Journey to Pasirnanjung Geulis',
    'village.heading.vision': 'Vision & Mission',
    'village.heading.head': 'Head of Pasirnanjung Village',
    'village.head.photoAlt': 'Portrait of {name}, Head of Pasirnanjung Village',
    'village.heading.management': 'Who Runs the Tourism Village',
    'village.heading.potential':
        'Pasirnanjung Geulis, Growing Together with Its People',
    'village.heading.location': 'Location',
    'village.visionLabel': 'Vision',
    'village.missionLabel': 'Mission',
    'village.directions': 'Get Directions',
    'village.mapTitle': 'Map of Pasirnanjung Geulis Tourism Village',
    'events.upcoming': 'Upcoming Events',
    'events.details': 'Details',
    'events.back': 'All events',
    'events.nextCta': 'See the next event',
    'calendar.details': 'View details',
    'calendar.previous': 'Previous month',
    'calendar.next': 'Next month',
    'calendar.today': 'Today',
    'calendar.eventCount': '{count} events',
    'calendar.noEventsDay': 'No events on this day.',
    'calendar.noEventsMonth': 'No events this month yet.',
    'visit.facilitiesTitle': 'Facilities & Prices',
    'visit.facilitiesDescription':
        'Base price per rental unit. The final price is calculated automatically when you pick your dates.',
    'visit.perDay': '/ day',
    'visit.reserve': 'Book',
    'visit.flow.choose.title': 'Choose a facility & dates',
    'visit.flow.choose.text':
        'Open the facility page and pick dates that are still available.',
    'visit.flow.form.title': 'Fill in the form',
    'visit.flow.form.text':
        'Enter your name, WhatsApp number and number of guests. No account needed.',
    'visit.flow.pay.title': 'Pay the {percent}% deposit & upload proof',
    'visit.flow.pay.text':
        'Transfer the deposit shown on your order page, then upload the transfer proof.',
    'visit.flow.verify.title': 'Wait for verification',
    'visit.flow.verify.text':
        'The managers check your transfer proof within 1×24 hours.',
    'visit.flow.confirmed.title': 'Booking confirmed',
    'visit.flow.confirmed.text':
        'Once the deposit is verified, your dates are secured and cannot be booked by anyone else.',
    'visit.flow.settle.title': 'Settle the balance',
    'visit.flow.settle.text':
        'Pay the rest by transfer (upload the proof on your order page) or in cash on site.',
    'visit.shortNoticeTitle': 'Short-notice or hourly rental?',
    'visit.shortNoticeText':
        'For short-notice rentals or hourly facilities (such as a gazebo or karaoke), contact the managers via WhatsApp {phone}.',
    'visit.shortNoticeTextNoPhone':
        'For short-notice rentals or hourly facilities (such as a gazebo or karaoke), contact the managers via WhatsApp.',
    'visit.chatManagers': 'Chat with the managers',
    'visit.termsTitle': 'Booking Terms',
    'auth.welcome':
        'Welcome. Sign in to manage visits and the services of our tourism village.',
    'auth.back': 'Back to home',
    'auth.email': 'Email address',
    'auth.password': 'Password',
    'auth.newPassword': 'New password',
    'auth.passwordConfirmation': 'Repeat password',
    'auth.name': 'Full name',
    'auth.showPassword': 'Show password',
    'auth.hidePassword': 'Hide password',
    'auth.remember': 'Remember me',
    'auth.forgotLink': 'Forgot password?',
    'auth.or': 'or',
    'auth.noAccount': 'No account yet?',
    'auth.haveAccount': 'Already have an account?',
    'auth.backToLogin': 'Back to sign in',
    'auth.logout': 'Sign out',
    'auth.passkey.login': 'Sign in with a passkey',
    'auth.passkey.confirm': 'Confirm with a passkey',
    'auth.passkey.verifying': 'Verifying...',
    'auth.login.title': 'Sign in to your account',
    'auth.login.description': 'Enter your email and password to continue.',
    'auth.login.submit': 'Sign in',
    'auth.register.link': 'Register',
    'auth.register.title': 'Create an account',
    'auth.register.description':
        'Fill in your details. Booking a facility never requires an account.',
    'auth.register.submit': 'Create account',
    'auth.forgot.title': 'Forgot password',
    'auth.forgot.description':
        'Enter your email and we will send a link to set a new password.',
    'auth.forgot.submit': 'Send link',
    'auth.reset.title': 'Set a new password',
    'auth.reset.description': 'Choose a password you have not used before.',
    'auth.reset.submit': 'Save password',
    'auth.verify.title': 'Verify your email',
    'auth.verify.description':
        'Click the verification link we just emailed you.',
    'auth.verify.sent': 'A new verification link has been sent to your email.',
    'auth.verify.resend': 'Resend verification email',
    'auth.confirm.title': 'Confirm your password',
    'auth.confirm.description':
        'This is a secure area. Enter your password to continue.',
    'auth.confirm.submit': 'Confirm',
    'auth.otp.title': 'Authentication code',
    'auth.otp.description': 'Enter the 6 digits from your authenticator app.',
    'auth.otp.label': '6-digit code',
    'auth.otp.submit': 'Continue',
    'auth.otp.useRecovery': 'Use a recovery code',
    'auth.recovery.title': 'Recovery code',
    'auth.recovery.description': 'Enter one of your emergency recovery codes.',
    'auth.recovery.label': 'Recovery code',
    'auth.recovery.useCode': 'Use an authenticator code',
    'booking.waMessage': 'Hello, I would like to book {name} ({price}).',
    'booking.waMessageDate':
        'Hello, I would like to book {name} ({price}) for {date}.',
    'booking.waDate': 'Planned date (optional)',
    'events.contactTitle': 'Register via WhatsApp',
    'events.contactText':
        'Registration for this event is handled by the managers on WhatsApp.',
    'events.contactCta': 'Register via WhatsApp',
    'events.waMessage': 'Hello, I would like to register for {name} ({price}).',
    'events.waMessageDate':
        'Hello, I would like to register for {name} ({price}) on {date}.',
    'terms.title': 'Booking terms',
    'terms.hours': 'Opening hours {hours}.',
    'terms.dp': 'A {percent}% down payment is required to secure the schedule.',
    'terms.refund': 'Refunds apply only if the management cancels.',
    'terms.forfeit': 'If the renter cancels, the payment is forfeited.',
    'partners.title': 'Managed by',
    'facilities.details': 'View details',
    'facilities.photoOf': 'Photo {number} of {total}',
    'facilities.detailsTitle': 'Facility details',
    'facilities.detail.capacity': 'Capacity',
    'facilities.detail.size': 'Size',
    'facilities.detail.facilities': 'Facilities',
    'facilities.detail.includes': 'Includes',
    'booking.priceNote.day':
        'Price per day/night. The final total is calculated automatically from the dates you choose, including weekend or seasonal rates where they apply.',
    'booking.priceNote.block':
        'Price per {hours} hours. The total is calculated automatically from the number of blocks you choose (1 block = {hours} hours).',
    'booking.priceNote.package':
        'Price per package. The final total is calculated automatically when you book.',
    'booking.priceNote.person':
        'Price per person. The total is calculated automatically from the number of people.',
    'booking.priceNote.window':
        'Price per Full Day. One booker uses the area for the Full Day hours.',
    'booking.days': 'Number of days',
    'booking.people': 'Number of people',
    'booking.activity': 'Type of activity/event',
    'booking.activityHint': 'For example: concert, gathering, school show.',
    'booking.responsible': 'Name of the person in charge',
    'booking.cardIntro':
        'Fill in the form in 3 short steps: your details, the rental details, then payment.',
    'booking.open': 'Fill in the reservation form',
    'booking.close': 'Close',
    'booking.next': 'Next',
    'booking.back': 'Back',
    'booking.stepOf': 'Step {step} of {total}',
    'booking.step.customer': 'Your details',
    'booking.step.schedule': 'Rental details',
    'booking.step.payment': 'Payment',
    'validation.generic':
        'This entry is not correct. Please check it before continuing.',
    'validation.required': 'This field is required before you can continue.',
    'validation.customer_name':
        'The name of the person in charge is required, so the managers know who to contact about this booking.',
    'validation.customer_phone':
        'A WhatsApp number is required, because the managers confirm bookings on WhatsApp.',
    'validation.customer_phone.pattern':
        'This WhatsApp number is not valid. Use the format 08xxxxxxxxxx, without spaces or hyphens.',
    'validation.customer_email.type':
        'This email address is not valid. A correct example: name@email.com.',
    'validation.group':
        'The group / community name is required for this booking.',
    'validation.address':
        'The address is required, so the managers know where the group comes from.',
    'validation.date':
        'Pick the rental date first. Availability and price are calculated from it.',
    'validation.check_in':
        'Pick the check-in date first. Availability and price are calculated from it.',
    'validation.check_out':
        'Pick the check-out date first. It must be after the check-in date.',
    'validation.check_out.range':
        'The check-out date must be after the check-in date.',
    'validation.start_time':
        'Pick a start time first. Times that are already booked cannot be chosen.',
    'validation.blocks': 'Pick the rental duration first.',
    'validation.days': 'The number of days is required, from 1 to 30.',
    'validation.guests': 'The number of guests is required, at least 1.',
    'validation.guests.max':
        'The number of guests exceeds the capacity of this facility (at most {max}).',
    'validation.activity':
        'The type of activity/event is required for this facility, so the managers can prepare the place.',
    'validation.other_facilities': 'Other facilities is required.',
    'validation.arrival_time':
        'The arrival time is required, so the officer is ready to welcome the group.',
    'validation.departure_time':
        'The departure time is required, so rental times do not overlap.',
    'validation.payment_preference':
        'Choose how you will pay first: cash or bank transfer.',
    'validation.terms_accepted':
        'Tick the agreement to the notes & house rules first. The booking cannot be sent without it.',
    'booking.group': 'Group / community name',
    'booking.address': 'Address',
    'booking.otherFacilities': 'Other facilities',
    'booking.otherFacilitiesHint':
        'For example: sound system, mats, BBQ equipment.',
    'booking.arrivalTime': 'Arrival time',
    'booking.departureTime': 'Departure time',
    'booking.paymentMethod': 'Payment',
    'booking.payCash': 'Cash',
    'booking.payTransfer': 'Bank transfer',
    'booking.payHint':
        'Cash is paid to the officer on site and recorded by the managers. A transfer uses a unique code and a proof-of-payment upload.',
    'booking.termsTitle': 'Notes & house rules',
    'booking.agree':
        'I have read and agree to the notes and house rules above.',
    'booking.optionalSuffix': '(optional)',
    'order.formPdf': 'Download booking form (PDF)',
    'order.receiptPdf': 'Download receipt (PDF)',
    'order.paymentMethod': 'Payment method',
    'order.payCash': 'Cash to the officer on site',
    'order.cashDp': 'Down payment paid in cash',
    'history.title': 'Payment history',
    'history.type.dp': 'Down payment',
    'history.type.settlement': 'Settlement',
    'history.type.full': 'Payment',
    'history.status.pending': 'Pending',
    'history.status.verified': 'Verified',
    'history.status.rejected': 'Rejected',
    'history.method.cash': 'Cash',
    'history.method.transfer': 'Transfer',
    'history.event.proof_uploaded': 'Proof of payment uploaded',
    'history.event.verified': 'Payment verified by the managers',
    'history.event.cash_recorded': 'Cash payment received by the officer',
    'history.event.rejected': 'Payment rejected',
    'history.event.reopened':
        'Verification withdrawn, payment is being checked again',
    'history.event.reason_changed': 'Rejection reason updated',
    'history.reopenedNotice':
        'The managers withdrew the verification of this payment and are checking it again. Reason: {reason}',
    'history.note': 'Note from the managers',
    'order.cashTotal': 'Total paid in cash',
    'order.payTransfer': 'Bank transfer',
    'order.cashHint':
        'Pay cash to the officer on site before the deadline. The managers will record the payment and give you a receipt.',
    'booking.windowInfo':
        'Full Day: {open}–{close} (WIB), one booker during those hours.',
    'booking.startWindow':
        'Start from {first} to {last} (WIB), ending by {close}.',
    'terms.rentalHours': 'Rental hours {hours}.',
    'booking.totalForDays': 'Full price ({days} days)',
    'lightbox.open': 'Enlarge photo',
    'lightbox.label': 'Photo of {name}, enlarged view',
    'lightbox.zoomIn': 'Zoom in',
    'lightbox.zoomOut': 'Zoom out',
    'lightbox.reset': 'Reset zoom',
    'lightbox.previous': 'Previous photo',
    'lightbox.next': 'Next photo',
    'lightbox.close': 'Close',
    'lightbox.counter': '{current} of {total}',
    'panel.menu': 'Menu',
    'panel.dashboard': 'Dashboard',
    'panel.settings': 'Settings',
    'panel.settingsDescription': 'Manage your profile and account settings',
    'panel.profile': 'Profile',
    'panel.security': 'Security',
    'panel.appearance': 'Appearance',
    'panel.toggleSidebar': 'Toggle sidebar',
    'panel.sidebar': 'Sidebar',
    'panel.sidebarDescription': 'Displays the mobile sidebar.',
    'panel.navigationMenu': 'Navigation menu',
    'common.save': 'Save',
    'common.cancel': 'Cancel',
    'common.somethingWrong': 'Something went wrong.',
    'security.title': 'Security settings',
    'security.password.title': 'Update password',
    'security.password.description':
        'Ensure your account is using a long, random password to stay secure',
    'security.password.current': 'Current password',
    'security.password.confirm': 'Confirm password',
    'security.twoFactor.title': 'Two-factor authentication',
    'security.twoFactor.description':
        'Manage your two-factor authentication settings',
    'security.twoFactor.enabledInfo':
        'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.',
    'security.twoFactor.disabledInfo':
        'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.',
    'security.twoFactor.disable': 'Disable 2FA',
    'security.twoFactor.enable': 'Enable 2FA',
    'security.twoFactor.continueSetup': 'Continue setup',
    'security.codes.title': '2FA recovery codes',
    'security.codes.description':
        'Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.',
    'security.codes.show': 'View recovery codes',
    'security.codes.hide': 'Hide recovery codes',
    'security.codes.regenerate': 'Regenerate codes',
    'security.codes.list': 'Recovery codes',
    'security.codes.loading': 'Loading recovery codes',
    'security.codes.note':
        'Each recovery code can be used once to access your account and will be removed after use. If you need more, click "Regenerate codes" above.',
    'security.setup.enabledTitle': 'Two-factor authentication enabled',
    'security.setup.enabledDescription':
        'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.',
    'security.setup.verifyTitle': 'Verify authentication code',
    'security.setup.enableTitle': 'Enable two-factor authentication',
    'security.setup.enableDescription':
        'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.',
    'security.setup.close': 'Close',
    'security.setup.manual': 'or, enter the code manually',
    'security.setup.back': 'Back',
    'security.error.qrCode': 'Failed to fetch QR code',
    'security.error.setupKey': 'Failed to fetch a setup key',
    'security.error.recoveryCodes': 'Failed to fetch recovery codes',
    'security.passkeys.title': 'Passkeys',
    'security.passkeys.description':
        'Manage your passkeys for passwordless sign-in',
    'security.passkeys.empty': 'No passkeys yet',
    'security.passkeys.emptyHint':
        'Add a passkey to sign in without a password',
    'security.passkeys.added': 'Added {time}',
    'security.passkeys.lastUsed': 'Last used {time}',
    'security.passkeys.remove': 'Remove',
    'security.passkeys.removeTitle': 'Remove passkey',
    'security.passkeys.removeConfirm':
        'Are you sure you want to remove the "{name}" passkey? You will no longer be able to use it to sign in.',
    'security.passkeys.removing': 'Removing...',
    'security.passkeys.unsupported':
        'Passkeys are not supported in this browser.',
    'security.passkeys.add': 'Add passkey',
    'security.passkeys.name': 'Passkey name',
    'security.passkeys.namePlaceholder': 'e.g., MacBook Pro, iPhone',
    'security.passkeys.nameHint':
        'A name helps you identify this passkey later.',
    'security.passkeys.defaultName': '{browser} on {os}',
    'security.passkeys.registering': 'Registering...',
    'security.passkeys.register': 'Register passkey',
    'profile.pageTitle': 'Profile settings',
    'profile.description': 'Update your name and email address',
    'profile.name': 'Name',
    'profile.unverified': 'Your email address is unverified.',
    'profile.resend': 'Click here to re-send the verification email.',
    'profile.delete.title': 'Delete account',
    'profile.delete.description':
        'Delete your account and all of its resources',
    'profile.delete.warning': 'Warning',
    'profile.delete.caution':
        'Please proceed with caution, this cannot be undone.',
    'profile.delete.confirmTitle':
        'Are you sure you want to delete your account?',
    'profile.delete.confirmDescription':
        'Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.',
    'appearance.title': 'Appearance settings',
    'appearance.description': 'Update the appearance settings for your account',
    'appearance.light': 'Light',
    'appearance.dark': 'Dark',
    'appearance.system': 'System',
};

const messages: Record<Locale, Record<MessageKey, string>> = { id, en };

export type Translate = (
    key: MessageKey,
    params?: Record<string, string | number>,
) => string;

export function useTranslation(): { t: Translate; locale: Locale } {
    const { locale } = usePage().props;

    const t: Translate = (key, params) => {
        let text = messages[locale]?.[key] ?? id[key];

        for (const [name, value] of Object.entries(params ?? {})) {
            text = text.replaceAll(`{${name}}`, String(value));
        }

        return text;
    };

    return { t, locale };
}

export const localeNames: Record<Locale, string> = {
    id: 'Bahasa Indonesia',
    en: 'English',
};
