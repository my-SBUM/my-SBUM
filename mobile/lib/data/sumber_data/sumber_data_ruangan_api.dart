import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../layanan/konfigurasi_api.dart';
import '../../model/ruangan.dart';

class RuanganCatalogException implements Exception {
  const RuanganCatalogException(this.message);

  final String message;

  @override
  String toString() => message;
}

class ApiRuanganDataSource {
  const ApiRuanganDataSource();

  Future<List<Ruangan>> getAll() async {
    late final Uri uri;
    try {
      uri = ApiConfiguration.endpoint('rooms');
    } on ApiConfigurationException catch (error) {
      throw RuanganCatalogException(error.toString());
    }

    late final http.Response response;
    try {
      response = await http
          .get(uri, headers: const {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 12));
    } on TimeoutException {
      throw const RuanganCatalogException(
        'Server belum merespons. Coba muat ulang katalog.',
      );
    } on http.ClientException {
      throw const RuanganCatalogException(
        'Server katalog tidak dapat dijangkau. Periksa koneksi.',
      );
    }

    if (response.statusCode != 200) {
      throw RuanganCatalogException(
        'Gagal memuat katalog ruangan (HTTP ${response.statusCode}).',
      );
    }

    late final dynamic decoded;
    try {
      decoded = jsonDecode(response.body);
    } on FormatException {
      throw const RuanganCatalogException(
        'Respons katalog ruangan dari server tidak valid.',
      );
    }

    if (decoded is! Map || decoded['data'] is! List) {
      throw const RuanganCatalogException(
        'Respons katalog ruangan dari server tidak valid.',
      );
    }

    try {
      return (decoded['data'] as List)
          .map((item) {
            if (item is! Map<String, dynamic>) {
              throw const FormatException('Data ruangan tidak valid.');
            }
            return Ruangan.fromJson(item);
          })
          .toList(growable: false);
    } on FormatException {
      throw const RuanganCatalogException(
        'Data katalog ruangan dari server tidak valid.',
      );
    }
  }
}
