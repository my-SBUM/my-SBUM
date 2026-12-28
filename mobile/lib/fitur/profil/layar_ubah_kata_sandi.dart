// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_profil.dart';

/// Keterangan kelas: UbahPasswordScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class UbahPasswordScreen extends StatefulWidget {
  const UbahPasswordScreen({super.key});

  @override
  State<UbahPasswordScreen> createState() => _UbahPasswordScreenState();
}

/// Keterangan kelas: _UbahPasswordScreenState adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _UbahPasswordScreenState extends State<UbahPasswordScreen> {
  // Controllers
  late TextEditingController _passwordLamaController;
  late TextEditingController _passwordBaruController;
  late TextEditingController _konfirmasiPasswordController;

  // State
  bool _obscurePasswordLama = true;
  bool _obscurePasswordBaru = true;
  bool _obscureKonfirmasiPassword = true;
  bool _isPasswordLamaFilled = false;
  bool _isPasswordBaruFilled = false;
  bool _isKonfirmasiPasswordFilled = false;
  bool _isSaving = false;
  int _passwordChangeRemaining = 2;

  // Warna
  static const Color primaryGreen = Color(0xFF0A6332);
  static const Color textDark = Color(0xFF1E293B);
  static const Color textGrey = Color(0xFF64748B);
  static const Color borderColor = Color(0xFFE2E8F0);
  static const Color errorRed = Color(0xFFDC2626);
  static const Color inactiveCheck = Color(0xFFCBD5E1);

  @override
  void initState() {
    super.initState();
    _passwordLamaController = TextEditingController();
    _passwordBaruController = TextEditingController();
    _konfirmasiPasswordController = TextEditingController();
    _loadPasswordLimit();

    _passwordLamaController.addListener(() {
      setState(() {
        _isPasswordLamaFilled = _passwordLamaController.text.isNotEmpty;
      });
    });

    _passwordBaruController.addListener(() {
      setState(() {
        _isPasswordBaruFilled = _passwordBaruController.text.isNotEmpty;
      });
    });

    _konfirmasiPasswordController.addListener(() {
      setState(() {
        _isKonfirmasiPasswordFilled =
            _konfirmasiPasswordController.text.isNotEmpty;
      });
    });
  }

  Future<void> _loadPasswordLimit() async {
    try {
      final profile = await const ProfileRepositoryImpl().getCurrentProfile();
      if (!mounted) return;
      setState(() {
        _passwordChangeRemaining = profile.passwordChangeRemaining;
      });
    } catch (_) {
      // Tetap gunakan batas aman maksimal 2 sampai server diverifikasi.
    }
  }

  @override
  void dispose() {
    _passwordLamaController.dispose();
    _passwordBaruController.dispose();
    _konfirmasiPasswordController.dispose();
    super.dispose();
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
            color: isError ? const Color(0xFFB91C1C) : primaryGreen,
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

  // Indikator aturan keamanan password baru
  bool get _hasMinLength => _passwordBaruController.text.length >= 8;
  bool get _hasUppercase =>
      RegExp(r'[A-Z]').hasMatch(_passwordBaruController.text);
  bool get _hasLowercase =>
      RegExp(r'[a-z]').hasMatch(_passwordBaruController.text);
  bool get _hasNumber => RegExp(r'\d').hasMatch(_passwordBaruController.text);
  bool get _hasSpecialChar =>
      RegExp(r'[!@#\$%\^&\*]').hasMatch(_passwordBaruController.text);

  int get _strengthScore {
    int score = 0;
    if (_hasMinLength) score++;
    if (_hasUppercase) score++;
    if (_hasLowercase) score++;
    if (_hasNumber) score++;
    if (_hasSpecialChar) score++;
    return score;
  }

  ({String label, Color color, double progress}) get _passwordStrength {
    if (!_isPasswordBaruFilled) {
      return (label: '', color: inactiveCheck, progress: 0.0);
    }
    final score = _strengthScore;
    if (score <= 2) {
      return (label: 'Tidak Aman', color: errorRed, progress: 0.25);
    } else if (score == 3) {
      return (
        label: 'Kurang Aman',
        color: const Color(0xFFF59E0B),
        progress: 0.5,
      );
    } else if (score == 4) {
      return (label: 'Aman', color: const Color(0xFF16A34A), progress: 0.75);
    } else {
      return (label: 'Sangat Aman', color: primaryGreen, progress: 1.0);
    }
  }

  bool get _isSameAsOldPassword =>
      _isPasswordLamaFilled &&
      _isPasswordBaruFilled &&
      _passwordBaruController.text == _passwordLamaController.text;

  // Check apakah semua form terisi dan memenuhi seluruh aturan keamanan
  bool get _isFormValid =>
      _passwordChangeRemaining > 0 &&
      _isPasswordLamaFilled &&
      _isPasswordBaruFilled &&
      _isKonfirmasiPasswordFilled &&
      !_isSameAsOldPassword &&
      _hasMinLength &&
      _hasUppercase &&
      _hasLowercase &&
      _hasNumber &&
      _hasSpecialChar &&
      _passwordBaruController.text == _konfirmasiPasswordController.text;

  Future<void> _saveChanges() async {
    if (_passwordChangeRemaining <= 0) {
      _showError(
        'Batas penggantian kata sandi maksimal 2 kali telah tercapai.',
      );
      return;
    }
    if (!_isPasswordLamaFilled) {
      _showError('Password lama wajib diisi.');
      return;
    }
    if (_passwordBaruController.text == _passwordLamaController.text) {
      _showError('Password baru harus berbeda dari password lama.');
      return;
    }
    if (!_hasMinLength ||
        !_hasUppercase ||
        !_hasLowercase ||
        !_hasNumber ||
        !_hasSpecialChar) {
      _showError('Password baru belum memenuhi seluruh kriteria keamanan.');
      return;
    }
    if (_passwordBaruController.text != _konfirmasiPasswordController.text) {
      _showError('Konfirmasi password tidak sama.');
      return;
    }
    setState(() => _isSaving = true);
    try {
      await const ProfileRepositoryImpl().changePassword(
        currentPassword: _passwordLamaController.text,
        newPassword: _passwordBaruController.text,
      );
      if (!mounted) return;
      _tampilkanNotifMobile(context, pesan: 'Password berhasil diubah.');
      Navigator.pop(context);
    } catch (error) {
      if (!mounted) return;
      _showError('Gagal mengubah password: $error');
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  void _showError(String message) {
    _tampilkanNotifMobile(context, pesan: message, isError: true);
  }

  @override
  Widget build(BuildContext context) {
    final strength = _passwordStrength;

    // Header ditaruh di dalam Column (bukan appBar) supaya konten
    // tidak menabrak header, sama seperti halaman Profil Saya.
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
                const AppPageHeader(title: 'Ubah Password'),
                Expanded(
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // --- HEADER SECTION ---
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: borderColor),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Ubah Password',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w800,
                                  color: textDark,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                'Masukkan password lama dan buat password baru yang kuat. '
                                'Password baru harus berbeda dari 2 password sebelumnya. '
                                'Sisa penggantian: $_passwordChangeRemaining dari 2 kali.',
                                style: TextStyle(
                                  fontSize: 13,
                                  color: textGrey,
                                  height: 1.4,
                                ),
                              ),
                              const SizedBox(height: 20),

                              // PASSWORD LAMA
                              const Text(
                                'PASSWORD LAMA',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: textGrey,
                                  letterSpacing: 0.5,
                                ),
                              ),
                              const SizedBox(height: 10),
                              _buildPasswordField(
                                controller: _passwordLamaController,
                                placeholder: 'Masukkan password lama',
                                obscure: _obscurePasswordLama,
                                isFilled: _isPasswordLamaFilled,
                                onToggleObscure: () {
                                  setState(() {
                                    _obscurePasswordLama =
                                        !_obscurePasswordLama;
                                  });
                                },
                              ),
                              const SizedBox(height: 24),

                              // PASSWORD BARU
                              const Text(
                                'PASSWORD BARU',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: textGrey,
                                  letterSpacing: 0.5,
                                ),
                              ),
                              const SizedBox(height: 10),
                              _buildPasswordField(
                                controller: _passwordBaruController,
                                placeholder: 'Minimal 8 karakter',
                                obscure: _obscurePasswordBaru,
                                isFilled: _isPasswordBaruFilled,
                                onToggleObscure: () {
                                  setState(() {
                                    _obscurePasswordBaru =
                                        !_obscurePasswordBaru;
                                  });
                                },
                              ),
                              if (_isPasswordBaruFilled) ...[
                                const SizedBox(height: 10),
                                Row(
                                  children: [
                                    Expanded(
                                      child: ClipRRect(
                                        borderRadius: BorderRadius.circular(4),
                                        child: LinearProgressIndicator(
                                          value: strength.progress,
                                          minHeight: 6,
                                          backgroundColor: const Color(
                                            0xFFE2E8F0,
                                          ),
                                          valueColor:
                                              AlwaysStoppedAnimation<Color>(
                                                strength.color,
                                              ),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Text(
                                      strength.label,
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w700,
                                        color: strength.color,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                              if (_isSameAsOldPassword) ...[
                                const SizedBox(height: 8),
                                const Text(
                                  'Password baru tidak boleh sama dengan password lama.',
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: errorRed,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                              const SizedBox(height: 14),

                              // INDIKATOR KRITERIA PASSWORD
                              const Text(
                                'Kata sandi harus terdiri dari:',
                                style: TextStyle(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w600,
                                  color: textDark,
                                ),
                              ),
                              const SizedBox(height: 10),
                              Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        _buildRequirementItem(
                                          'Minimal 8 karakter',
                                          _hasMinLength,
                                        ),
                                        const SizedBox(height: 8),
                                        _buildRequirementItem(
                                          'Menggunakan huruf kapital (A-Z)',
                                          _hasUppercase,
                                        ),
                                        const SizedBox(height: 8),
                                        _buildRequirementItem(
                                          'Menggunakan huruf kecil (a-z)',
                                          _hasLowercase,
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        _buildRequirementItem(
                                          'Menggunakan angka (0-9)',
                                          _hasNumber,
                                        ),
                                        const SizedBox(height: 8),
                                        _buildRequirementItem(
                                          'Menggunakan karakter khusus (!@#\$%^&*)',
                                          _hasSpecialChar,
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 24),

                              // KONFIRMASI PASSWORD BARU
                              const Text(
                                'KONFIRMASI PASSWORD BARU',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: textGrey,
                                  letterSpacing: 0.5,
                                ),
                              ),
                              const SizedBox(height: 10),
                              _buildPasswordField(
                                controller: _konfirmasiPasswordController,
                                placeholder: 'Masukkan ulang password',
                                obscure: _obscureKonfirmasiPassword,
                                isFilled: _isKonfirmasiPasswordFilled,
                                onToggleObscure: () {
                                  setState(() {
                                    _obscureKonfirmasiPassword =
                                        !_obscureKonfirmasiPassword;
                                  });
                                },
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 12),
                  child: Column(
                    children: [
                      SizedBox(
                        width: double.infinity,
                        height: 48,
                        child: OutlinedButton(
                          onPressed: () => Navigator.pop(context),
                          style: OutlinedButton.styleFrom(
                            side: const BorderSide(
                              color: borderColor,
                              width: 1.2,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            backgroundColor: const Color.fromARGB(
                              255,
                              255,
                              2,
                              2,
                            ),
                          ),
                          child: const Text(
                            'Batal',
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: Color.fromARGB(255, 255, 255, 255),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      SizedBox(
                        width: double.infinity,
                        height: 48,
                        child: ElevatedButton.icon(
                          onPressed: _isFormValid && !_isSaving
                              ? _saveChanges
                              : null,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: _isFormValid
                                ? primaryGreen
                                : Colors.grey,
                            disabledBackgroundColor: Colors.grey.shade300,
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          icon: Icon(
                            Icons.check_rounded,
                            size: 20,
                            color: _isFormValid
                                ? Colors.white
                                : Colors.grey.shade600,
                          ),
                          label: _isSaving
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : Text(
                                  'Simpan Perubahan',
                                  style: TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w800,
                                    color: _isFormValid
                                        ? Colors.white
                                        : Colors.grey.shade600,
                                  ),
                                ),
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
    );
  }

  Widget _buildRequirementItem(String text, bool isMet) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(top: 1),
          child: Container(
            width: 16,
            height: 16,
            decoration: BoxDecoration(
              color: isMet ? primaryGreen : inactiveCheck,
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.check_rounded,
              size: 11,
              color: Colors.white,
            ),
          ),
        ),
        const SizedBox(width: 7),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              fontSize: 11.5,
              color: isMet ? primaryGreen : textGrey,
              fontWeight: isMet ? FontWeight.w600 : FontWeight.w500,
              height: 1.3,
            ),
          ),
        ),
      ],
    );
  }

  // Widget untuk password field
  Widget _buildPasswordField({
    required TextEditingController controller,
    required String placeholder,
    required bool obscure,
    required bool isFilled,
    required VoidCallback onToggleObscure,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: borderColor, width: 1.2),
      ),
      child: Row(
        children: [
          // Icon bullet
          Padding(
            padding: const EdgeInsets.only(left: 14),
            child: Container(
              width: 8,
              height: 8,
              decoration: const BoxDecoration(
                color: primaryGreen,
                shape: BoxShape.circle,
              ),
            ),
          ),
          const SizedBox(width: 12),

          // TextField
          Expanded(
            child: TextField(
              controller: controller,
              obscureText: obscure,
              style: const TextStyle(
                fontSize: 14,
                color: textDark,
                fontWeight: FontWeight.w600,
              ),
              decoration: InputDecoration(
                hintText: placeholder,
                hintStyle: const TextStyle(
                  fontSize: 14,
                  color: textGrey,
                  fontWeight: FontWeight.w500,
                ),
                border: InputBorder.none,
                contentPadding: const EdgeInsets.symmetric(
                  vertical: 14,
                  horizontal: 0,
                ),
              ),
            ),
          ),

          // Toggle button
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: GestureDetector(
              onTap: onToggleObscure,
              child: Container(
                width: 24,
                height: 24,
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Icon(
                  obscure
                      ? Icons.visibility_off_rounded
                      : Icons.visibility_rounded,
                  size: 16,
                  color: textGrey,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
