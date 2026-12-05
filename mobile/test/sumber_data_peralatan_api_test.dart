import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_peralatan_api.dart';

void main() {
  test(
    'katalog memetakan data alat dari API tanpa mengarang jumlah stok',
    () async {
      final client = MockClient((request) async {
        expect(request.url.path, '/api/alats');
        expect(request.headers['Accept'], 'application/json');
        return http.Response('''
        {
          "success": true,
          "data": [
            {
              "id_alat": 8,
              "kode_alat": "ALT-008",
              "name_alat": "Mikrofon",
              "deskripsi_alat": "Set mikrofon wireless",
              "status_alat": "tersedia",
              "id_number_pic": "PIC-01",
              "foto_url": "http://127.0.0.1:8000/api/alats/8/image"
            },
            {
              "id_alat": 9,
              "kode_alat": "ALT-009",
              "name_alat": "Mixer",
              "status_alat": "maintenance",
              "stok_alat": 2,
              "kategori": "Audio",
              "lokasi": "Gudang"
            }
          ]
        }
        ''', 200);
      });

      final items = await http.runWithClient(
        () => const ApiPeralatanDataSource().getAll(),
        () => client,
      );

      expect(items, hasLength(2));
      expect(items.first.nama, 'Mikrofon');
      expect(items.first.kode, 'ALT-008');
      expect(items.first.tersedia, isTrue);
      expect(items.first.stokDiketahui, isFalse);
      expect(items.first.gambar, 'http://127.0.0.1:8000/api/alats/8/image');
      expect(items.last.kategori, 'Audio');
      expect(items.last.lokasi, 'Gudang');
      expect(items.last.stok, 2);
      expect(items.last.dalamPerawatan, isTrue);
      expect(items.last.tersedia, isFalse);
    },
  );

  test('error server tidak diganti dengan katalog contoh', () async {
    await http.runWithClient(
      () => expectLater(
        const ApiPeralatanDataSource().getAll(),
        throwsA(
          isA<PeralatanCatalogException>().having(
            (error) => error.message,
            'message',
            'Gagal memuat katalog peralatan (HTTP 500).',
          ),
        ),
      ),
      () => MockClient((_) async => http.Response('{}', 500)),
    );
  });
}
