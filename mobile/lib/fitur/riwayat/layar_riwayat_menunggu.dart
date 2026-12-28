// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/gambar_aplikasi.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/kartu_tahap_persetujuan.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_pengajuan.dart';
import 'package:my_sbum/fitur/aksi/layar_pembatalan_pengajuan.dart';
import 'package:my_sbum/model/catatan_pengajuan.dart';

/// Keterangan kelas: _C adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _C {
  static const green = Color(0xFF1F8A4C);
  static const greenSoft = Color(0xFFE3F8EC);
  static const ink = Color(0xFF0F2D44);
  static const muted = Color(0xFF64748B);
  static const label = Color(0xFF94A3B8);
  static const chip = Color(0xFFF1F5F9);
  static const divider = Color(0xFFEDEFF2);
  static const amber = Color(0xFFE08A00);
  static const amberSoft = Color(0xFFFEF6DC);
  static const red = Color(0xFFE53935);
  static const redSoft = Color(0xFFFDECEC);
}

/// Keterangan kelas: MenungguScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class MenungguScreen extends StatelessWidget {
  const MenungguScreen({
    super.key,
    this.record,
    this.roomCode,
    this.roomPicName,
    this.roomPicPhone,
  });

  final RequestRecord? record;
  final String? roomCode;
  final String? roomPicName;
  final String? roomPicPhone;

  /// Memisahkan nama ruangan dan kode di dalam kurung, misal: "Batam Center (A4)" -> nama: "Batam Center", kode: "A4"
  ({String cleanTitle, String? extractedCode}) _parseTitleAndCode(String raw) {
    final match = RegExp(r'^(.*?)\s*\(([^)]+)\)\s*$').firstMatch(raw.trim());
    if (match != null) {
      final nama = match.group(1)?.trim() ?? raw.trim();
      final kode = match.group(2)?.trim();
      return (
        cleanTitle: nama.isNotEmpty ? nama : raw.trim(),
        extractedCode: (kode != null && kode.isNotEmpty) ? kode : null,
      );
    }
    return (cleanTitle: raw.trim(), extractedCode: null);
  }

  @override
  Widget build(BuildContext context) {
    final detail = const RequestRepositoryImpl().getSampleStatusDetail();
    final rawTitle = record?.title ?? detail.title;
    final parsed = _parseTitleAndCode(rawTitle);

    final title = parsed.cleanTitle;
    final kodeRuangan = (roomCode != null && roomCode!.trim().isNotEmpty)
        ? roomCode!.trim()
        : (parsed.extractedCode ?? '-');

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

    final picName = record?.roomPicName ?? roomPicName;
    final picPhone = record?.roomPicPhone ?? roomPicPhone;
    final namaPicRuangan = (picName != null && picName.trim().isNotEmpty)
        ? picName.trim()
        : 'Belum tersedia';
    final noHpPicRuangan = (picPhone != null && picPhone.trim().isNotEmpty)
        ? picPhone.trim()
        : 'Belum tersedia';

    return AppScaffold(
      showBackground: true,
      body: Stack(
        children: [
          // Latar halaman
          const AppPageBackgroundLayer(),
          SafeArea(
            top: false,
            bottom: false,
            child: Column(
              children: [
                // Header aplikasi
                AppPageHeader(
                  title: record == null
                      ? 'Detail Ruangan'
                      : 'Detail ${record!.status}',
                ),
                Expanded(
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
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
                        const SizedBox(height: 14),

                        // Judul + badge status (tanpa kode ruangan di samping judul)
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.center,
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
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
                                horizontal: 14,
                                vertical: 7,
                              ),
                              decoration: BoxDecoration(
                                color: _C.amberSoft,
                                borderRadius: BorderRadius.circular(16),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  CircleAvatar(
                                    radius: 5,
                                    backgroundColor: Color(0xFFF4A300),
                                  ),
                                  SizedBox(width: 8),
                                  Text(
                                    'Menunggu',
                                    style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w700,
                                      color: _C.amber,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 22),

                        if (record != null) ...[
                          ApprovalProgressCard(record: record!),
                          const SizedBox(height: 20),
                        ],

                        // Kartu ID pengajuan + sesi
                        _Card(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                record == null
                                    ? 'ID PENGAJUAN: ${detail.displayId}'
                                    : 'ID PENGAJUAN',
                                style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w800,
                                  color: _C.label,
                                  letterSpacing: 0.3,
                                ),
                              ),
                              if (record != null) ...[
                                const SizedBox(height: 4),
                                Text(
                                  record!.id,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                    color: _C.ink,
                                  ),
                                ),
                              ],
                              const _CardDivider(),
                              Row(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: BoxDecoration(
                                      color: _C.greenSoft,
                                      borderRadius: BorderRadius.circular(10),
                                    ),
                                    child: const Icon(
                                      Icons.calendar_today_outlined,
                                      color: _C.green,
                                      size: 20,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        if (record == null) ...[
                                          Text(
                                            detail.session,
                                            style: const TextStyle(
                                              fontSize: 16,
                                              fontWeight: FontWeight.w800,
                                              color: _C.ink,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                        ],
                                        Text(
                                          requestDate,
                                          style: const TextStyle(
                                            fontSize: 14,
                                            color: _C.muted,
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

                        // Kartu kode ruangan, kapasitas, lokasi, PIC ruangan, dan fasilitas
                        if (record != null && !record!.isRoom)
                          _Card(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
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
                                  icon: Icons.storage_rounded,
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
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _InfoRow(
                                  icon: Icons.qr_code_rounded,
                                  label: 'Kode Ruangan',
                                  value: kodeRuangan,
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
                                _InfoRow(
                                  icon: Icons.badge_outlined,
                                  label: 'Nama PIC',
                                  value: namaPicRuangan,
                                ),
                                const _CardDivider(),
                                _InfoRow(
                                  icon: Icons.phone_outlined,
                                  label: 'No. HP PIC',
                                  value: noHpPicRuangan,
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
                                  padding: const EdgeInsets.only(left: 38),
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
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                record == null
                                    ? 'Informasi Peminjam'
                                    : 'Kegiatan & Penanggung Jawab',
                                style: const TextStyle(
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
                                    backgroundColor: Color(0xFFE9EDF2),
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
                                            fontSize: 16,
                                            fontWeight: FontWeight.w700,
                                            color: _C.ink,
                                          ),
                                        ),
                                        const SizedBox(height: 1),
                                        if (record == null)
                                          Text(
                                            detail.borrowerRole,
                                            style: const TextStyle(
                                              fontSize: 13.5,
                                              color: _C.muted,
                                            ),
                                          ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 14),
                              if (record == null)
                                Padding(
                                  padding: const EdgeInsets.only(left: 2),
                                  child: Text.rich(
                                    TextSpan(
                                      children: [
                                        const TextSpan(
                                          text: 'Keperluan: ',
                                          style: TextStyle(
                                            fontWeight: FontWeight.w400,
                                            color: _C.ink,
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
                                    style: const TextStyle(fontSize: 14.5),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),

                // Tombol batal (tetap di bawah)
                Container(
                  width: double.infinity,
                  color: Colors.white,
                  padding: const EdgeInsets.fromLTRB(22, 22, 22, 22),
                  child: SafeArea(
                    top: false,
                    child: SizedBox(
                      height: 50,
                      child: ElevatedButton(
                        onPressed: () async {
                          final canceled = await CancelRequestDialog.show(
                            context,
                            requestId: record?.id ?? detail.requestId,
                            ruangan: title,
                            tanggal: requestDate,
                            waktu: record == null
                                ? detail.session
                                : requestDate,
                            pic: record == null
                                ? detail.borrower
                                : (record!.isRoom
                                      ? namaPicRuangan
                                      : (record!.equipmentPicName ??
                                            'Belum tersedia')),
                            picPhone: record == null
                                ? null
                                : (record!.isRoom
                                      ? noHpPicRuangan
                                      : (record!.equipmentPicPhone ??
                                            'Belum tersedia')),
                            isRoomRequest: record?.isRoom,
                          );
                          if (canceled && context.mounted && record != null) {
                            Navigator.of(context).pop(true);
                          }
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _C.redSoft,
                          foregroundColor: _C.red,
                          elevation: 0,
                          shape: const StadiumBorder(),
                        ),
                        child: const Text(
                          'Batalkan Pengajuan',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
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
        borderRadius: BorderRadius.circular(8),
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
