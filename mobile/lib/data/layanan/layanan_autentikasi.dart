import 'dart:async';
import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import 'konfigurasi_api.dart';

class AuthException implements Exception {
  const AuthException(this.message);
  final String message;

  @override
  String toString() => message;
}

class AuthService {
  const AuthService();
  static const _storage = FlutterSecureStorage();

  Future<void> requestPasswordReset(String email) async {
    final response = await _send('forgot-password', data: {'email': email});
    if (response.statusCode == 429) {
      throw const AuthException(
        'Terlalu banyak permintaan. Coba lagi beberapa menit kemudian.',
      );
    }
    if (response.statusCode != 200) _throwResponseError(response);
  }

  Future<void> register({
    required String name,
    required String identifier,
    required String email,
    required String phoneNumber,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _send(
      'register',
      data: {
        'name': name,
        'id_number': identifier,
        'email': email,
        'phone_number': phoneNumber,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
    if (response.statusCode == 201) return;
    if (response.statusCode == 429) {
      throw const AuthException(
        'Terlalu banyak percobaan. Coba lagi dalam satu menit.',
      );
    }
    if (response.statusCode == 422) {
      final body = jsonDecode(response.body);
      final errors = body is Map ? body['errors'] : null;
      final fieldErrors = errors is Map ? errors : const {};
      if (fieldErrors.containsKey('id_number')) {
        throw const AuthException('NIM/NIP sudah terdaftar atau tidak valid.');
      }
      if (fieldErrors.containsKey('email')) {
        throw const AuthException('Email sudah terdaftar atau tidak valid.');
      }
      if (fieldErrors.containsKey('phone_number')) {
        throw const AuthException('Nomor HP tidak valid.');
      }
      if (fieldErrors.containsKey('password')) {
        throw const AuthException('Password tidak memenuhi persyaratan.');
      }
      throw const AuthException('Periksa kembali data pendaftaran.');
    }
    throw const AuthException('Pendaftaran gagal. Coba kembali.');
  }

  Uri _endpoint(String path) {
    try {
      return ApiConfiguration.endpoint(path);
    } on ApiConfigurationException catch (error) {
      throw AuthException(error.toString());
    }
  }

  String get _key => 'mobile.session.${_endpoint('me').origin}';

  Future<http.Response> _send(
    String path, {
    String? token,
    Map<String, String>? data,
    String method = 'POST',
  }) async {
    final uri = _endpoint(path);
    final headers = {
      'Accept': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
    };
    try {
      final request = switch (method) {
        'GET' => http.get(uri, headers: headers),
        'PATCH' => http.patch(uri, headers: headers, body: data),
        _ => http.post(uri, headers: headers, body: data),
      };
      return await request.timeout(const Duration(seconds: 12));
    } on TimeoutException {
      throw const AuthException('Server belum merespons. Coba kembali.');
    } on http.ClientException {
      throw const AuthException(
        'Server tidak dapat dijangkau. Periksa koneksi.',
      );
    }
  }

  Future<void> login({
    required String identifier,
    required String password,
  }) async {
    final response = await _send(
      'login',
      data: {'identifier': identifier, 'password': password},
    );
    if (response.statusCode == 401) {
      throw const AuthException(
        'Identitas atau kata sandi salah, atau akun tidak aktif.',
      );
    }
    if (response.statusCode == 429) {
      throw const AuthException(
        'Terlalu banyak percobaan. Coba lagi dalam satu menit.',
      );
    }
    if (response.statusCode != 200) {
      throw const AuthException('Gagal masuk. Periksa data dan alamat server.');
    }
    final body = jsonDecode(response.body);
    final token = body is Map ? body['token'] : null;
    if (token is! String || token.isEmpty) {
      throw const AuthException('Respons login dari server tidak valid.');
    }
    await _storage.write(key: _key, value: token);
  }

  Future<bool> restore() async {
    final token = await _storage.read(key: _key);
    if (token == null) return false;
    final response = await _send('me', token: token, method: 'GET');
    if (response.statusCode == 401) {
      await _storage.delete(key: _key);
      return false;
    }
    if (response.statusCode != 200) {
      throw const AuthException('Server gagal memeriksa sesi.');
    }
    return true;
  }

  Future<void> logout() async {
    final token = await _storage.read(key: _key);
    if (token != null) {
      final response = await _send('logout', token: token);
      if (response.statusCode != 204 && response.statusCode != 401) {
        throw const AuthException('Gagal mengakhiri sesi. Coba kembali.');
      }
    }
    await _storage.delete(key: _key);
  }

  Future<Map<String, dynamic>> getProfile() async {
    final response = await _sendAuthenticated('me', method: 'GET');
    return _profileResponse(response);
  }

  Future<Map<String, dynamic>> updateProfile({
    required String name,
    required String email,
    required String phoneNumber,
  }) async {
    final response = await _sendAuthenticated(
      'profile',
      method: 'PATCH',
      data: {'name': name, 'email': email, 'phone_number': phoneNumber},
    );
    return _profileResponse(response);
  }

  Future<Map<String, dynamic>> updateProfilePicture({
    required List<int> bytes,
    required String fileName,
  }) async {
    final token = await _sessionToken();
    final request = http.MultipartRequest('POST', _endpoint('profile/picture'))
      ..headers.addAll({
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
      })
      ..files.add(
        http.MultipartFile.fromBytes(
          'profile_picture',
          bytes,
          filename: fileName,
        ),
      );

    try {
      final streamed = await request.send().timeout(
        const Duration(seconds: 12),
      );
      final response = await http.Response.fromStream(streamed)
          .timeout(const Duration(seconds: 12));
      return _profileResponse(response);
    } on TimeoutException {
      throw const AuthException('Server belum merespons. Coba kembali.');
    } on http.ClientException {
      throw const AuthException(
        'Server tidak dapat dijangkau. Periksa koneksi.',
      );
    }
  }

  Future<void> changePassword({
    required String currentPassword,
    required String newPassword,
  }) async {
    final response = await _sendAuthenticated(
      'profile/password',
      data: {
        'current_password': currentPassword,
        'password': newPassword,
        'password_confirmation': newPassword,
      },
    );
    if (response.statusCode != 200) _throwResponseError(response);
  }

  Future<http.Response> _sendAuthenticated(
    String path, {
    String method = 'POST',
    Map<String, String>? data,
  }) async {
    final token = await _sessionToken();
    return _send(path, token: token, data: data, method: method);
  }

  Future<String> _sessionToken() async {
    final token = await _storage.read(key: _key);
    if (token == null || token.isEmpty) {
      throw const AuthException(
        'Sesi login tidak ditemukan. Silakan masuk kembali.',
      );
    }
    return token;
  }

  Future<String> getSessionToken() => _sessionToken();

  Map<String, dynamic> _profileResponse(http.Response response) {
    if (response.statusCode != 200) _throwResponseError(response);
    final body = jsonDecode(response.body);
    if (body is! Map<String, dynamic>) {
      throw const AuthException('Respons profil dari server tidak valid.');
    }
    return body;
  }

  Never _throwResponseError(http.Response response) {
    if (response.statusCode == 401) {
      throw const AuthException('Sesi login berakhir. Silakan masuk kembali.');
    }

    var message = 'Permintaan gagal. Coba kembali.';
    try {
      final body = jsonDecode(response.body);
      if (body is Map) {
        final errors = body['errors'];
        if (errors is Map && errors.isNotEmpty) {
          final first = errors.values.first;
          if (first is List && first.isNotEmpty && first.first is String) {
            message = first.first as String;
          }
        } else if (body['message'] is String) {
          message = body['message'] as String;
        }
      }
    } on FormatException {
      message = 'Server mengirim respons yang tidak valid.';
    }
    throw AuthException(message);
  }
}
