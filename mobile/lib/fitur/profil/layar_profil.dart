// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:my_sbum/komponen/gambar_aplikasi.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_profil.dart';
import 'package:my_sbum/fitur/aksi/layar_keluar.dart';
import 'package:my_sbum/model/profil_pengguna.dart';

/// Keterangan kelas: _C adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _C {
  static const green = Color(0xFF2E9451);
  static const greenDark = Color(0xFF0A6332);
  static const greenSoft = Color(0xFFDDF7E7);
  static const red = Color(0xFFE53935);
  static const redSoft = Color(0xFFFEE2E2);
  static const text = Color(0xFF1E293B);
  static const muted = Color(0xFF64748B);
  static const border = Color(0xFFE2E8F0);
}

/// Keterangan kelas: ProfilSayaScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class ProfilSayaScreen extends StatefulWidget {
  const ProfilSayaScreen({super.key});

  @override
  State<ProfilSayaScreen> createState() => _ProfilSayaScreenState();
}

class _ProfilSayaScreenState extends State<ProfilSayaScreen> {
  final _repository = const ProfileRepositoryImpl();
  final _imagePicker = ImagePicker();
  late Future<UserProfile> _profileFuture;
  bool _isUploadingPhoto = false;
  int _avatarCacheKey = DateTime.now().millisecondsSinceEpoch;

  @override
  void initState() {
    super.initState();
    _profileFuture = _repository.getCurrentProfile();
  }

  void _tampilkanNotifMobile(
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
                color: Colors.black.withValues(alpha: 0.18),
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
                  color: Colors.white.withValues(alpha: 0.2),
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

  Future<void> _editProfile(UserProfile profile) async {
    final result = await Navigator.pushNamed<dynamic>(
      context,
      AppRoutes.ubahProfil,
      arguments: profile,
    );
    if (mounted && result is UserProfile) {
      setState(() {
        _avatarCacheKey = DateTime.now().millisecondsSinceEpoch;
        _profileFuture = Future.value(result);
      });
    }
  }

  Future<void> _pickProfilePicture() async {
    if (_isUploadingPhoto) return;
    try {
      final image = await _imagePicker.pickImage(
        source: ImageSource.gallery,
        maxWidth: 1200,
        imageQuality: 85,
      );
      if (image == null || !mounted) return;
      setState(() {
        _isUploadingPhoto = true;
      });
      final updatedProfile = await _repository.updateProfilePicture(
        bytes: await image.readAsBytes(),
        fileName: image.name,
      );
      if (!mounted) return;
      setState(() {
        _avatarCacheKey = DateTime.now().millisecondsSinceEpoch;
        _profileFuture = Future.value(updatedProfile);
      });
      _tampilkanNotifMobile(context, pesan: 'Foto profil berhasil diperbarui.');
    } catch (error) {
      if (!mounted) return;
      _tampilkanNotifMobile(
        context,
        pesan: 'Gagal memperbarui foto profil: $error',
        isError: true,
      );
    } finally {
      if (mounted) {
        setState(() {
          _isUploadingPhoto = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<UserProfile>(
      future: _profileFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return _buildStatusPage(
            const CircularProgressIndicator(color: _C.green),
          );
        }
        if (snapshot.hasError || !snapshot.hasData) {
          return _buildStatusPage(
            Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Text('Profil tidak dapat dimuat.'),
                const SizedBox(height: 12),
                OutlinedButton(
                  onPressed: () {
                    setState(() {
                      _profileFuture = _repository.getCurrentProfile();
                    });
                  },
                  child: const Text('Coba lagi'),
                ),
              ],
            ),
          );
        }
        return _buildProfile(context, snapshot.data!);
      },
    );
  }

  Widget _buildStatusPage(Widget content) {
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
                const AppPageHeader(title: 'Profil Saya'),
                Expanded(child: Center(child: content)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProfile(BuildContext context, UserProfile profile) {
    final resolvedAvatarUrl = profile.avatarUrl.startsWith('http')
        ? '${profile.avatarUrl}${profile.avatarUrl.contains('?') ? '&' : '?'}t=$_avatarCacheKey'
        : profile.avatarUrl;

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
                const AppPageHeader(title: 'Profil Saya'),
                Expanded(
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        // ---------- KARTU PROFIL ----------
                        Container(
                          padding: const EdgeInsets.fromLTRB(20, 28, 20, 24),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(24),
                            border: Border.all(color: _C.border),
                            boxShadow: const [
                              BoxShadow(
                                color: Color(0x12000000),
                                blurRadius: 18,
                                offset: Offset(0, 6),
                              ),
                            ],
                          ),
                          child: Column(
                            children: [
                              // Avatar dengan ring gradasi + tombol edit
                              SizedBox(
                                width: 132,
                                height: 132,
                                child: Stack(
                                  children: [
                                    Container(
                                      width: 132,
                                      height: 132,
                                      padding: const EdgeInsets.all(4),
                                      decoration: const BoxDecoration(
                                        shape: BoxShape.circle,
                                        gradient: LinearGradient(
                                          colors: [
                                            Color(0xFF64D587),
                                            Color(0xFF20693B),
                                          ],
                                          begin: Alignment.topLeft,
                                          end: Alignment.bottomRight,
                                        ),
                                      ),
                                      child: Container(
                                        padding: const EdgeInsets.all(3),
                                        decoration: const BoxDecoration(
                                          color: Colors.white,
                                          shape: BoxShape.circle,
                                        ),
                                        child: ClipOval(
                                          child: profile.avatarUrl.isEmpty
                                              ? Container(
                                                  color: const Color(
                                                    0xFFE2E8F0,
                                                  ),
                                                  child: const Icon(
                                                    Icons.person_rounded,
                                                    size: 60,
                                                    color: _C.green,
                                                  ),
                                                )
                                              : AppImage(
                                                  resolvedAvatarUrl,
                                                  key: ValueKey(
                                                    resolvedAvatarUrl,
                                                  ),
                                                  fit: BoxFit.cover,
                                                  errorBuilder: (_, _, _) =>
                                                      Container(
                                                        color: const Color(
                                                          0xFFE2E8F0,
                                                        ),
                                                        child: const Icon(
                                                          Icons.person_rounded,
                                                          size: 60,
                                                          color: _C.green,
                                                        ),
                                                      ),
                                                ),
                                        ),
                                      ),
                                    ),
                                    Positioned(
                                      right: 2,
                                      bottom: 2,
                                      child: Material(
                                        color: _C.green,
                                        shape: const CircleBorder(
                                          side: BorderSide(
                                            color: Colors.white,
                                            width: 3,
                                          ),
                                        ),
                                        elevation: 2,
                                        child: InkWell(
                                          customBorder: const CircleBorder(),
                                          onTap: _pickProfilePicture,
                                          child: Padding(
                                            padding: const EdgeInsets.all(9),
                                            child: _isUploadingPhoto
                                                ? const SizedBox(
                                                    width: 18,
                                                    height: 18,
                                                    child:
                                                        CircularProgressIndicator(
                                                          strokeWidth: 2,
                                                          color: Colors.white,
                                                        ),
                                                  )
                                                : const Icon(
                                                    Icons.camera_alt_rounded,
                                                    size: 18,
                                                    color: Colors.white,
                                                  ),
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 16),

                              // Nama
                              Text(
                                profile.name,
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                  fontSize: 22,
                                  fontWeight: FontWeight.w800,
                                  color: _C.text,
                                  letterSpacing: -0.4,
                                ),
                              ),
                              const SizedBox(height: 10),

                              // Badge peran
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 14,
                                  vertical: 6,
                                ),
                                decoration: BoxDecoration(
                                  color: _C.greenSoft,
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(
                                      Icons.verified_rounded,
                                      size: 15,
                                      color: _C.green,
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      profile.role,
                                      style: const TextStyle(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.w700,
                                        color: _C.greenDark,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 26),

                        // ---------- INFORMASI AKUN ----------
                        const _SectionLabel('INFORMASI AKUN'),
                        Container(
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: _C.border),
                            boxShadow: const [
                              BoxShadow(
                                color: Color(0x0A000000),
                                blurRadius: 10,
                                offset: Offset(0, 3),
                              ),
                            ],
                          ),
                          child: Column(
                            children: [
                              _InfoRow(
                                icon: Icons.phone_iphone_rounded,
                                label: 'No. Telepon',
                                value: profile.phone,
                              ),
                              const Divider(
                                height: 1,
                                indent: 66,
                                color: _C.border,
                              ),
                              _InfoRow(
                                icon: Icons.mail_outline_rounded,
                                label: 'Email',
                                value: profile.email,
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 26),

                        _ActionTile(
                          icon: Icons.edit_outlined,
                          title: 'Edit Profil',
                          subtitle: 'Ubah nama, email, dan nomor telepon',
                          color: _C.green,
                          onTap: () => _editProfile(profile),
                        ),

                        const SizedBox(height: 26),

                        // ---------- PENGATURAN ----------
                        const _SectionLabel('KEAMANAN'),
                        _ActionTile(
                          icon: Icons.shield_outlined,
                          title: 'Ubah Password',
                          subtitle: 'Perbarui kata sandi akun Anda',
                          color: _C.green,
                          onTap: () => Navigator.pushNamed(
                            context,
                            AppRoutes.ubahPassword,
                          ),
                        ),

                        const SizedBox(height: 24),

                        // ---------- KELUAR ----------
                        SizedBox(
                          height: 52,
                          child: OutlinedButton.icon(
                            onPressed: () =>
                                LogoutDialogPage.showAndLogout(context),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: _C.red,
                              backgroundColor: _C.redSoft.withValues(
                                alpha: 0.5,
                              ),
                              side: const BorderSide(color: _C.red, width: 1.2),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(16),
                              ),
                            ),
                            icon: const Icon(Icons.logout_rounded, size: 20),
                            label: const Text(
                              'Keluar',
                              style: TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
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

/// Keterangan kelas: _SectionLabel adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _SectionLabel extends StatelessWidget {
  final String text;

  const _SectionLabel(this.text);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, bottom: 10),
      child: Text(
        text,
        style: const TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w800,
          letterSpacing: 1.1,
          color: _C.muted,
        ),
      ),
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
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: _C.greenSoft,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, size: 20, color: _C.green),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: const TextStyle(fontSize: 12, color: _C.muted),
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: _C.text,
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

/// Keterangan kelas: _ActionTile adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _ActionTile extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  final Color color;
  final VoidCallback onTap;

  const _ActionTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: _C.border),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0A000000),
            blurRadius: 10,
            offset: Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(18),
        child: InkWell(
          borderRadius: BorderRadius.circular(18),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(icon, size: 20, color: color),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: _C.text,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        subtitle,
                        style: const TextStyle(fontSize: 12, color: _C.muted),
                      ),
                    ],
                  ),
                ),
                const Icon(
                  Icons.chevron_right_rounded,
                  size: 22,
                  color: Color(0xFF94A3B8),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
