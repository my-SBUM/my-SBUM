import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../../model/catatan_pengajuan.dart';
import '../layanan/layanan_autentikasi.dart';
import '../layanan/konfigurasi_api.dart';

class EquipmentRequestException implements Exception {
  const EquipmentRequestException(this.message);

  final String message;

  @override
  String toString() => message;
}

class ApiEquipmentRequestDataSource {
  const ApiEquipmentRequestDataSource({this.authService = const AuthService()});

  final AuthService authService;

  Future<void> submit({
    required int equipmentId,
    required String responsibleIdNumber,
    required String activity,
    required String date,
    required String startTime,
    required String endTime,
    required int quantity,
    String? notes,
  }) async {
    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint('equipment-requests');
    } on ApiConfigurationException catch (error) {
      throw EquipmentRequestException(error.toString());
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
              'equipment_id': equipmentId,
              'responsible_id_number': responsibleIdNumber,
              'activity': activity,
              'date': date,
              'start_time': startTime,
              'end_time': endTime,
              'quantity': quantity,
              'notes': notes,
            }),
          )
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const EquipmentRequestException(
        'Server belum merespons. Coba kirim pengajuan kembali.',
      );
    } on http.ClientException {
      throw const EquipmentRequestException(
        'Server pengajuan tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 201) _throwResponseError(response);
    final decoded = _decodeResponse(response);
    final data = decoded['data'];
    if (data is! Map ||
        (data['id'] is! int &&
            int.tryParse(data['id']?.toString() ?? '') == null) ||
        data['status'] is! String) {
      throw const EquipmentRequestException(
        'Server mengirim konfirmasi pengajuan peralatan yang tidak valid.',
      );
    }
  }

  Future<List<RequestRecord>> getMyEquipmentRequests() async {
    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint('equipment-requests');
    } on ApiConfigurationException catch (error) {
      throw EquipmentRequestException(error.toString());
    }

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
      throw const EquipmentRequestException(
        'Server belum merespons. Coba muat ulang riwayat.',
      );
    } on http.ClientException {
      throw const EquipmentRequestException(
        'Server riwayat tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 200) _throwResponseError(response);
    final data = _decodeResponse(response)['data'];
    if (data is! List) {
      throw const EquipmentRequestException(
        'Daftar riwayat peralatan dari server tidak valid.',
      );
    }

    try {
      return data
          .map((item) {
            if (item is! Map) {
              throw const FormatException('Data riwayat tidak valid.');
            }

            final id = item['id'];
            final equipmentName = item['equipment_name'];
            final equipmentCode = item['equipment_code'];
            final activity = item['activity'];
            final responsibleName = item['responsible_name'];
            final date = item['date'];
            final startTime = item['start_time'];
            final endTime = item['end_time'];
            final status = item['status'];
            final quantity = item['quantity'];
            final reason = item['reason'];
            final imageUrl = item['image_url'];
            final equipmentLocation = item['equipment_location'];
            final equipmentStock = item['equipment_stock'];
            final equipmentDescription = item['equipment_description'];
            final equipmentPicName = item['equipment_pic_name'];
            final equipmentPicPhone = item['equipment_pic_phone'];
            final rejectedBy = item['rejected_by'];
            final parsedId = id is int ? id : int.tryParse(id.toString());

            if (parsedId == null ||
                equipmentName is! String ||
                equipmentName.trim().isEmpty ||
                (equipmentCode != null && equipmentCode is! String) ||
                activity is! String ||
                responsibleName is! String ||
                date is! String ||
                startTime is! String ||
                endTime is! String ||
                status is! String ||
                quantity is! int ||
                quantity < 1 ||
                (reason != null && reason is! String) ||
                (imageUrl != null && imageUrl is! String) ||
                (equipmentLocation != null && equipmentLocation is! String) ||
                (equipmentStock != null && equipmentStock is! int) ||
                (equipmentDescription != null &&
                    equipmentDescription is! String) ||
                (equipmentPicName != null && equipmentPicName is! String) ||
                (equipmentPicPhone != null && equipmentPicPhone is! String) ||
                (rejectedBy != null && rejectedBy is! String)) {
              throw const FormatException(
                'Data riwayat peralatan tidak valid.',
              );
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
              _ => throw const FormatException(
                'Status riwayat peralatan tidak dikenal.',
              ),
            };
            final codeLabel =
                equipmentCode is String && equipmentCode.isNotEmpty
                ? ' ($equipmentCode)'
                : '';

            return RequestRecord(
              id: '#EQP-${parsedId.toString().padLeft(6, '0')}',
              title: '$equipmentName$codeLabel',
              date:
                  '${parsedDate.day.toString().padLeft(2, '0')}-'
                  '${parsedDate.month.toString().padLeft(2, '0')}-'
                  '${parsedDate.year} • ${_formatTime(startTime)} – '
                  '${_formatTime(endTime)} WIB',
              pic:
                  '$activity • $quantity unit • Penanggung jawab: $responsibleName',
              status: statusLabel,
              isRoom: false,
              reason: reason as String?,
              quantity: quantity,
              equipmentImageUrl: imageUrl as String?,
              equipmentCode: equipmentCode as String?,
              equipmentLocation: equipmentLocation as String?,
              equipmentStock: equipmentStock as int?,
              equipmentDescription: equipmentDescription as String?,
              equipmentPicName: equipmentPicName as String?,
              equipmentPicPhone: equipmentPicPhone as String?,
              approvalStages: parseApprovalStages(item['approval_stages']),
              rejectedBy: rejectedBy as String?,
            );
          })
          .toList(growable: false);
    } on FormatException {
      throw const EquipmentRequestException(
        'Data riwayat peralatan dari server tidak valid.',
      );
    }
  }

  Future<void> cancel(String requestId) async {
    final match = RegExp(r'^#EQP-(\d+)$').firstMatch(requestId);
    final id = match == null ? null : int.tryParse(match.group(1)!);
    if (id == null || id < 1) {
      throw const EquipmentRequestException(
        'ID pengajuan peralatan tidak valid.',
      );
    }

    final token = await _sessionToken();
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint('equipment-requests/$id');
    } on ApiConfigurationException catch (error) {
      throw EquipmentRequestException(error.toString());
    }

    late final http.Response response;
    try {
      response = await http
          .delete(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const EquipmentRequestException(
        'Server belum merespons. Coba batalkan pengajuan kembali.',
      );
    } on http.ClientException {
      throw const EquipmentRequestException(
        'Server pembatalan tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 200) _throwResponseError(response);
    _decodeResponse(response);
  }

  String _formatTime(String value) {
    if (value.length < 5 || value[2] != ':') {
      throw const FormatException('Jam riwayat tidak valid.');
    }
    return value.substring(0, 5);
  }

  Future<String> _sessionToken() async {
    try {
      return await authService.getSessionToken();
    } on AuthException catch (error) {
      throw EquipmentRequestException(error.message);
    } on ApiConfigurationException catch (error) {
      throw EquipmentRequestException(error.toString());
    }
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) return decoded;
    } on FormatException {
      throw const EquipmentRequestException(
        'Server mengirim respons pengajuan peralatan yang tidak valid.',
      );
    }
    throw const EquipmentRequestException(
      'Server mengirim respons pengajuan peralatan yang tidak valid.',
    );
  }

  Never _throwResponseError(http.Response response) {
    if (response.statusCode == 401) {
      throw const EquipmentRequestException(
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
      message = 'Server mengirim respons pengajuan peralatan yang tidak valid.';
    }
    throw EquipmentRequestException(message);
  }
}
