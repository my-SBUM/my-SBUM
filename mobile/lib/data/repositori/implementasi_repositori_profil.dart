// Implementasi repository profil yang memetakan respons API autentikasi ke model aplikasi.

import 'package:flutter/foundation.dart';

import '../../model/profil_pengguna.dart';
import '../layanan/layanan_autentikasi.dart';

/// Repository profil untuk membaca dan memperbarui data akun melalui API.
class ProfileRepositoryImpl {
  const ProfileRepositoryImpl({this.authService = const AuthService()});

  static final ValueNotifier<UserProfile?> currentProfile =
      ValueNotifier<UserProfile?>(null);

  final AuthService authService;

  Future<UserProfile> getCurrentProfile() async {
    final profile = UserProfile.fromJson(await authService.getProfile());
    currentProfile.value = profile;
    return profile;
  }

  Future<UserProfile> updateProfile({
    required String name,
    required String email,
    required String phoneNumber,
  }) async {
    final profile = UserProfile.fromJson(
      await authService.updateProfile(
        name: name,
        email: email,
        phoneNumber: phoneNumber,
      ),
    );
    currentProfile.value = profile;
    return profile;
  }

  Future<UserProfile> updateProfilePicture({
    required List<int> bytes,
    required String fileName,
  }) async {
    final profile = UserProfile.fromJson(
      await authService.updateProfilePicture(bytes: bytes, fileName: fileName),
    );
    currentProfile.value = profile;
    return profile;
  }

  Future<void> changePassword({
    required String currentPassword,
    required String newPassword,
  }) => authService.changePassword(
    currentPassword: currentPassword,
    newPassword: newPassword,
  );
}
