// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/gambar_aplikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_pengajuan.dart';
import 'package:my_sbum/model/catatan_pengajuan.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/kartu_tahap_persetujuan.dart';

/// Keterangan kelas: _C adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _C {
  static const green = Color(0xFF1F8A4C);
  static const buttonGreen = Color(0xFF046C4A);
  static const ink = Color(0xFF0F2D44);
  static const muted = Color(0xFF64748B);
  static const label = Color(0xFF94A3B8);
  static const chip = Color(0xFFF1F5F9);
  static const divider = Color(0xFFEDEFF2);
  static const red = Color(0xFFE53935);
  static const redDark = Color(0xFFB91C1C);
  static const redBadgeBg = Color(0xFFFEECEC);
  static const redBannerBg = Color(0xFFFEF0F0);
  static const redBannerBorder = Color(0xFFFECACA);
}

/// Keterangan kelas: DitolakScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class DitolakScreen extends StatelessWidget {
  const DitolakScreen({super.key, this.record});

  final RequestRecord? record;

  @override
  Widget build(BuildContext context) {
    final isCanceled = record?.status == 'Dibatalkan';
    final statusLabel = isCanceled ? 'Dibatalkan' : 'Ditolak';
    final statusTitle = isCanceled ? 'Pengajuan Dibatalkan' : 'Pengajuan Ditolak';
    final reasonLabel = isCanceled
        ? 'Alasan pembatalan'
        : 'Alasan penolakan';
    final actorLabel = isCanceled ? 'Dibatalkan oleh' : 'Ditolak oleh';
    final extraLabel = isCanceled
        ? 'Pengajuan ini tidak dapat diproses kembali.'
        : 'Silakan pilih sesi waktu atau ruangan yang lain.';
    // Data ruangan memakai data contoh yang sama dengan layar Diterima.
    // ID dan alasan diambil dari record yang diklik (jika ada).
    final detail = const RequestRepositoryImpl().getSampleStatusDetail();
    final displayId = record?.id ?? detail.displayId;
    final title = record?.title ?? detail.title;
    final building = record == null
        ? detail.building
        : record!.isRoom
        ? 'Peminjaman ruangan'
        : 'Peminjaman peralatan';
    final requestDate = record?.date ?? detail.date;
    final requestPic = record?.pic;
    final imageUrl = record == null
        ? detail.imageUrl
        : record!.isRoom
        ? record!.roomImageUrl ?? ''
        : record!.equipmentImageUrl ?? '';
    final capacity = record == null
        ? detail.capacity
        : record!.capacity != null && record!.capacity! > 0
        ? '${record!.capacity} Orang'
        : 'Belum tersedia';
    final location = record == null
        ? detail.location
        : record!.location ?? 'Belum tersedia';
    final facilities = record == null
        ? detail.facilities
        : record!.facilities ?? const <String>[];
    final reason = (record?.reason != null && record!.reason!.isNotEmpty)
        ? record!.reason!
        : '$reasonLabel belum tersedia.';

    return AppScaffold(
      showBackground: true,
      body: Stack(
        children: [
          const AppPageBackgroundLayer(),
          SafeArea(
            top: false,
            bottom: false,
            child: Column(
              children: [
                AppPageHeader(
                  title: record == null
                      ? 'Detail Ruangan'
                      : 'Detail ${record!.status}',
                ),
                Expanded(
                  child: Container(
                    child: Column(
                      children: [
                        Expanded(
                          child: SingleChildScrollView(
                            physics: const BouncingScrollPhysics(),
                            padding: const EdgeInsets.fromLTRB(20, 38, 20, 24),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                // Foto ruangan
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(22),
                                  child: AppImage(
                                    imageUrl,
                                    height: 200,
                                    width: double.infinity,
                                    fit: BoxFit.cover,
                                    errorBuilder: (context, error, stackTrace) {
                                      return Container(
                                        height: 200,
                                        width: double.infinity,
                                        color: _C.chip,
                                        child: const Icon(
                                          Icons.meeting_room_outlined,
                                          size: 48,
                                          color: _C.label,
                                        ),
                                      );
                                    },
                                  ),
                                ),
                                const SizedBox(height: 18),

                                // Judul + badge status
                                Row(
                                  crossAxisAlignment: CrossAxisAlignment.center,
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            title,
                                            style: const TextStyle(
                                              fontSize: 26,
                                              fontWeight: FontWeight.w800,
                                              color: _C.ink,
                                              height: 1.2,
                                              letterSpacing: -0.4,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            building,
                                            style: const TextStyle(
                                              fontSize: 14,
                                              color: _C.muted,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 12,
                                        vertical: 7,
                                      ),
                                      decoration: BoxDecoration(
                                        color: _C.redBadgeBg,
                                        borderRadius: BorderRadius.circular(16),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          CircleAvatar(
                                            radius: 5,
                                            backgroundColor: Color(0xFFEF4444),
                                          ),
                                          SizedBox(width: 10),
                                          Text(
                                            statusLabel,
                                            style: TextStyle(
                                              fontSize: 14.5,
                                              fontWeight: FontWeight.w700,
                                              color: _C.red,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 20),

                                // Banner alasan penolakan
                                Container(
                                  width: double.infinity,
                                  padding: const EdgeInsets.fromLTRB(
                                    16,
                                    14,
                                    16,
                                    14,
                                  ),
                                  decoration: BoxDecoration(
                                    color: _C.redBannerBg,
                                    borderRadius: BorderRadius.circular(20),
                                    border: Border.all(
                                      color: _C.redBannerBorder,
                                      width: 1.5,
                                    ),
                                  ),
                                  child: Row(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Padding(
                                        padding: EdgeInsets.only(top: 2),
                                        child: Icon(
                                          Icons.error_outline_rounded,
                                          color: _C.red,
                                          size: 24,
                                        ),
                                      ),
                                      const SizedBox(width: 11),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              statusTitle,
                                              style: TextStyle(
                                                fontSize: 16,
                                                fontWeight: FontWeight.w800,
                                                color: _C.redDark,
                                              ),
                                            ),
                                            const SizedBox(height: 2),
                                            Text(
                                              '$reasonLabel: $reason',
                                              style: const TextStyle(
                                                fontSize: 14,
                                                color: _C.red,
                                                height: 1.3,
                                              ),
                                            ),
                                            if (record?.rejectedBy != null) ...[
                                              const SizedBox(height: 4),
                                              Text(
                                                '$actorLabel: ${record!.rejectedBy}',
                                                style: const TextStyle(
                                                  fontSize: 13,
                                                  color: _C.red,
                                                  fontWeight: FontWeight.w700,
                                                ),
                                              ),
                                            ],
                                            const SizedBox(height: 2),
                                            Text(
                                              extraLabel,
                                              style: TextStyle(
                                                fontSize: 13,
                                                color: _C.red,
                                                height: 1.3,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(height: 20),

                                if (record != null) ...[
                                  ApprovalProgressCard(record: record!),
                                  const SizedBox(height: 20),
                                ],

                                // Kartu ID pengajuan + sesi (warna redup)
                                _Card(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'ID PENGAJUAN: $displayId',
                                        style: const TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w800,
                                          color: _C.label,
                                          letterSpacing: 0.3,
                                        ),
                                      ),
                                      const Padding(
                                        padding: EdgeInsets.symmetric(
                                          vertical: 14,
                                        ),
                                        child: Divider(
                                          height: 1,
                                          thickness: 1,
                                          color: _C.divider,
                                        ),
                                      ),
                                      Row(
                                        children: [
                                          Container(
                                            width: 36,
                                            height: 36,
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFF1F3F5),
                                              borderRadius:
                                                  BorderRadius.circular(10),
                                            ),
                                            child: const Icon(
                                              Icons.calendar_today_outlined,
                                              color: _C.muted,
                                              size: 20,
                                            ),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  record == null
                                                      ? detail.session
                                                      : requestDate,
                                                  style: const TextStyle(
                                                    fontSize: 16,
                                                    fontWeight: FontWeight.w800,
                                                    color: _C.label,
                                                  ),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  requestDate,
                                                  style: const TextStyle(
                                                    fontSize: 14,
                                                    color: _C.label,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(height: 20),

                                // Kartu kapasitas, lokasi, fasilitas
                                if (record != null && !record!.isRoom)
                                  _Card(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        _InfoRow(
                                          icon: Icons.qr_code_rounded,
                                          label: 'Kode Alat',
                                          value: record!.equipmentCode ?? '-',
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.inventory_2_outlined,
                                          label: 'Jumlah Dipinjam',
                                          value: record!.quantity != null
                                              ? '${record!.quantity} unit'
                                              : 'Belum tersedia',
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.apartment_outlined,
                                          label: 'Lokasi Penyimpanan',
                                          value:
                                              record!.equipmentLocation ??
                                              'Belum tersedia',
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.badge_outlined,
                                          label: 'Nama PIC',
                                          value:
                                              record!.equipmentPicName ??
                                              'Belum tersedia',
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.phone_outlined,
                                          label: 'No. HP PIC',
                                          value:
                                              record!.equipmentPicPhone ??
                                              'Belum tersedia',
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.description_outlined,
                                          label: 'Deskripsi',
                                          value:
                                              record!.equipmentDescription ??
                                              'Belum ada deskripsi',
                                        ),
                                      ],
                                    ),
                                  )
                                else
                                  _Card(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        _InfoRow(
                                          icon: Icons.qr_code_rounded,
                                          label: 'Kode Ruangan',
                                          value: record == null
                                              ? '-'
                                              : (RegExp(r'\(([^)]+)\)\s*$')
                                                        .firstMatch(
                                                          record!.title,
                                                        )
                                                        ?.group(1) ??
                                                    '-'),
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.people_outline_rounded,
                                          label: 'Kapasitas',
                                          value: capacity,
                                        ),
                                        const _CardDivider(),
                                        _InfoRow(
                                          icon: Icons.apartment_outlined,
                                          label: 'Lokasi',
                                          value: location,
                                        ),
                                        const _CardDivider(),
                                        const Row(
                                          children: [
                                            Icon(
                                              Icons.checklist_rounded,
                                              size: 24,
                                              color: _C.green,
                                            ),
                                            SizedBox(width: 14),
                                            Text(
                                              'Fasilitas Ruangan',
                                              style: TextStyle(
                                                fontSize: 15,
                                                color: _C.muted,
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 8),
                                        Padding(
                                          padding: const EdgeInsets.only(
                                            left: 38,
                                          ),
                                          child: Wrap(
                                            spacing: 8,
                                            runSpacing: 8,
                                            children: [
                                              for (final facility in facilities)
                                                _FacilityChip(label: facility),
                                            ],
                                          ),
                                        ),
                                        if (facilities.isEmpty)
                                          const Padding(
                                            padding: EdgeInsets.only(left: 38),
                                            child: Text(
                                              'Belum ada fasilitas terdaftar',
                                              style: TextStyle(
                                                color: _C.muted,
                                                fontSize: 13,
                                              ),
                                            ),
                                          ),
                                      ],
                                    ),
                                  ),
                                const SizedBox(height: 20),

                                // Kartu informasi peminjam
                                _Card(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Text(
                                        'Informasi Peminjam',
                                        style: TextStyle(
                                          fontSize: 16,
                                          fontWeight: FontWeight.w800,
                                          color: _C.ink,
                                        ),
                                      ),
                                      const SizedBox(height: 10),
                                      Row(
                                        children: [
                                          const CircleAvatar(
                                            radius: 16,
                                            backgroundColor: Color(0xFFEEF1F5),
                                            child: Icon(
                                              Icons.person_outline_rounded,
                                              color: _C.muted,
                                              size: 20,
                                            ),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  requestPic ?? detail.borrower,
                                                  style: const TextStyle(
                                                    fontSize: 15,
                                                    fontWeight: FontWeight.w700,
                                                    color: _C.ink,
                                                  ),
                                                ),
                                                const SizedBox(height: 1),
                                                if (record == null)
                                                  Text(
                                                    detail.borrowerRole,
                                                    style: const TextStyle(
                                                      fontSize: 13,
                                                      color: _C.muted,
                                                    ),
                                                  ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 18),
                                      if (record == null)
                                        Padding(
                                          padding: const EdgeInsets.only(
                                            left: 2,
                                          ),
                                          child: Text.rich(
                                            TextSpan(
                                              children: [
                                                const TextSpan(
                                                  text: 'Keperluan: ',
                                                  style: TextStyle(
                                                    fontWeight: FontWeight.w400,
                                                    color: _C.muted,
                                                  ),
                                                ),
                                                TextSpan(
                                                  text: detail.purpose,
                                                  style: const TextStyle(
                                                    fontWeight: FontWeight.w800,
                                                    color: _C.ink,
                                                  ),
                                                ),
                                              ],
                                            ),
                                            style: const TextStyle(
                                              fontSize: 14.5,
                                            ),
                                          ),
                                        ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),

                        // Tombol bawah
                        SafeArea(
                          top: false,
                          child: Padding(
                            padding: const EdgeInsets.fromLTRB(28, 8, 28, 16),
                            child: SizedBox(
                              width: double.infinity,
                              height: 50,
                              child: ElevatedButton(
                                onPressed: () {
                                  // TODO: arahkan ke halaman pencarian ruangan,
                                  // mis. Navigator.pushNamed(context, AppRoutes.xxx)
                                  Navigator.of(context)
                                      .popUntil((route) => route.isFirst);
                                },
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: _C.buttonGreen,
                                  foregroundColor: Colors.white,
                                  elevation: 0,
                                  shape: const StadiumBorder(),
                                ),
                                child: const Text(
                                  'Cari Ruangan Lain',
                                  style: TextStyle(
                                    fontSize: 17,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// Komponen bersama
// ---------------------------------------------------------------------------
/// Keterangan kelas: _Card adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _Card extends StatelessWidget {
  final Widget child;

  const _Card({required this.child});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
      ),
      child: child,
    );
  }
}

/// Keterangan kelas: _CardDivider adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _CardDivider extends StatelessWidget {
  const _CardDivider();

  @override
  Widget build(BuildContext context) {
    return const Padding(
      padding: EdgeInsets.symmetric(vertical: 12),
      child: Divider(height: 1, thickness: 1, color: _C.divider),
    );
  }
}

/// Keterangan kelas: _InfoRow adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _InfoRow extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 24, color: _C.green),
        const SizedBox(width: 14),
        Text(label, style: const TextStyle(fontSize: 15, color: _C.muted)),
        const SizedBox(width: 12),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: _C.ink,
            ),
          ),
        ),
      ],
    );
  }
}

/// Keterangan kelas: _FacilityChip adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _FacilityChip extends StatelessWidget {
  final String label;

  const _FacilityChip({required this.label});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: _C.chip,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        label,
        style: const TextStyle(
          fontSize: 13,
          fontWeight: FontWeight.w500,
          color: _C.ink,
        ),
      ),
    );
  }
}
