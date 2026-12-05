import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../../model/peralatan.dart';
import '../layanan/konfigurasi_api.dart';

class PeralatanCatalogException implements Exception {
  const PeralatanCatalogException(this.message);

  final String message;

  @override
  String toString() => message;
}

class ApiPeralatanDataSource {
  const ApiPeralatanDataSource();

  Future<List<Peralatan>> getAll() async {
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint('alats');
    } on ApiConfigurationException catch (error) {
      throw PeralatanCatalogException(error.toString());
    }

    late final http.Response response;
    try {
      response = await http
          .get(uri, headers: const {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 12));
    } on TimeoutException {
      throw const PeralatanCatalogException(
        'Server belum merespons. Coba muat ulang katalog.',
      );
    } on http.ClientException {
      throw const PeralatanCatalogException(
        'Server katalog tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 200) {
      throw PeralatanCatalogException(
        'Gagal memuat katalog peralatan (HTTP ${response.statusCode}).',
      );
    }

    late final dynamic decoded;
    try {
      decoded = jsonDecode(response.body);
    } on FormatException {
      throw const PeralatanCatalogException(
        'Respons katalog peralatan dari server tidak valid.',
      );
    }

    if (decoded is! Map || decoded['data'] is! List) {
      throw const PeralatanCatalogException(
        'Respons katalog peralatan dari server tidak valid.',
      );
    }

    try {
      return (decoded['data'] as List)
          .map((item) {
            if (item is! Map<String, dynamic>) {
              throw const FormatException('Data peralatan tidak valid.');
            }
            return Peralatan.fromJson(item);
          })
          .toList(growable: false);
    } on FormatException {
      throw const PeralatanCatalogException(
        'Data katalog peralatan dari server tidak valid.',
      );
    }
  }
}
