// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/gambar_aplikasi.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_ruangan.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_ruangan_api.dart';
import 'package:my_sbum/model/ruangan.dart';

/// Keterangan kelas: KonfirmasiPengajuanScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class KonfirmasiPengajuanScreen extends StatefulWidget {
  const KonfirmasiPengajuanScreen({super.key});

  @override
  State<KonfirmasiPengajuanScreen> createState() =>
      _KonfirmasiPengajuanScreenState();
}

/// Keterangan kelas: _KonfirmasiPengajuanScreenState adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _KonfirmasiPengajuanScreenState extends State<KonfirmasiPengajuanScreen> {
  bool _isSubmitting = false;
  final _repository = const RuanganRepositoryImpl();
  final _requestDataSource = const ApiRoomRequestDataSource();

  Map<String, dynamic> get _args {
    final raw = ModalRoute.of(context)?.settings.arguments;
    if (raw is Map) {
      return Map<String, dynamic>.from(raw);
    }
    return <String, dynamic>{};
  }

  Ruangan? get _ruangan {
    final raw = _args['ruangan'];
    if (raw is Ruangan) return raw;
    return null;
  }

  // Ambil objek alat secara dinamis tanpa bergantung pada import model spesifik
  dynamic get _alat => _args['alat'];

  String _bacaString(List<String> keys, {String fallback = '-'}) {
    final args = _args;
    for (final key in keys) {
      final val = args[key];
      if (val != null && val.toString().trim().isNotEmpty) {
        return val.toString().trim();
      }
    }
    return fallback;
  }

  String _hitungDurasi(String jamMulai, String jamSelesai, String tanggal) {
    final partsMulai = jamMulai.split(':');
    final partsSelesai = jamSelesai.split(':');
    if (partsMulai.length >= 2 && partsSelesai.length >= 2) {
      final h1 = int.tryParse(partsMulai[0]);
      final m1 = int.tryParse(partsMulai[1]);
      final h2 = int.tryParse(partsSelesai[0]);
      final m2 = int.tryParse(partsSelesai[1]);
      if (h1 != null && m1 != null && h2 != null && m2 != null) {
        final totalMenit = (h2 * 60 + m2) - (h1 * 60 + m1);
        if (totalMenit > 0) {
          final jam = totalMenit ~/ 60;
          final menit = totalMenit % 60;
          final teksDurasi = menit == 0
              ? '$jam jam'
              : (jam == 0 ? '$menit menit' : '$jam jam $menit menit');
          return '$teksDurasi ($tanggal | $jamMulai - $jamSelesai)';
        }
      }
    }
    if (jamMulai != '-' && jamSelesai != '-') {
      return '$jamMulai - $jamSelesai ($tanggal)';
    }
    return tanggal;
  }

  Future<void> _konfirmasiSebelumSubmit(String namaItem) async {
    bool setujuAturan = false;

    final yakin = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              backgroundColor: Colors.white,
              surfaceTintColor: Colors.transparent,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(20),
              ),
              titlePadding: const EdgeInsets.fromLTRB(20, 20, 20, 8),
              contentPadding: const EdgeInsets.fromLTRB(20, 4, 20, 16),
              actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
              title: Row(
                children: [
                  Container(
                    width: 38,
                    height: 38,
                    decoration: BoxDecoration(
                      color: const Color(0xFFDCFCE7),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(
                      Icons.help_outline_rounded,
                      color: Color(0xFF0A6332),
                      size: 22,
                    ),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Text(
                      'Konfirmasi Peminjaman',
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF1E293B),
                      ),
                    ),
                  ),
                ],
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Apakah Anda yakin ingin mengajukan peminjaman ruangan "$namaItem"?',
                      style: const TextStyle(
                        fontSize: 14,
                        height: 1.45,
                        color: Color(0xFF334155),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 12),
                    // Kotak catatan aturan & sanksi di dalam pop-up
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFFBEB),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: const Color(0xFFFDE68A),
                          width: 1.1,
                        ),
                      ),
                      child: const Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(
                            Icons.warning_amber_rounded,
                            size: 19,
                            color: Color(0xFFB45309),
                          ),
                          SizedBox(width: 9),
                          Expanded(
                            child: Text(
                              'Catatan: Peminjam wajib menjaga fasilitas yang tersedia serta menjaga kebersihan dan kerapian ruangan selama maupun setelah digunakan. Apabila melanggar ketentuan tersebut, peminjam akan dikenakan sanksi sesuai peraturan yang berlaku.',
                              style: TextStyle(
                                fontSize: 12.5,
                                height: 1.45,
                                color: Color(0xFF92400E),
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    // Checkbox wajib dicentang peminjam
                    InkWell(
                      borderRadius: BorderRadius.circular(10),
                      onTap: () {
                        setDialogState(() {
                          setujuAturan = !setujuAturan;
                        });
                      },
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 8,
                        ),
                        decoration: BoxDecoration(
                          color: setujuAturan
                              ? const Color(0xFFF0FDF4)
                              : const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                            color: setujuAturan
                                ? const Color(0xFF86EFAC)
                                : const Color(0xFFE2E8F0),
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            SizedBox(
                              width: 24,
                              height: 24,
                              child: Checkbox(
                                value: setujuAturan,
                                activeColor: const Color(0xFF0A6332),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(5),
                                ),
                                onChanged: (val) {
                                  setDialogState(() {
                                    setujuAturan = val ?? false;
                                  });
                                },
                              ),
                            ),
                            const SizedBox(width: 8),
                            const Expanded(
                              child: Text(
                                'Saya telah membaca, memahami, dan bersedia mematuhi seluruh catatan serta aturan peminjaman di atas.',
                                style: TextStyle(
                                  fontSize: 12.5,
                                  height: 1.35,
                                  color: Color(0xFF1E293B),
                                  fontWeight: FontWeight.w600,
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
              actions: [
                Row(
                  children: [
                    Expanded(
                      child: SizedBox(
                        height: 44,
                        child: OutlinedButton(
                          onPressed: () => Navigator.pop(ctx, false),
                          style: OutlinedButton.styleFrom(
                            side: const BorderSide(
                              color: Color(0xFFCBD5E1),
                              width: 1.2,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: const Text(
                            'Batal',
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF475569),
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: SizedBox(
                        height: 44,
                        child: ElevatedButton(
                          onPressed: setujuAturan
                              ? () => Navigator.pop(ctx, true)
                              : null,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0A6332),
                            foregroundColor: Colors.white,
                            disabledBackgroundColor: const Color(0xFFCBD5E1),
                            disabledForegroundColor: Colors.white,
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: const Text(
                            'Ya, Ajukan',
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            );
          },
        );
      },
    );

    if (yakin == true && mounted) {
      await _submit();
    }
  }

  Future<void> _submit() async {
    setState(() => _isSubmitting = true);
    try {
      final ruangan = _ruangan;
      final args = _args;
      final roomId = ruangan?.idRuangan;
      final responsibleIdNumber = args['penanggungJawabId'];
      final jenisKegiatan = args['jenisKegiatan'];
      final attachmentBytes = args['lampiranPdfBytes'];
      final attachmentName = args['lampiranPdfNama'];
      final hasAttachment = attachmentBytes != null || attachmentName != null;

      if (roomId == null ||
          responsibleIdNumber is! String ||
          jenisKegiatan is! String ||
          !const {'akademik', 'non-akademik'}.contains(jenisKegiatan) ||
          hasAttachment &&
              (attachmentBytes is! List<int> || attachmentName is! String)) {
        throw const RoomRequestException(
          'Data pengajuan tidak lengkap. Silakan kembali dan periksa formulir.',
        );
      }

      final attachment = attachmentBytes as List<int>?;
      final filename = attachmentName as String?;
      await _requestDataSource.submit(
        roomId: roomId,
        responsibleIdNumber: responsibleIdNumber,
        activity: _bacaString(['kegiatan']),
        jenisKegiatan: jenisKegiatan,
        date: _bacaString(['tanggalApi']),
        startTime: _bacaString(['jamMulai']),
        endTime: _bacaString(['jamSelesai']),
        notes: _bacaString(['keterangan'], fallback: ''),
        attachmentBytes: attachment,
        attachmentName: filename,
      );
      if (!mounted) return;
      Navigator.pushNamedAndRemoveUntil(
        context,
        AppRoutes.pengajuanBerhasil,
        (route) => false,
      );
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Pengajuan gagal dikirim: $error')),
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final ruangan = _ruangan;
    final alat = _alat;
    final fallbackRoom = (ruangan == null && alat == null)
        ? _repository.getDefaultDetailRoom()
        : null;

    // Data Aset (Ruangan atau Alat dari database)
    String namaItem;
    String kodeItem;
    String imageUrl;
    bool tersedia;
    bool dalamPerawatan = false;

    if (ruangan != null) {
      namaItem = ruangan.nama;
      kodeItem = (ruangan.kodeRuangan?.trim().isNotEmpty ?? false)
          ? ruangan.kodeRuangan!
          : '-';
      imageUrl = ruangan.gambar ?? '';
      dalamPerawatan = ruangan.dalamPerawatan;
      tersedia = ruangan.tersedia && !ruangan.dalamPerawatan;
    } else if (alat != null) {
      namaItem = (alat.nama ?? alat.namaAlat ?? '-').toString();
      kodeItem = (alat.kodeAlat ?? alat.kode ?? '-').toString();
      imageUrl = (alat.gambar ?? alat.pathFoto ?? '').toString();
      tersedia = (alat.tersedia ?? true) == true;
    } else {
      namaItem = _bacaString([
        'namaRuangan',
        'namaAlat',
        'namaItem',
      ], fallback: fallbackRoom?.name ?? '-');
      kodeItem = _bacaString([
        'kodeRuangan',
        'kodeAlat',
        'kode',
      ], fallback: fallbackRoom?.roomCode ?? '-');
      imageUrl = _bacaString([
        'gambar',
        'imageUrl',
      ], fallback: fallbackRoom?.imageUrl ?? '');
      dalamPerawatan = fallbackRoom?.inMaintenance ?? false;
      tersedia = fallbackRoom?.available ?? true;
    }

    final statusLabel = dalamPerawatan
        ? 'Perawatan'
        : tersedia
        ? 'Tersedia'
        : 'Tidak Tersedia';
    final statusDotColor = dalamPerawatan
        ? const Color(0xFFC2410C)
        : tersedia
        ? const Color(0xFF16A34A)
        : const Color(0xFFDC2626);
    final statusTextColor = dalamPerawatan
        ? const Color(0xFFC2410C)
        : tersedia
        ? const Color(0xFF15803D)
        : const Color(0xFFDC2626);
    final statusBgColor = dalamPerawatan
        ? const Color(0xFFFFEDD5)
        : tersedia
        ? const Color(0xFFDCFCE7)
        : const Color(0xFFFEE2E2);

    // Data Kegiatan, PJ, dan Jadwal dari Tahap 1 & Tahap 2
    final namaKegiatan = _bacaString(['kegiatan', 'namaKegiatan']);
    final jenisKegiatan = _bacaString(['jenisKegiatan']);
    final namaPj = _bacaString(['penanggungJawab', 'namaPj', 'pj']);
    final namaLampiran = _bacaString(['lampiranPdfNama'], fallback: '');
    final keterangan = _bacaString(['keterangan'], fallback: '');
    final tanggal = _bacaString(['tanggal', 'tanggalPeminjaman']);
    final jamMulai = _bacaString(['jamMulai']);
    final jamSelesai = _bacaString(['jamSelesai']);
    final durasiText = _hitungDurasi(jamMulai, jamSelesai, tanggal);

    return AppScaffold(
      showBackground: true,
      body: Stack(
        children: [
          const AppPageBackgroundLayer(),
          SafeArea(
            top: false,
            child: Column(
              children: [
                AppPageHeader(
                  title: alat != null ? 'Detail Alat' : 'Detail Ruangan',
                ),
                Expanded(
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(18, 16, 18, 24),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Step indicator
                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: const BoxDecoration(
                                      color: Color(0xFF0A6332),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Center(
                                      child: Icon(
                                        Icons.check_rounded,
                                        color: Colors.white,
                                        size: 20,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Cek Jadwal',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: const BoxDecoration(
                                      color: Color(0xFF0A6332),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Center(
                                      child: Icon(
                                        Icons.check_rounded,
                                        color: Colors.white,
                                        size: 20,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Isi form',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: const BoxDecoration(
                                      color: Color(0xFF0A6332),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Center(
                                      child: Text(
                                        '3',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 18,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Konfirmasi',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),

                        const SizedBox(height: 26),

                        // Item card (dinamis dari database)
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(
                              color: const Color(0xFFE2E8F0),
                              width: 1.2,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withOpacity(0.02),
                                blurRadius: 8,
                                offset: const Offset(0, 2),
                              ),
                            ],
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: SizedBox(
                                  width: 110,
                                  height: 100,
                                  child: imageUrl.isEmpty
                                      ? Container(
                                          color: const Color(0xFFF1F3F5),
                                          alignment: Alignment.center,
                                          child: const Icon(
                                            Icons.meeting_room_outlined,
                                            size: 32,
                                            color: Color(0xFF8A94A0),
                                          ),
                                        )
                                      : AppImage(
                                          imageUrl,
                                          width: 110,
                                          height: 100,
                                          fit: BoxFit.cover,
                                          errorBuilder:
                                              (context, error, stackTrace) {
                                                return Container(
                                                  width: 110,
                                                  height: 100,
                                                  color: const Color(
                                                    0xFFF1F3F5,
                                                  ),
                                                  alignment: Alignment.center,
                                                  child: const Icon(
                                                    Icons.meeting_room_outlined,
                                                    size: 32,
                                                    color: Color(0xFF8A94A0),
                                                  ),
                                                );
                                              },
                                        ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      namaItem,
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.w800,
                                        color: Color(0xFF1E293B),
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      'Kode : $kodeItem',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 14,
                                        color: Color(0xFF64748B),
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 5,
                                      ),
                                      decoration: BoxDecoration(
                                        color: statusBgColor,
                                        borderRadius: BorderRadius.circular(16),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          CircleAvatar(
                                            radius: 5,
                                            backgroundColor: statusDotColor,
                                          ),
                                          const SizedBox(width: 6),
                                          Text(
                                            statusLabel,
                                            style: TextStyle(
                                              color: statusTextColor,
                                              fontWeight: FontWeight.w800,
                                              fontSize: 12,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 24),

                        // Konfirmasi Pengajuan section
                        const Text(
                          'Konfirmasi Pengajuan',
                          style: TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                            color: Color(0xFF1E293B),
                          ),
                        ),

                        const SizedBox(height: 16),

                        if (namaKegiatan != '-') ...[
                          _RingkasanCard(
                            label: 'Kegiatan',
                            value: namaKegiatan,
                          ),
                          const SizedBox(height: 12),
                        ],

                        if (jenisKegiatan != '-') ...[
                          _RingkasanCard(
                            label: 'Jenis Kegiatan',
                            value: jenisKegiatan == 'akademik'
                                ? 'Akademik'
                                : 'Non-akademik',
                          ),
                          const SizedBox(height: 12),
                        ],

                        if (namaPj != '-') ...[
                          _RingkasanCard(
                            label: 'Penanggung Jawab',
                            value: namaPj,
                          ),
                          const SizedBox(height: 12),
                        ],

                        if (keterangan.isNotEmpty) ...[
                          _RingkasanCard(
                            label: 'Keterangan',
                            value: keterangan,
                          ),
                          const SizedBox(height: 12),
                        ],

                        if (namaLampiran.isNotEmpty) ...[
                          _RingkasanCard(
                            label: 'Lampiran PDF',
                            value: namaLampiran,
                          ),
                          const SizedBox(height: 12),
                        ],

                        // Info card: Durasi
                        _RingkasanCard(label: 'Durasi', value: durasiText),

                        const SizedBox(height: 32),

                        // Buttons
                        Row(
                          children: [
                            Expanded(
                              child: SizedBox(
                                height: 52,
                                child: OutlinedButton.icon(
                                  onPressed: _isSubmitting
                                      ? null
                                      : () => Navigator.pop(context),
                                  style: OutlinedButton.styleFrom(
                                    side: const BorderSide(
                                      color: Color(0xFFC62828),
                                      width: 1.5,
                                    ),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    backgroundColor: Colors.white,
                                  ),
                                  icon: const Icon(
                                    Icons.arrow_back_rounded,
                                    size: 22,
                                    color: Color(0xFFC62828),
                                  ),
                                  label: const Text(
                                    'Kembali',
                                    style: TextStyle(
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                      color: Color(0xFFC62828),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: SizedBox(
                                height: 52,
                                child: ElevatedButton.icon(
                                  onPressed: _isSubmitting
                                      ? null
                                      : () =>
                                            _konfirmasiSebelumSubmit(namaItem),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF0A6332),
                                    foregroundColor: Colors.white,
                                    elevation: 0,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                  ),
                                  icon: const Icon(
                                    Icons.arrow_forward_rounded,
                                    size: 22,
                                  ),
                                  label: _isSubmitting
                                      ? const SizedBox(
                                          width: 18,
                                          height: 18,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2,
                                            color: Colors.white,
                                          ),
                                        )
                                      : const Text(
                                          'Konfirmasi',
                                          style: TextStyle(
                                            fontSize: 18,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                ),
                              ),
                            ),
                          ],
                        ),

                        const SizedBox(height: 24),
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

class _RingkasanCard extends StatelessWidget {
  final String label;
  final String value;

  const _RingkasanCard({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F1),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0), width: 1.2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(
              fontSize: 14,
              color: Color(0xFF64748B),
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: const TextStyle(
              fontSize: 16,
              color: Color(0xFF1E293B),
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}
