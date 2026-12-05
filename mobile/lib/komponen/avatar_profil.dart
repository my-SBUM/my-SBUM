import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/gambar_aplikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_profil.dart';
import 'package:my_sbum/model/profil_pengguna.dart';

class AvatarProfil extends StatefulWidget {
  const AvatarProfil({super.key, this.iconSize = 26});

  final double iconSize;

  @override
  State<AvatarProfil> createState() => _AvatarProfilState();
}

class _AvatarProfilState extends State<AvatarProfil> {
  late final Future<UserProfile> _profileFuture;

  @override
  void initState() {
    super.initState();
    _profileFuture = const ProfileRepositoryImpl().getCurrentProfile();
  }

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<UserProfile?>(
      valueListenable: ProfileRepositoryImpl.currentProfile,
      builder: (context, profile, _) {
        if (profile != null) return _buildAvatar(profile.avatarUrl);
        return FutureBuilder<UserProfile>(
          future: _profileFuture,
          builder: (context, profileSnapshot) =>
              _buildAvatar(profileSnapshot.data?.avatarUrl ?? ''),
        );
      },
    );
  }

  Widget _buildAvatar(String avatarUrl) {
    if (avatarUrl.isEmpty) {
      return ColoredBox(
        color: const Color(0xFFE2E8F0),
        child: Icon(
          Icons.person,
          color: const Color(0xFF0A6332),
          size: widget.iconSize,
        ),
      );
    }

    return AppImage(
      avatarUrl,
      key: ValueKey(avatarUrl),
      fit: BoxFit.cover,
      errorBuilder: (_, _, _) => ColoredBox(
        color: const Color(0xFFE2E8F0),
        child: Icon(
          Icons.person,
          color: const Color(0xFF0A6332),
          size: widget.iconSize,
        ),
      ),
    );
  }
}
