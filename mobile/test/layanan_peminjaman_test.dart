import 'dart:typed_data';

import 'package:file_selector/file_selector.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/layanan/layanan_autentikasi.dart';
import 'package:my_sbum/data/layanan/layanan_peminjaman.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test(
    'memuat pilihan, memeriksa jadwal, dan mengirim surat dengan sesi login',
    () async {
      FlutterSecureStorage.setMockInitialValues({});
      final api = LayananPeminjaman();
      await http.runWithClient(
        () async {
          await const AuthService().login(identifier: '123', password: 'uji');
          final pilihan = await api.pilihan('ruangan');
          expect(pilihan.fasilitas.single.id, '7');
          expect(pilihan.dosen.single.nama, 'Dosen Uji');
          final fields = {
            'jenis': 'ruangan',
            'fasilitas_id': '7',
            'tanggal': '2030-01-01',
            'jam_mulai': '09:00',
            'jam_selesai': '10:00',
            'pj': '2',
            'name_kegiatan': 'Diskusi',
            'jenis_kegiatan': 'akademik',
          };
          await api.cekJadwal(fields);
          final file = XFile.fromData(
            Uint8List.fromList('%PDF-1.4'.codeUnits),
            name: 'surat.pdf',
          );
          expect(await api.ajukan(fields, file), 42);
        },
        () => MockClient((request) async {
          if (request.url.path == '/api/login')
            return http.Response('{"token":"uji"}', 200);
          expect(request.headers['Authorization'], 'Bearer uji');
          switch (request.url.path) {
            case '/api/peminjaman/pilihan':
              expect(request.url.queryParameters['jenis'], 'ruangan');
              return http.Response(
                '{"fasilitas":[{"id":7,"kode":"R7","nama":"Aula"}],"dosen":[{"id":2,"nama":"Dosen Uji"}],"perlu_pj":true}',
                200,
              );
            case '/api/peminjaman/jadwal':
              expect(request.url.queryParameters['fasilitas_id'], '7');
              return http.Response('{"tersedia":true}', 200);
            default:
              expect(request.method, 'POST');
              expect(request.url.path, '/api/peminjaman');
              expect(request.body, contains('filename="surat.pdf"'));
              expect(request.body, contains('Diskusi'));
              return http.Response(
                '{"id_peminjaman":42,"status_persetujuan":"menunggu"}',
                201,
              );
          }
        }),
      );
    },
  );
}
