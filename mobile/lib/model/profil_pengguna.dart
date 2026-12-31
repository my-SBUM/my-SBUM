// Penjelasan edukatif: Model data aplikasi; class di sini membawa nilai yang dipakai layar dan repository.

import 'package:my_sbum/data/layanan/konfigurasi_api.dart';

/// Keterangan kelas: UserProfile adalah class/widget utama yang menyediakan tanggung jawab sesuai file ini.
class UserProfile {
  const UserProfile({
    required this.name,
    required this.role,
    required this.phone,
    required this.email,
    required this.avatarUrl,
    this.passwordChangeCount = 0,
    this.passwordChangeRemaining = 2,
  });

  final String name;
  final String role;
  final String phone;
  final String email;
  final String avatarUrl;
  final int passwordChangeCount;
  final int passwordChangeRemaining;

  static String get _serverOrigin => ApiConfiguration.endpoint('').origin;

  static String _normalizeAvatar(String? raw) {
    final value = (raw ?? '').trim();
    if (value.isEmpty) return '';

    if (value.startsWith('data:image/') || value.startsWith('assets/')) {
      return value;
    }

    // Jika URL penuh dari Laravel (misal: http://localhost:8000/storage/profile-photos/abc.jpg)
    if (value.startsWith('http://') || value.startsWith('https://')) {
      final uri = Uri.tryParse(value);
      if (uri != null && uri.path.startsWith('/storage/')) {
        return '$_serverOrigin/api${uri.path}';
      }
      return value;
    }

    // Jika diawali '/' (misal: /storage/profile-photos/abc.jpg)
    if (value.startsWith('/')) {
      final apiPath = value.startsWith('/storage/') ? '/api$value' : value;
      return '$_serverOrigin$apiPath';
    }

    // Jika path relatif storage (misal: profile-photos/abc.jpg atau storage/profile-photos/abc.jpg)
    if (value.contains('/') && value.length < 300) {
      final cleanPath = value.startsWith('storage/') ? value : 'storage/$value';
      return '$_serverOrigin/api/$cleanPath';
    }

    // Jika string Base64 mentah dari database (tanpa header data:image/...)
    return 'data:image/jpeg;base64,$value';
  }

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    final name = json['name'];
    final role = json['role'];
    final phone = json['phone_number'];
    final email = json['email'];
    final avatar = json['profile_picture'];
    if (name is! String ||
        role is! String ||
        phone is! String ||
        email is! String) {
      throw const FormatException('Data profil dari server tidak lengkap.');
    }
    if (avatar != null && avatar is! String) {
      throw const FormatException('Foto profil dari server tidak valid.');
    }

    return UserProfile(
      name: name,
      role: role,
      phone: phone,
      email: email,
      avatarUrl: _normalizeAvatar(avatar as String?),
      passwordChangeCount: json['password_change_count'] is int
          ? json['password_change_count'] as int
          : 0,
      passwordChangeRemaining: json['password_change_remaining'] is int
          ? json['password_change_remaining'] as int
          : 2,
    );
  }
}
