// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_peralatan_api.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_ruangan_api.dart';
import 'package:my_sbum/data/layanan/layanan_aplikasi_simulasi.dart';

/// Keterangan kelas: CancelRequestDialog adalah class/widget utama yang menyediakan tanggung jawab sesuai file ini.
class CancelRequestDialog {
  const CancelRequestDialog._();

  static const Color _red = Color(0xFFD60812);
  static const Color _redSoft = Color(0xFFFCE8E8);
  static const Color _textDark = Color(0xFF1F1F1F);
  static const Color _textGrey = Color(0xFF757575);
  static const Color _border = Color(0xFFE5E7EB);
  static const Color _detailBg = Color(0xFFF9FAFC);

  /// Menampilkan notifikasi mengambang (floating toast) versi mobile.
  static void _tampilkanNotifMobile(
    BuildContext context, {
    required String pesan,
    bool isError = false,
  }) {
    final messenger = ScaffoldMessenger.of(context);
    messenger.hideCurrentSnackBar();
    messenger.showSnackBar(
      SnackBar(
        behavior: SnackBarBehavior.floating,
        backgroundColor: Colors.transparent,
        elevation: 0,
        margin: const EdgeInsets.fromLTRB(16, 0, 16, 20),
        duration: const Duration(seconds: 3),
        content: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          decoration: BoxDecoration(
            color: isError ? const Color(0xFFB91C1C) : const Color(0xFF0A6332),
            borderRadius: BorderRadius.circular(14),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.18),
                blurRadius: 12,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: Colors.white.withOpacity(0.2),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  isError ? Icons.error_outline_rounded : Icons.check_rounded,
                  color: Colors.white,
                  size: 18,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  pesan,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 13.5,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  /// Mengambil bagian tanggal saja jika string masih tergabung dengan pemisah "•".
  static String _formatTanggal(String raw) {
    final trimmed = raw.trim();
    if (trimmed.contains('•')) {
      return trimmed.split('•').first.trim();
    }
    return trimmed;
  }

  /// Mengambil bagian jam/waktu saja jika string masih tergabung dengan pemisah "•".
  static String _formatWaktu(String raw) {
    final trimmed = raw.trim();
    if (trimmed.contains('•')) {
      return trimmed.split('•').last.trim();
    }
    return trimmed;
  }

  /// Mengambil nama PIC saja jika string masih memuat "Penanggung jawab:".
  static String _formatPic(String raw) {
    final trimmed = raw.trim();
    if (trimmed.contains('•')) {
      return trimmed.split('•').first.trim();
    }
    return trimmed;
  }

  /// Menampilkan dialog konfirmasi pembatalan.
  ///
  /// [ruangan], [tanggal], [waktu], [pic], dan [picPhone] bersifat opsional.
  /// Kartu detail hanya tampil untuk data yang diisi.
  static Future<bool> show(
    BuildContext context, {
    required String requestId,
    String? ruangan,
    String? tanggal,
    String? waktu,
    String? pic,
    String? picPhone,
    bool? isRoomRequest,
  }) async {
    final formattedTanggal = tanggal != null ? _formatTanggal(tanggal) : null;
    final formattedWaktu = waktu != null ? _formatWaktu(waktu) : null;
    final formattedPic = pic != null ? _formatPic(pic) : null;
    final formattedPhone = picPhone?.trim();

    final details = <MapEntry<String, String>>[
      if (ruangan != null && ruangan.trim().isNotEmpty)
        MapEntry('Ruangan', ruangan.trim()),
      if (formattedTanggal != null && formattedTanggal.isNotEmpty)
        MapEntry('Tanggal', formattedTanggal),
      if (formattedWaktu != null && formattedWaktu.isNotEmpty)
        MapEntry('Waktu', formattedWaktu),
      if (formattedPic != null && formattedPic.isNotEmpty)
        MapEntry('PIC', formattedPic),
      if (formattedPhone != null && formattedPhone.isNotEmpty)
        MapEntry('No. HP PIC', formattedPhone),
    ];

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => Dialog(
        backgroundColor: Colors.transparent,
        elevation: 0,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24, vertical: 24),
        child: Container(
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(28),
            border: Border.all(color: _border),
            boxShadow: const [
              BoxShadow(
                color: Color(0x1F000000),
                blurRadius: 32,
                offset: Offset(0, 12),
              ),
            ],
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Ikon peringatan
                Container(
                  width: 52,
                  height: 52,
                  decoration: const BoxDecoration(
                    color: _redSoft,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.warning_amber_rounded,
                    color: _red,
                    size: 28,
                  ),
                ),
                const SizedBox(height: 18),

                // Judul
                const Text(
                  'Batalkan Peminjaman?',
                  style: TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w700,
                    color: _textDark,
                    letterSpacing: -0.3,
                  ),
                ),
                const SizedBox(height: 10),

                // Deskripsi
                const Text(
                  'Pengajuan yang sudah disetujui hingga tahap akhir '
                  '(Admin SBUM) tidak dapat dibatalkan secara mandiri. '
                  'Jika sudah terlanjur disetujui, silakan hubungi PIC '
                  'yang tertera di bawah ini.',
                  style: TextStyle(fontSize: 15, height: 1.5, color: _textGrey),
                ),

                // Kartu detail peminjaman
                if (details.isNotEmpty) ...[
                  const SizedBox(height: 20),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 18,
                      vertical: 14,
                    ),
                    decoration: BoxDecoration(
                      color: _detailBg,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: _border),
                    ),
                    child: Column(
                      children: [
                        for (int i = 0; i < details.length; i++) ...[
                          if (i > 0) const SizedBox(height: 14),
                          _DetailRow(
                            label: details[i].key,
                            value: details[i].value,
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 22),

                // Tombol aksi
                Row(
                  children: [
                    Expanded(
                      flex: 10,
                      child: SizedBox(
                        height: 52,
                        child: OutlinedButton(
                          onPressed: () => Navigator.pop(dialogContext, false),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF555555),
                            backgroundColor: Colors.white,
                            side: const BorderSide(color: _border, width: 1.3),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(26),
                            ),
                          ),
                          child: const Text(
                            'Tidak',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      flex: 13,
                      child: SizedBox(
                        height: 52,
                        child: ElevatedButton(
                          onPressed: () => Navigator.pop(dialogContext, true),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: _red,
                            foregroundColor: Colors.white,
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(26),
                            ),
                          ),
                          child: const Text(
                            'Batalkan',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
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
        ),
      ),
    );
    if (confirmed != true) return false;

    try {
      if (isRoomRequest == true) {
        await const ApiRoomRequestDataSource().cancel(requestId);
      } else if (isRoomRequest == false) {
        await const ApiEquipmentRequestDataSource().cancel(requestId);
      } else {
        await const MockAppService().cancelRequest(requestId);
      }
      if (!context.mounted) return false;
      _tampilkanNotifMobile(context, pesan: 'Pengajuan berhasil dibatalkan.');
      return true;
    } catch (error) {
      if (!context.mounted) return false;
      _tampilkanNotifMobile(
        context,
        pesan: 'Pembatalan gagal: $error',
        isError: true,
      );
      return false;
    }
  }
}

/// Keterangan kelas: _DetailRow adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _DetailRow extends StatelessWidget {
  final String label;
  final String value;

  const _DetailRow({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(
            fontSize: 15,
            color: CancelRequestDialog._textGrey,
          ),
        ),
        const SizedBox(width: 16),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.right,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w600,
              color: CancelRequestDialog._textDark,
            ),
          ),
        ),
      ],
    );
  }
}
