// Penjelasan edukatif: Komponen UI yang dapat dipakai ulang agar tampilan dan interaksi antar layar tetap konsisten.

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/komponen/avatar_profil.dart';

/// Keterangan kelas: AppPageHeader adalah class/widget utama yang menyediakan tanggung jawab sesuai file ini.
class AppPageHeader extends StatelessWidget implements PreferredSizeWidget {
  const AppPageHeader({
    super.key,
    required this.title,
    this.onBack,
    this.trailing,
  });

  final String title;
  final VoidCallback? onBack;
  final Widget? trailing;

  @override
  Size get preferredSize => const Size.fromHeight(56);

  @override
  Widget build(BuildContext context) {
    // Tinggi status bar (ikon baterai, wifi, dll). Header ikut memakai
    // warna putih sampai ke bagian paling atas layar.
    final statusBarHeight = MediaQuery.of(context).padding.top;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.dark, // Android
        statusBarBrightness: Brightness.light, // iOS
      ),
      child: Material(
        color: Colors.white,
        child: Container(
          padding: EdgeInsets.fromLTRB(16, 8 + statusBarHeight, 16, 8),
          decoration: const BoxDecoration(
            border: Border(bottom: BorderSide(color: Color(0xFFE5E7EB))),
          ),
          child: Row(
            children: [
              Material(
                color: const Color(0xFFF3F4F6),
                shape: const CircleBorder(),
                child: InkWell(
                  customBorder: const CircleBorder(),
                  onTap: onBack ?? () => Navigator.maybePop(context),
                  child: const SizedBox(
                    width: 38,
                    height: 38,
                    child: Icon(
                      Icons.chevron_left_rounded,
                      size: 26,
                      color: Color(0xFF0F2D44),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF0F2D44),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              trailing ??
                  Container(
                    width: 42,
                    height: 42,
                    decoration: const BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: LinearGradient(
                        colors: [Color(0xFF64D587), Color(0xFF20693B)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: Color(0x26000000),
                          blurRadius: 4,
                          offset: Offset(0, 2),
                        ),
                      ],
                    ),
                    child: Material(
                      color: Colors.transparent,
                      shape: const CircleBorder(),
                      clipBehavior: Clip.antiAlias,
                      child: InkWell(
                        customBorder: const CircleBorder(),
                        onTap: () =>
                            Navigator.pushNamed(context, AppRoutes.profilSaya),
                        child: Padding(
                          padding: const EdgeInsets.all(2),
                          child: SizedBox(
                            width: 38,
                            height: 38,
                            child: ClipOval(child: const AvatarProfil()),
                          ),
                        ),
                      ),
                    ),
                  ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Header khusus untuk 4 halaman Detail & Pengajuan Peralatan.
/// Saat tombol back ditekan, tampilkan dialog peringatan terlebih dahulu
/// sebelum kembali ke tab Daftar Peralatan (index 2).
class HeaderDetailPeralatan extends StatelessWidget {
  const HeaderDetailPeralatan({super.key});

  Future<void> _konfirmasiKembali(BuildContext context) async {
    final bool? yakinKembali = await showDialog<bool>(
      context: context,
      barrierDismissible: true,
      builder: (dialogContext) {
        return AlertDialog(
          backgroundColor: Colors.white,
          surfaceTintColor: Colors.transparent,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(20),
          ),
          title: const Row(
            children: [
              Icon(
                Icons.warning_amber_rounded,
                color: Color(0xFFB45309),
                size: 26,
              ),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Kembali ke Daftar Peralatan?',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF0F2D44),
                  ),
                ),
              ),
            ],
          ),
          content: const Text(
            'Data pengajuan yang sudah diisi akan hilang jika Anda kembali sekarang. Yakin ingin keluar?',
            style: TextStyle(
              fontSize: 14,
              color: Color(0xFF475569),
              height: 1.45,
            ),
          ),
          actionsPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          actions: [
            OutlinedButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: Color(0xFFCBD5E1)),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: const Text(
                'Batal',
                style: TextStyle(
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF475569),
                ),
              ),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(dialogContext, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFC62828),
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: const Text(
                'Ya, Kembali',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ],
        );
      },
    );

    if (yakinKembali == true && context.mounted) {
      Navigator.pushNamedAndRemoveUntil(
        context,
        AppRoutes.home,
        (route) => false,
        arguments: 2,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return AppPageHeader(
      title: 'Detail Peralatan',
      onBack: () => _konfirmasiKembali(context),
    );
  }
}

/// Header khusus untuk halaman Detail & Pengajuan Ruangan.
/// Saat tombol back ditekan, tampilkan dialog peringatan terlebih dahulu
/// sebelum kembali ke tab Daftar Ruangan (index 1).
class HeaderDetailRuangan extends StatelessWidget {
  const HeaderDetailRuangan({super.key});

  Future<void> _konfirmasiKembali(BuildContext context) async {
    final bool? yakinKembali = await showDialog<bool>(
      context: context,
      barrierDismissible: true,
      builder: (dialogContext) {
        return AlertDialog(
          backgroundColor: Colors.white,
          surfaceTintColor: Colors.transparent,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(20),
          ),
          title: const Row(
            children: [
              Icon(
                Icons.warning_amber_rounded,
                color: Color(0xFFB45309),
                size: 26,
              ),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Kembali ke Daftar Ruangan?',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF0F2D44),
                  ),
                ),
              ),
            ],
          ),
          content: const Text(
            'Data pengajuan yang sudah diisi akan hilang jika Anda kembali sekarang. Yakin ingin keluar?',
            style: TextStyle(
              fontSize: 14,
              color: Color(0xFF475569),
              height: 1.45,
            ),
          ),
          actionsPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          actions: [
            OutlinedButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: Color(0xFFCBD5E1)),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: const Text(
                'Batal',
                style: TextStyle(
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF475569),
                ),
              ),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(dialogContext, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFC62828),
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: const Text(
                'Ya, Kembali',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ],
        );
      },
    );

    if (yakinKembali == true && context.mounted) {
      Navigator.pushNamedAndRemoveUntil(
        context,
        AppRoutes.home,
        (route) => false,
        arguments: 1, // Sesuaikan jika index tab Daftar Ruangan berbeda
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return AppPageHeader(
      title: 'Detail Ruangan',
      onBack: () => _konfirmasiKembali(context),
    );
  }
}
