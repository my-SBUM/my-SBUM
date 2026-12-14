// Penjelasan edukatif: Sumber data lokal simulasi; class di sini menyediakan data contoh dan perubahan data tanpa server.
// Repository biasanya dipanggil layar, sedangkan sumber data lokal menyimpan sumber nilai simulasi.

import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../layanan/konfigurasi_api.dart';
import '../layanan/layanan_autentikasi.dart';
import '../model/catatan_notifikasi.dart';

class NotificationException implements Exception {
  const NotificationException(this.message);

  final String message;

  @override
  String toString() => message;
}

class ApiNotificationDataSource {
  const ApiNotificationDataSource({this.authService = const AuthService()});

  final AuthService authService;

  Future<List<NotificationRecord>> getAll() async {
    final response = await _send('notifications', method: 'GET');
    if (response.statusCode != 200) _throwResponseError(response);

    final decoded = _decode(response);
    final data = decoded['data'];
    if (data is! List) {
      throw const NotificationException(
        'Daftar notifikasi dari server tidak valid.',
      );
    }

    try {
      return data
          .map((item) {
            if (item is! Map) {
              throw const FormatException('Data notifikasi tidak valid.');
            }

            final id = item['id'];
            final actor = item['actor'];
            final action = item['action'];
            final object = item['object'];
            final message = item['message'];
            final timestamp = item['timestamp'];
            final kind = item['kind'];
            final isNew = item['is_new'];
            final parsedId = id is int ? id : int.tryParse(id.toString());
            final parsedKind = switch (kind) {
              'success' => NotificationKind.success,
              'reminder' => NotificationKind.reminder,
              'rejected' => NotificationKind.rejected,
              'cancelled' => NotificationKind.cancelled,
              _ => null,
            };

            if (parsedId == null ||
                actor is! String ||
                action is! String ||
                object is! String ||
                message is! String ||
                timestamp is! String ||
                parsedKind == null ||
                isNew is! bool) {
              throw const FormatException('Data notifikasi tidak valid.');
            }

            return NotificationRecord(
              id: parsedId,
              actor: actor,
              action: action,
              object: object,
              message: message,
              timestamp: _formatTimestamp(timestamp),
              kind: parsedKind,
              isNew: isNew,
            );
          })
          .toList(growable: false);
    } on FormatException {
      throw const NotificationException(
        'Data notifikasi dari server tidak valid.',
      );
    }
  }

  Future<void> markAsRead(int id) async {
    final response = await _send('notifications/$id/read', method: 'PATCH');
    if (response.statusCode != 200) _throwResponseError(response);
  }

  Future<http.Response> _send(String path, {required String method}) async {
    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint(path);
    } on ApiConfigurationException catch (error) {
      throw NotificationException(error.toString());
    }

    try {
      final request = method == 'GET'
          ? http.get(
              uri,
              headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer $token',
              },
            )
          : http.patch(
              uri,
              headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer $token',
              },
            );
      return await request.timeout(const Duration(seconds: 12));
    } on TimeoutException {
      throw const NotificationException(
        'Server belum merespons. Coba muat ulang notifikasi.',
      );
    } on http.ClientException {
      throw const NotificationException(
        'Server notifikasi tidak dapat dijangkau. Periksa koneksi.',
      );
    }
  }

  Future<String> _sessionToken() async {
    try {
      return await authService.getSessionToken();
    } on AuthException catch (error) {
      throw NotificationException(error.message);
    }
  }

  Map<String, dynamic> _decode(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) return decoded;
    } on FormatException {
      throw const NotificationException(
        'Server mengirim respons notifikasi yang tidak valid.',
      );
    }
    throw const NotificationException(
      'Server mengirim respons notifikasi yang tidak valid.',
    );
  }

  Never _throwResponseError(http.Response response) {
    if (response.statusCode == 401) {
      throw const NotificationException(
        'Sesi login berakhir. Silakan masuk kembali.',
      );
    }
    if (response.statusCode == 404) {
      throw const NotificationException('Notifikasi tidak ditemukan.');
    }
    throw NotificationException(
      'Gagal memuat notifikasi (HTTP ${response.statusCode}).',
    );
  }

  String _formatTimestamp(String value) {
    final date = DateTime.tryParse(value)?.toLocal();
    if (date == null) {
      throw const FormatException('Waktu notifikasi tidak valid.');
    }
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Ags',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    return '${date.day.toString().padLeft(2, '0')} '
        '${months[date.month - 1]} ${date.year}, '
        '${date.hour.toString().padLeft(2, '0')}:'
        '${date.minute.toString().padLeft(2, '0')}';
  }
}
