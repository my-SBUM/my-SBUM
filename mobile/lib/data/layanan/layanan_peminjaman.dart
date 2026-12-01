import 'dart:async';
import 'dart:convert';

import 'package:file_selector/file_selector.dart';
import 'package:http/http.dart' as http;

import 'layanan_autentikasi.dart';

class PilihanPeminjaman {
  final String id;
  final String nama;
  final String? kode;
  PilihanPeminjaman.fromJson(Map<String, dynamic> json)
    : id = json['id'].toString(),
      nama = json['nama'] as String,
      kode = json['kode'] as String?;
}

class DataFormPeminjaman {
  final List<PilihanPeminjaman> fasilitas;
  final List<PilihanPeminjaman> dosen;
  final bool perluPj;
  DataFormPeminjaman.fromJson(Map<String, dynamic> json)
    : fasilitas = (json['fasilitas'] as List)
          .cast<Map<String, dynamic>>()
          .map(PilihanPeminjaman.fromJson)
          .toList(),
      dosen = (json['dosen'] as List)
          .cast<Map<String, dynamic>>()
          .map(PilihanPeminjaman.fromJson)
          .toList(),
      perluPj = json['perlu_pj'] as bool;
}

class LayananPeminjaman {
  static const _auth = AuthService();

  Future<DataFormPeminjaman> pilihan(String jenis) async {
    final request = http.Request(
      'GET',
      _auth
          .apiUrl('peminjaman/pilihan')
          .replace(queryParameters: {'jenis': jenis}),
    );
    return DataFormPeminjaman.fromJson(await _kirim(request, 200));
  }

  Future<int> ajukan(Map<String, String> data, XFile surat) async {
    final request = http.MultipartRequest('POST', _auth.apiUrl('peminjaman'));
    request.fields.addAll(data);
    request.files.add(
      http.MultipartFile.fromBytes(
        'surat',
        await surat.readAsBytes(),
        filename: surat.name.isEmpty ? 'surat.pdf' : surat.name,
      ),
    );
    final hasil = await _kirim(request, 201);
    return hasil['id_peminjaman'] as int;
  }

  Future<void> cekJadwal(Map<String, String> fields) async {
    final jadwal = {
      for (final k in [
        'jenis',
        'fasilitas_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
      ])
        k: fields[k]!,
    };
    final url = _auth
        .apiUrl('peminjaman/jadwal')
        .replace(queryParameters: jadwal);
    await _kirim(http.Request('GET', url), 200);
  }

  Future<Map<String, dynamic>> _kirim(
    http.BaseRequest request,
    int status,
  ) async {
    request.headers.addAll(await _auth.headersSesi());
    final client = http.Client();
    try {
      final response = await client
          .send(request)
          .then(http.Response.fromStream)
          .timeout(const Duration(seconds: 30));
      if (response.statusCode == 401) {
        throw const AuthException('Sesi berakhir. Silakan masuk kembali.');
      }
      if (response.statusCode >= 500) {
        throw const AuthException('Server gagal memproses permintaan.');
      }
      final data =
          jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
      if (response.statusCode != status) {
        final errors = data['errors'];
        final message = errors is Map && errors.isNotEmpty
            ? errors.values.first.first
            : data['message'];
        throw AuthException(message?.toString() ?? 'Permintaan gagal.');
      }
      return data;
    } on TimeoutException {
      throw const AuthException(
        'Respons server belum diterima. Periksa koneksi.',
      );
    } on http.ClientException {
      throw const AuthException('Server tidak dapat dijangkau.');
    } on FormatException {
      throw const AuthException(
        'Respons server tidak valid. Periksa alamat API.',
      );
    } finally {
      client.close();
    }
  }
}
