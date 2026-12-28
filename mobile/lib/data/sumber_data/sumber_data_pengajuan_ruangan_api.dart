import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../../model/catatan_pengajuan.dart';
import '../layanan/layanan_autentikasi.dart';
import '../layanan/konfigurasi_api.dart';

class PenanggungJawab {
  const PenanggungJawab({required this.idNumber, required this.name});

  final String idNumber;
  final String name;
}

class RoomRequestException implements Exception {
  const RoomRequestException(this.message);

  final String message;

  @override
  String toString() => message;
}

class ApiRoomRequestDataSource {
  const ApiRoomRequestDataSource({this.authService = const AuthService()});

  final AuthService authService;

  Future<bool> checkRoomAvailability({
    required int roomId,
    required String date,
    required String startTime,
    required String endTime,
  }) async {
    final token = await _sessionToken();
    final uri = ApiConfiguration.endpoint(
      'rooms/$roomId/availability',
      queryParameters: {
        'date': date,
        'start_time': startTime,
        'end_time': endTime,
      },
    );

    late final http.Response response;
    try {
      response = await http
          .get(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 12));
    } on TimeoutException {
      throw const RoomRequestException(
        'Server belum merespons. Coba periksa jadwal kembali.',
      );
    } on http.ClientException {
      throw const RoomRequestException(
        'Server tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 200) _throwResponseError(response);
    final decoded = _decodeResponse(response);
    if (decoded['available'] is! bool) {
      throw const RoomRequestException(
        'Respons ketersediaan ruangan tidak valid.',
      );
    }
    if (decoded['available'] == false &&
        decoded['message'] is String &&
        decoded['message'].toString().trim().isNotEmpty) {
      throw RoomRequestException(decoded['message'].toString());
    }
    return decoded['available'] as bool;
  }

  Future<List<RequestRecord>> getMyRoomRequests() async {
    final response = await _get('room-requests');
    if (response.statusCode != 200) _throwResponseError(response);

    final data = _decodeResponse(response)['data'];
    if (data is! List) {
      throw const RoomRequestException(
        'Daftar riwayat peminjaman dari server tidak valid.',
      );
    }

    try {
      return data
          .map((item) {
            if (item is! Map) {
              throw const FormatException('Data riwayat tidak valid.');
            }

            final id = item['id'];
            final roomName = item['room_name'];
            final roomCode = item['room_code'];
            final activity = item['activity'];
            final date = item['date'];
            final startTime = item['start_time'];
            final endTime = item['end_time'];
            final status = item['status'];
            final responsibleName = item['responsible_name'];
            final reason = item['reason'];
            final imageUrl = item['image_url'];
            final capacity = item['capacity'];
            final location = item['location'];
            final facilities = item['facilities'];
            final roomPicName = item['room_pic_name'];
            final roomPicPhone = item['room_pic_phone'];
            final rejectedBy = item['rejected_by'];
            final parsedId = id is int ? id : int.tryParse(id.toString());

            if (parsedId == null ||
                roomName is! String ||
                roomName.trim().isEmpty ||
                (roomCode != null && roomCode is! String) ||
                activity is! String ||
                date is! String ||
                startTime is! String ||
                endTime is! String ||
                status is! String ||
                (responsibleName != null && responsibleName is! String) ||
                (reason != null && reason is! String) ||
                (rejectedBy != null && rejectedBy is! String) ||
                (imageUrl != null && imageUrl is! String) ||
                (capacity != null && capacity is! int) ||
                (location != null && location is! String) ||
                (roomPicName != null && roomPicName is! String) ||
                (roomPicPhone != null && roomPicPhone is! String) ||
                (facilities != null &&
                    (facilities is! List ||
                        facilities.any((facility) => facility is! String)))) {
              throw const FormatException('Data riwayat tidak valid.');
            }

            final parsedDate = DateTime.tryParse(date);
            if (parsedDate == null) {
              throw const FormatException('Tanggal riwayat tidak valid.');
            }

            final statusLabel = switch (status) {
              'menunggu' => 'Menunggu',
              'disetujui' => 'Diterima',
              'ditolak' => 'Ditolak',
              'dibatalkan' => 'Dibatalkan',
              _ => throw const FormatException('Status riwayat tidak dikenal.'),
            };
            final codeLabel = roomCode is String && roomCode.isNotEmpty
                ? ' ($roomCode)'
                : '';
            final personLabel =
                responsibleName is String && responsibleName.isNotEmpty
                ? responsibleName
                : 'Belum ditentukan';
            final reasonText = reason is String && reason.isNotEmpty
                ? reason
                : null;

            return RequestRecord(
              id: '#REQ-${parsedId.toString().padLeft(6, '0')}',
              title: '$roomName$codeLabel',
              date:
                  '${parsedDate.day.toString().padLeft(2, '0')}-'
                  '${parsedDate.month.toString().padLeft(2, '0')}-'
                  '${parsedDate.year} • ${_formatTime(startTime)} – '
                  '${_formatTime(endTime)} WIB',
              pic: '$activity • Penanggung jawab: $personLabel',
              status: statusLabel,
              isRoom: true,
              reason: reasonText,
              approvalStages: parseApprovalStages(item['approval_stages']),
              rejectedBy: rejectedBy as String?,
              roomImageUrl: imageUrl as String?,
              capacity: capacity as int?,
              location: location as String?,
              facilities: facilities == null
                  ? null
                  : (facilities as List).cast<String>(),
              roomPicName: roomPicName as String?,
              roomPicPhone: roomPicPhone as String?,
            );
          })
          .toList(growable: false);
    } on FormatException {
      throw const RoomRequestException(
        'Data riwayat peminjaman dari server tidak valid.',
      );
    }
  }

  Future<void> cancel(String requestId) async {
    final match = RegExp(r'^#REQ-(\d+)$').firstMatch(requestId);
    final id = match == null ? null : int.tryParse(match.group(1)!);
    if (id == null || id < 1) {
      throw const RoomRequestException('ID pengajuan ruangan tidak valid.');
    }

    final response = await _delete('room-requests/$id');
    if (response.statusCode != 200) _throwResponseError(response);
    _decodeResponse(response);
  }

  Future<List<PenanggungJawab>> getResponsiblePeople() async {
    final response = await _get('room-responsibles');
    if (response.statusCode != 200) _throwResponseError(response);

    final decoded = _decodeResponse(response);
    final data = decoded['data'];
    if (data is! List) {
      throw const RoomRequestException(
        'Daftar penanggung jawab dari server tidak valid.',
      );
    }

    try {
      return data
          .map((item) {
            if (item is! Map) {
              throw const FormatException('Data penanggung jawab tidak valid.');
            }
            final id = item['id_number'];
            final name = item['name'];
            if ((id is! String && id is! int) ||
                name is! String ||
                name.trim().isEmpty) {
              throw const FormatException('Data penanggung jawab tidak valid.');
            }
            return PenanggungJawab(idNumber: id.toString(), name: name);
          })
          .toList(growable: false);
    } on FormatException {
      throw const RoomRequestException(
        'Data penanggung jawab dari server tidak valid.',
      );
    }
  }

  Future<void> submit({
    required int roomId,
    required String responsibleIdNumber,
    required String activity,
    required String date,
    required String startTime,
    required String endTime,
    required String notes,
  }) async {
    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint('room-requests');
    } on ApiConfigurationException catch (error) {
      throw RoomRequestException(error.toString());
    }

    late final http.Response response;
    try {
      response = await http
          .post(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'room_id': roomId,
              'responsible_id_number': responsibleIdNumber,
              'activity': activity,
              'date': date,
              'start_time': startTime,
              'end_time': endTime,
              'notes': notes,
            }),
          )
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const RoomRequestException(
        'Server belum merespons. Coba kirim pengajuan kembali.',
      );
    } on http.ClientException {
      throw const RoomRequestException(
        'Server pengajuan tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 201) _throwResponseError(response);
    _decodeResponse(response);
  }

  String _formatTime(String value) {
    if (value.length < 5 || value[2] != ':') {
      throw const FormatException('Jam riwayat tidak valid.');
    }
    return value.substring(0, 5);
  }

  Future<http.Response> _get(String path) async {
    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint(path);
    } on ApiConfigurationException catch (error) {
      throw RoomRequestException(error.toString());
    }

    try {
      return await http
          .get(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 12));
    } on TimeoutException {
      throw const RoomRequestException(
        'Server belum merespons. Coba muat ulang data.',
      );
    } on http.ClientException {
      throw const RoomRequestException(
        'Server tidak dapat dijangkau. Periksa koneksi.',
      );
    }
  }

  Future<http.Response> _delete(String path) async {
    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint(path);
    } on ApiConfigurationException catch (error) {
      throw RoomRequestException(error.toString());
    }

    try {
      return await http
          .delete(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const RoomRequestException(
        'Server belum merespons. Coba batalkan pengajuan kembali.',
      );
    } on http.ClientException {
      throw const RoomRequestException(
        'Server pembatalan tidak dapat dijangkau. Periksa koneksi.',
      );
    }
  }

  Future<String> _sessionToken() async {
    try {
      return await authService.getSessionToken();
    } on AuthException catch (error) {
      throw RoomRequestException(error.message);
    } on ApiConfigurationException catch (error) {
      throw RoomRequestException(error.toString());
    }
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) return decoded;
    } on FormatException {
      throw const RoomRequestException(
        'Server mengirim respons pengajuan yang tidak valid.',
      );
    }
    throw const RoomRequestException(
      'Server mengirim respons pengajuan yang tidak valid.',
    );
  }

  Never _throwResponseError(http.Response response) {
    if (response.statusCode == 401) {
      throw const RoomRequestException(
        'Sesi login berakhir. Silakan masuk kembali.',
      );
    }

    var message = 'Permintaan gagal (HTTP ${response.statusCode}).';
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
      message = 'Server mengirim respons pengajuan yang tidak valid.';
    }
    throw RoomRequestException(message);
  }
}
