// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/gambar_aplikasi.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_peralatan_api.dart';
import 'package:my_sbum/model/peralatan.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';

/// Keterangan kelas: KonfirmasiPengajuanPeralatanScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class KonfirmasiPengajuanPeralatanScreen extends StatefulWidget {
  const KonfirmasiPengajuanPeralatanScreen({super.key});

  @override
  State<KonfirmasiPengajuanPeralatanScreen> createState() =>
      _KonfirmasiPengajuanPeralatanScreenState();
}

/// Keterangan kelas: _KonfirmasiPengajuanPeralatanScreenState adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _KonfirmasiPengajuanPeralatanScreenState
    extends State<KonfirmasiPengajuanPeralatanScreen> {
  static const Color _ink = Color(0xFF1E293B);
  static const Color _muted = Color(0xFF64748B);
  static const Color _green = Color(0xFF0A6332);
  static const Color _red = Color(0xFFC62828);
  static const String _gambarCadangan =
      'assets/images/foto_lokal_01_0574d1235e.jpg';

  final _requestDataSource = const ApiEquipmentRequestDataSource();
  bool _isSubmitting = false;

  Future<void> _tampilkanDialogKonfirmasi(String namaPeralatan) async {
    bool setujuAturan = false;

    final bool? lanjutkan = await showDialog<bool>(
      context: context,
      barrierDismissible: true,
      builder: (dialogContext) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return Dialog(
              backgroundColor: Colors.white,
              surfaceTintColor: Colors.transparent,
              insetPadding: const EdgeInsets.symmetric(horizontal: 20),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(24),
              ),
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Header Icon + Judul
                    Row(
                      children: [
                        Container(
                          width: 40,
                          height: 40,
                          decoration: BoxDecoration(
                            color: const Color(0xFFDCFCE7),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.help_outline_rounded,
                            color: Color(0xFF15803D),
                            size: 24,
                          ),
                        ),
                        const SizedBox(width: 12),
                        const Expanded(
                          child: Text(
                            'Konfirmasi Peminjaman',
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                        ),
                      ],
                    ),

                    const SizedBox(height: 16),

                    // Pertanyaan Konfirmasi
                    Text(
                      'Apakah Anda yakin ingin mengajukan peminjaman peralatan "$namaPeralatan"?',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF334155),
                        height: 1.4,
                      ),
                    ),

                    const SizedBox(height: 14),

                    // Kotak Catatan Peringatan Kuning
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFEFCE8),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: const Color(0xFFFDE68A),
                          width: 1.2,
                        ),
                      ),
                      child: const Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(
                            Icons.warning_amber_rounded,
                            color: Color(0xFFB45309),
                            size: 20,
                          ),
                          SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Catatan: Peminjam wajib menjaga peralatan yang dipinjam agar tetap dalam kondisi baik, lengkap, dan mengembalikannya tepat waktu sesuai jadwal. Apabila terjadi kerusakan atau kehilangan akibat kelalaian, peminjam akan dikenakan sanksi sesuai peraturan yang berlaku.',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: Color(0xFF92400E),
                                height: 1.45,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 12),

                    // Kotak Checkbox Persetujuan
                    InkWell(
                      onTap: () {
                        setDialogState(() {
                          setujuAturan = !setujuAturan;
                        });
                      },
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 12,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: setujuAturan
                                ? const Color(0xFF86EFAC)
                                : const Color(0xFFE2E8F0),
                            width: 1.2,
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.center,
                          children: [
                            SizedBox(
                              width: 22,
                              height: 22,
                              child: Checkbox(
                                value: setujuAturan,
                                activeColor: _green,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                side: const BorderSide(
                                  color: Color(0xFF475569),
                                  width: 1.8,
                                ),
                                onChanged: (val) {
                                  setDialogState(() {
                                    setujuAturan = val ?? false;
                                  });
                                },
                              ),
                            ),
                            const SizedBox(width: 10),
                            const Expanded(
                              child: Text(
                                'Saya telah membaca, memahami, dan bersedia mematuhi seluruh catatan serta aturan peminjaman di atas.',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w700,
                                  color: _ink,
                                  height: 1.35,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),

                    const SizedBox(height: 16),

                    // Tombol Batal & Ya, Ajukan
                    Row(
                      children: [
                        Expanded(
                          child: SizedBox(
                            height: 46,
                            child: OutlinedButton(
                              onPressed: () =>
                                  Navigator.pop(dialogContext, false),
                              style: OutlinedButton.styleFrom(
                                backgroundColor: Colors.white,
                                side: const BorderSide(
                                  color: Color(0xFFCBD5E1),
                                  width: 1.3,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(14),
                                ),
                              ),
                              child: const Text(
                                'Batal',
                                style: TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w700,
                                  color: Color(0xFF475569),
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: SizedBox(
                            height: 46,
                            child: ElevatedButton(
                              onPressed: setujuAturan
                                  ? () => Navigator.pop(dialogContext, true)
                                  : null,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: _green,
                                foregroundColor: Colors.white,
                                disabledBackgroundColor: const Color(
                                  0xFFCBD5E1,
                                ),
                                disabledForegroundColor: Colors.white,
                                elevation: 0,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(14),
                                ),
                              ),
                              child: const Text(
                                'Ya, Ajukan',
                                style: TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );

    if (lanjutkan == true) {
      await _submit();
    }
  }

  Future<void> _submit() async {
    setState(() => _isSubmitting = true);
    try {
      final arguments = ModalRoute.of(context)?.settings.arguments;
      if (arguments is! Map) {
        throw const EquipmentRequestException(
          'Data pengajuan peralatan tidak ditemukan.',
        );
      }

      final equipment = arguments['peralatan'];
      final equipmentId = equipment is Peralatan
          ? equipment.idAlat
          : equipment is Map
          ? _integerValue(equipment['id_alat'])
          : null;
      final responsibleId = arguments['penanggungJawabId']?.toString();
      final activity = arguments['kegiatan']?.toString().trim();
      final date = _tanggalApi(arguments['tanggal']?.toString());
      final startTime = arguments['jamMulai']?.toString();
      final endTime = arguments['jamSelesai']?.toString();
      final quantity = _quantityValue(arguments['jumlahUnit']);

      if (equipmentId == null ||
          responsibleId == null ||
          responsibleId.isEmpty ||
          activity == null ||
          activity.isEmpty ||
          startTime == null ||
          endTime == null ||
          quantity == null) {
        throw const EquipmentRequestException(
          'Data pengajuan peralatan belum lengkap. Kembali ke formulir dan periksa kembali.',
        );
      }

      await _requestDataSource.submit(
        equipmentId: equipmentId,
        responsibleIdNumber: responsibleId,
        activity: activity,
        date: date,
        startTime: startTime,
        endTime: endTime,
        quantity: quantity,
        notes: arguments['keterangan']?.toString(),
      );
      if (!mounted) return;
      Navigator.pushNamedAndRemoveUntil(
        context,
        AppRoutes.pengajuanBerhasil,
        (route) => false,
      );
    } on EquipmentRequestException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Pengajuan gagal dikirim: $error')),
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  int? _integerValue(Object? value) {
    if (value is int) return value;
    return int.tryParse(value?.toString() ?? '');
  }

  int? _quantityValue(Object? value) {
    if (value is int) return value;
    final match = RegExp(r'^\s*(\d+)').firstMatch(value?.toString() ?? '');
    return int.tryParse(match?.group(1) ?? '');
  }

  String _tanggalApi(String? value) {
    final parts = value?.split('/');
    if (parts == null || parts.length != 3) {
      throw const EquipmentRequestException('Tanggal peminjaman tidak valid.');
    }

    final day = int.tryParse(parts[0]);
    final month = int.tryParse(parts[1]);
    final year = int.tryParse(parts[2]);
    if (day == null || month == null || year == null) {
      throw const EquipmentRequestException('Tanggal peminjaman tidak valid.');
    }
    final date = DateTime(year, month, day);
    if (date.year != year || date.month != month || date.day != day) {
      throw const EquipmentRequestException('Tanggal peminjaman tidak valid.');
    }
    return '${date.year.toString().padLeft(4, '0')}-'
        '${date.month.toString().padLeft(2, '0')}-'
        '${date.day.toString().padLeft(2, '0')}';
  }

  String _teks(Map data, String key) {
    final value = data[key]?.toString().trim();
    return (value == null || value.isEmpty) ? '-' : value;
  }

  @override
  Widget build(BuildContext context) {
    final details = ModalRoute.of(context)?.settings.arguments;
    final Map data = details is Map ? details : const <String, dynamic>{};

    // Data peralatan bisa berupa objek Peralatan atau Map.
    final item = data['peralatan'];
    String nama = 'Peralatan';
    String kode = '-';
    String gambar = _gambarCadangan;
    bool tersedia = true;
    if (item is Peralatan) {
      nama = item.nama;
      kode = item.kode;
      if ((item.gambar ?? '').isNotEmpty) gambar = item.gambar!;
      tersedia = item.tersedia;
    } else if (item is Map) {
      nama = item['nama']?.toString() ?? nama;
      kode = item['kode']?.toString() ?? kode;
      final g = item['gambar']?.toString();
      if (g != null && g.isNotEmpty) gambar = g;
    }

    final jamMulai = data['jamMulai']?.toString();
    final jamSelesai = data['jamSelesai']?.toString();
    final waktu = (jamMulai != null && jamSelesai != null)
        ? '$jamMulai - $jamSelesai'
        : '-';
    final durasi = data['durasiJam'] == null ? '-' : '${data['durasiJam']} jam';

    return AppScaffold(
      showBackground: true,
      body: Stack(
        children: [
          const AppPageBackgroundLayer(),
          SafeArea(
            top: false,
            child: Column(
              children: [
                const HeaderDetailPeralatan(),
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
                            _stepItem(
                              label: 'Cek Jadwal',
                              child: const Icon(
                                Icons.check_rounded,
                                color: Colors.white,
                                size: 20,
                              ),
                            ),
                            _stepItem(
                              label: 'Isi form',
                              child: const Icon(
                                Icons.check_rounded,
                                color: Colors.white,
                                size: 20,
                              ),
                            ),
                            _stepItem(
                              label: 'Konfirmasi',
                              child: const Text(
                                '3',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 18,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ],
                        ),

                        const SizedBox(height: 26),

                        // Item card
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
                                child: AppImage(
                                  gambar,
                                  width: 110,
                                  height: 100,
                                  fit: BoxFit.cover,
                                  errorBuilder: (context, error, stackTrace) {
                                    return Container(
                                      width: 110,
                                      height: 100,
                                      color: Colors.grey.shade300,
                                      child: const Icon(
                                        Icons.image_not_supported,
                                      ),
                                    );
                                  },
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      nama,
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.w800,
                                        color: _ink,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      'Kode : $kode',
                                      style: const TextStyle(
                                        fontSize: 14,
                                        color: _muted,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    _statusBadge(tersedia),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 24),

                        const Text(
                          'Detail Pengajuan :',
                          style: TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),

                        const SizedBox(height: 16),

                        _infoCard('Nama Kegiatan', _teks(data, 'kegiatan')),
                        const SizedBox(height: 12),
                        _infoCard(
                          'Nama Penanggung Jawab',
                          _teks(data, 'penanggungJawab'),
                        ),
                        const SizedBox(height: 12),
                        _infoCard('Tanggal Peminjaman', _teks(data, 'tanggal')),
                        const SizedBox(height: 12),
                        _infoCard('Waktu Peminjaman', waktu),
                        const SizedBox(height: 12),
                        _infoCard('Durasi Peminjaman', durasi),
                        const SizedBox(height: 12),
                        _infoCard('Jumlah Stok', _teks(data, 'jumlahUnit')),
                        const SizedBox(height: 12),
                        _infoCard('Keterangan', _teks(data, 'keterangan')),

                        const SizedBox(height: 32),

                        // Buttons
                        Row(
                          children: [
                            Expanded(
                              child: SizedBox(
                                height: 52,
                                child: OutlinedButton.icon(
                                  onPressed: () => Navigator.pop(context),
                                  style: OutlinedButton.styleFrom(
                                    side: const BorderSide(
                                      color: _red,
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
                                    color: _red,
                                  ),
                                  label: const Text(
                                    'Kembali',
                                    style: TextStyle(
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                      color: _red,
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
                                      : () => _tampilkanDialogKonfirmasi(nama),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: _green,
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
                                          'Konfirmasi Pengajuan',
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

  // ---------- Komponen kecil ----------

  Widget _stepItem({required String label, required Widget child}) {
    return Expanded(
      child: Column(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: const BoxDecoration(
              color: _green,
              shape: BoxShape.circle,
            ),
            child: Center(child: child),
          ),
          const SizedBox(height: 8),
          Text(
            label,
            style: const TextStyle(
              fontSize: 14,
              color: _ink,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _statusBadge(bool tersedia) {
    final fg = tersedia ? const Color(0xFF15803D) : const Color(0xFFB91C1C);
    final bg = tersedia ? const Color(0xFFDCFCE7) : const Color(0xFFFEE2E2);
    final dot = tersedia ? const Color(0xFF16A34A) : const Color(0xFFDC2626);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          CircleAvatar(radius: 5, backgroundColor: dot),
          const SizedBox(width: 6),
          Text(
            tersedia ? 'Tersedia' : 'Tidak Tersedia',
            style: TextStyle(
              color: fg,
              fontWeight: FontWeight.w800,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoCard(String label, String value) {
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
              color: _muted,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: const TextStyle(
              fontSize: 16,
              color: _ink,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}
