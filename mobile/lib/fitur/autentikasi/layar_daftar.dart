// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/data/layanan/layanan_autentikasi.dart';
import 'package:my_sbum/komponen/logo_aplikasi.dart';

/// Keterangan kelas: RegisterScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

/// Keterangan kelas: _RegisterScreenState adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _identifierController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmController = TextEditingController();
  bool _loading = false;
  bool _obscurePassword = true;
  bool _obscureConfirm = true;

  // State indikator syarat kata sandi
  bool _hasMinLength = false;
  bool _hasUppercase = false;
  bool _hasLowercase = false;
  bool _hasNumber = false;
  bool _hasSpecialChar = false;

  int get _passwordScore {
    int score = 0;
    if (_hasMinLength) score++;
    if (_hasUppercase) score++;
    if (_hasLowercase) score++;
    if (_hasNumber) score++;
    if (_hasSpecialChar) score++;
    return score;
  }

  String get _passwordStrengthLabel {
    final score = _passwordScore;
    if (score <= 2) return 'Tidak Aman';
    if (score == 3) return 'Kurang Aman';
    if (score == 4) return 'Aman';
    return 'Sangat Aman';
  }

  Color get _passwordStrengthColor {
    final score = _passwordScore;
    if (score <= 2) return const Color(0xFFDC2626); // Merah
    if (score == 3) return const Color(0xFFF59E0B); // Oranye
    if (score == 4) return const Color(0xFF65A30D); // Hijau muda / lime
    return const Color(0xFF00B159); // Hijau
  }

  @override
  void initState() {
    super.initState();
    _passwordController.addListener(_checkPasswordStrength);
  }

  void _checkPasswordStrength() {
    final text = _passwordController.text;
    final minLength = text.length >= 8;
    final uppercase = RegExp(r'[A-Z]').hasMatch(text);
    final lowercase = RegExp(r'[a-z]').hasMatch(text);
    final number = RegExp(r'[0-9]').hasMatch(text);
    final specialChar = RegExp(r'[!@#\$%\^&\*]').hasMatch(text);

    if (minLength != _hasMinLength ||
        uppercase != _hasUppercase ||
        lowercase != _hasLowercase ||
        number != _hasNumber ||
        specialChar != _hasSpecialChar) {
      setState(() {
        _hasMinLength = minLength;
        _hasUppercase = uppercase;
        _hasLowercase = lowercase;
        _hasNumber = number;
        _hasSpecialChar = specialChar;
      });
    } else if (text.isEmpty || text.length == 1) {
      // Trigger rebuild saat password baru diketik atau dihapus habis
      setState(() {});
    }
  }

  @override
  void dispose() {
    _passwordController.removeListener(_checkPasswordStrength);
    _nameController.dispose();
    _identifierController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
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

  Future<void> _register() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _loading = true);
    try {
      await const AuthService().register(
        name: _nameController.text.trim(),
        identifier: _identifierController.text.trim(),
        email: _emailController.text.trim(),
        phoneNumber: _phoneController.text.trim(),
        password: _passwordController.text,
        passwordConfirmation: _confirmController.text,
      );
      if (!mounted) return;
      _tampilkanNotifMobile(
        context,
        pesan: 'Pendaftaran berhasil. Silakan masuk.',
      );
      Navigator.pushNamedAndRemoveUntil(
        context,
        AppRoutes.login,
        (route) => false,
      );
    } catch (error) {
      if (!mounted) return;
      _tampilkanNotifMobile(
        context,
        pesan: 'Pendaftaran gagal: $error',
        isError: true,
      );
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    const primaryColor = Color(0xFF2E8B57);

    return AppScaffold(
      showBackground: false,
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
            children: [
              const SizedBox(height: 20),

              // Logo Aplikasi
              const Center(child: AppLogo(size: 70)),
              const SizedBox(height: 16),

              // Judul Header
              const Text(
                'Aplikasi peminjaman',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w500,
                  color: Colors.black87,
                ),
              ),
              const Text(
                'SBUM',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.bold,
                  color: primaryColor,
                ),
              ),
              const SizedBox(height: 28),

              // Form Input Field
              _buildFieldGroup(
                label: 'Nama lengkap',
                controller: _nameController,
                hintText: 'Sesuai KTM',
                prefixIcon: Icons.person_outline,
              ),

              _buildFieldGroup(
                label: 'NIM/NIP',
                controller: _identifierController,
                hintText: 'Nomor Induk Mahasiswa',
                prefixIcon: Icons.badge_outlined,
                keyboardType: TextInputType.number,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                validator: (value) {
                  if (value == null ||
                      !RegExp(r'^[0-9]+$').hasMatch(value.trim())) {
                    return 'NIM/NIP harus berupa angka';
                  }
                  return null;
                },
              ),

              _buildFieldGroup(
                label: 'Nomor HP',
                controller: _phoneController,
                hintText: '081234567890',
                prefixIcon: Icons.phone_outlined,
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                validator: (value) {
                  if (value == null ||
                      !RegExp(r'^[0-9]{8,15}$').hasMatch(value.trim())) {
                    return 'Masukkan nomor HP 8-15 digit';
                  }
                  return null;
                },
              ),

              _buildFieldGroup(
                label: 'Email',
                controller: _emailController,
                hintText: 'nama@kampus.ac.id',
                prefixIcon: Icons.email_outlined,
                keyboardType: TextInputType.emailAddress,
                validator: (value) {
                  if (value == null ||
                      !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$')
                          .hasMatch(value.trim())) {
                    return 'Masukkan email yang valid';
                  }
                  return null;
                },
              ),

              _buildFieldGroup(
                label: 'Password',
                controller: _passwordController,
                hintText: 'Minimal 8 karakter',
                prefixIcon: Icons.lock_outline,
                obscureText: _obscurePassword,
                customHelper: Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Bar & Status Kekuatan Kata Sandi
                      if (_passwordController.text.isNotEmpty) ...[
                        Row(
                          children: [
                            Expanded(
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: LinearProgressIndicator(
                                  value: _passwordScore / 5,
                                  minHeight: 6,
                                  backgroundColor: const Color(0xFFE2E8F0),
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    _passwordStrengthColor,
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Text(
                              _passwordStrengthLabel,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: _passwordStrengthColor,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                      ],
                      const Text(
                        'Kata sandi harus terdiri dari:',
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w500,
                          color: Color(0xFF334155),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _buildPasswordRule(
                                  text: 'Minimal 8 karakter',
                                  isValid: _hasMinLength,
                                ),
                                const SizedBox(height: 8),
                                _buildPasswordRule(
                                  text: 'Menggunakan huruf kapital (A-Z)',
                                  isValid: _hasUppercase,
                                ),
                                const SizedBox(height: 8),
                                _buildPasswordRule(
                                  text: 'Menggunakan huruf kecil (a-z)',
                                  isValid: _hasLowercase,
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _buildPasswordRule(
                                  text: 'Menggunakan angka (0-9)',
                                  isValid: _hasNumber,
                                ),
                                const SizedBox(height: 8),
                                _buildPasswordRule(
                                  text:
                                      'Menggunakan karakter khusus (!@#\$%^&*)',
                                  isValid: _hasSpecialChar,
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                suffixIcon: IconButton(
                  onPressed: () =>
                      setState(() => _obscurePassword = !_obscurePassword),
                  icon: Icon(
                    _obscurePassword
                        ? Icons.visibility_off_outlined
                        : Icons.visibility_outlined,
                    color: Colors.grey,
                  ),
                ),
                validator: (value) {
                  if (value == null ||
                      value.length < 8 ||
                      !RegExp(r'[A-Z]').hasMatch(value) ||
                      !RegExp(r'[a-z]').hasMatch(value) ||
                      !RegExp(r'[0-9]').hasMatch(value) ||
                      !RegExp(r'[!@#\$%\^&\*]').hasMatch(value)) {
                    return 'Kata sandi belum memenuhi semua syarat di bawah';
                  }
                  return null;
                },
              ),

              _buildFieldGroup(
                label: 'Konfirmasi password',
                controller: _confirmController,
                hintText: 'Ulangi password',
                prefixIcon: Icons.lock_outline,
                obscureText: _obscureConfirm,
                suffixIcon: IconButton(
                  onPressed: () =>
                      setState(() => _obscureConfirm = !_obscureConfirm),
                  icon: Icon(
                    _obscureConfirm
                        ? Icons.visibility_off_outlined
                        : Icons.visibility_outlined,
                    color: Colors.grey,
                  ),
                ),
                validator: (value) => value != _passwordController.text
                    ? 'Konfirmasi password tidak sama'
                    : null,
              ),

              const SizedBox(height: 12),

              // Tombol Daftar
              SizedBox(
                height: 52,
                child: ElevatedButton(
                  onPressed: _loading ? null : _register,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryColor,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(28),
                    ),
                    elevation: 0,
                  ),
                  child: _loading
                      ? const CircularProgressIndicator(color: Colors.white)
                      : const Text(
                          'DAFTAR',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                            letterSpacing: 1,
                          ),
                        ),
                ),
              ),

              const SizedBox(height: 16),

              // Link Ke Login
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Text(
                    'Sudah punya akun? ',
                    style: TextStyle(color: Colors.black87),
                  ),
                  GestureDetector(
                    onTap: () => Navigator.pushReplacementNamed(
                      context,
                      AppRoutes.login,
                    ),
                    child: const Text(
                      'Login',
                      style: TextStyle(
                        color: primaryColor,
                        fontWeight: FontWeight.bold,
                        decoration: TextDecoration.underline,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPasswordRule({required String text, required bool isValid}) {
    const activeColor = Color(0xFF00B159);
    final iconColor = isValid ? activeColor : const Color(0xFFCBD5E1);
    final textColor = isValid
        ? const Color(0xFF334155)
        : const Color(0xFF64748B);

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(top: 1),
          child: Icon(Icons.check_circle, size: 16, color: iconColor),
        ),
        const SizedBox(width: 6),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              fontSize: 11.5,
              color: textColor,
              fontWeight: isValid ? FontWeight.w500 : FontWeight.w400,
              height: 1.3,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildFieldGroup({
    required String label,
    required TextEditingController controller,
    required String hintText,
    required IconData prefixIcon,
    bool obscureText = false,
    TextInputType? keyboardType,
    List<TextInputFormatter>? inputFormatters,
    Widget? suffixIcon,
    String? helperText,
    Widget? customHelper,
    String? Function(String?)? validator,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: controller,
            obscureText: obscureText,
            keyboardType: keyboardType,
            inputFormatters: inputFormatters,
            validator:
                validator ??
                (value) => value == null || value.trim().isEmpty
                    ? 'Wajib diisi'
                    : null,
            decoration: InputDecoration(
              hintText: hintText,
              filled: true,
              fillColor: Colors.white,
              hintStyle: const TextStyle(
                color: Colors.black38,
                fontSize: 14,
                fontWeight: FontWeight.w600,
              ),
              prefixIcon: Icon(prefixIcon, color: Colors.grey, size: 20),
              suffixIcon: suffixIcon,
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 14,
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: Color(0xFFD0D0D0)),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(
                  color: Color(0xFF2E8B57),
                  width: 1.5,
                ),
              ),
              errorBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: Colors.redAccent),
              ),
              focusedErrorBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(
                  color: Color(0xFF2E8B57),
                  width: 1.5,
                ),
              ),
            ),
          ),
          if (customHelper != null)
            customHelper
          else if (helperText != null) ...[
            const SizedBox(height: 4),
            Text(
              helperText,
              style: TextStyle(fontSize: 12, color: Colors.grey[600]),
            ),
          ],
        ],
      ),
    );
  }
}
