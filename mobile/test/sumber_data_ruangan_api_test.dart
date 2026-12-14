import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_ruangan_api.dart';

void main() {
  test('katalog memetakan ruangan dan fasilitas dari API', () async {
    final client = MockClient((request) async {
      expect(request.url.path, '/api/rooms');
      expect(request.headers['Accept'], 'application/json');
      return http.Response('''
        {
          "data": [
            {
              "id": 8,
              "name": "Ruang Seminar",
              "room_code": "A-201",
              "description": "Untuk seminar",
              "pic_name": "PIC Ruangan",
              "pic_phone": "081234567890",
              "building": "Gedung A",
              "floor": 2,
              "location": "Gedung A Lt. 2",
              "capacity": 60,
              "status": "maintenance",
              "facilities": ["Proyektor", "AC"],
              "image_url": "http://127.0.0.1:8000/api/rooms/8/image"
            }
          ]
        }
        ''', 200);
    });

    final rooms = await http.runWithClient(
      () => const ApiRuanganDataSource().getAll(),
      () => client,
    );

    expect(rooms, hasLength(1));
    expect(rooms.single.idRuangan, 8);
    expect(rooms.single.nama, 'Ruang Seminar');
    expect(rooms.single.kodeRuangan, 'A-201');
    expect(rooms.single.deskripsi, 'Untuk seminar');
    expect(rooms.single.namaPic, 'PIC Ruangan');
    expect(rooms.single.nomorHpPic, '081234567890');
    expect(rooms.single.gedung, 'Gedung A');
    expect(rooms.single.lokasi, 'Gedung A Lt. 2');
    expect(rooms.single.kapasitas, 60);
    expect(rooms.single.tersedia, isFalse);
    expect(rooms.single.dalamPerawatan, isTrue);
    expect(rooms.single.fasilitas, ['Proyektor', 'AC']);
    expect(rooms.single.gambar, 'http://127.0.0.1:8000/api/rooms/8/image');
  });

  test('error server tidak diganti dengan katalog contoh', () async {
    await http.runWithClient(
      () => expectLater(
        const ApiRuanganDataSource().getAll(),
        throwsA(
          isA<RuanganCatalogException>().having(
            (error) => error.message,
            'message',
            'Gagal memuat katalog ruangan (HTTP 500).',
          ),
        ),
      ),
      () => MockClient((_) async => http.Response('{}', 500)),
    );
  });
}
