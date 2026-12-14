import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_peralatan_api.dart';
import 'package:my_sbum/fitur/peralatan/layar_detail_peralatan.dart';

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
              "stok": 5,
              "jumlah_unit": 8,
              "lokasi_penyimpanan": "Gudang Audio",
              "status_alat": "tersedia",
              "id_number_pic": "PIC-01",
              "pic_name": "PIC Audio",
              "pic_phone": "081234567890",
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
      expect(items.first.idAlat, 8);
      expect(items.first.nama, 'Mikrofon');
      expect(items.first.kode, 'ALT-008');
      expect(items.first.tersedia, isTrue);
      expect(items.first.stokDiketahui, isTrue);
      expect(items.first.stok, 5);
      expect(items.first.jumlahUnit, 8);
      expect(items.first.lokasi, 'Gudang Audio');
      expect(items.first.namaPic, 'PIC Audio');
      expect(items.first.nomorHpPic, '081234567890');
      expect(items.first.deskripsi, 'Set mikrofon wireless');
      expect(items.first.gambar, 'http://127.0.0.1:8000/api/alats/8/image');
      expect(items.last.kategori, 'Audio');
      expect(items.last.lokasi, 'Gudang');
      expect(items.last.stok, 2);
      expect(items.last.dalamPerawatan, isTrue);
      expect(items.last.tersedia, isFalse);
    },
  );

  testWidgets('detail peralatan menampilkan field peralatan dari record API', (
    tester,
  ) async {
    final client = MockClient((request) async {
      expect(request.url.path, '/api/alats');
      return http.Response('''
        {
          "success": true,
          "data": [
            {
              "id_alat": 8,
              "kode_alat": "ALT-008",
              "name_alat": "Mikrofon",
              "deskripsi_alat": "Set mikrofon wireless",
              "stok": 5,
              "jumlah_unit": 8,
              "lokasi_penyimpanan": "Gudang Audio",
              "status_alat": "tersedia",
              "pic_name": "PIC Audio",
              "pic_phone": "081234567890"
            }
          ]
        }
        ''', 200);
    });

    await http.runWithClient(() async {
      final item = (await const ApiPeralatanDataSource().getAll()).single;
      await tester.pumpWidget(
        MaterialApp(home: PeralatanDetailScreen(peralatan: item)),
      );
      await tester.pumpAndSettle();

      expect(find.text('Kode Alat: ALT-008'), findsOneWidget);
      expect(find.text('Stok Peralatan'), findsOneWidget);
      expect(find.text('5 Unit'), findsOneWidget);
      expect(find.text('Jumlah Unit'), findsOneWidget);
      expect(find.text('8 Unit'), findsOneWidget);
      expect(find.text('Gudang Audio'), findsOneWidget);
      expect(find.text('PIC Audio'), findsOneWidget);
      expect(find.text('081234567890'), findsOneWidget);
      expect(find.text('Set mikrofon wireless'), findsOneWidget);
    }, () => client);
  });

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
