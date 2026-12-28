import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_peralatan_api.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/fitur/pengajuan/layar_pengajuan_peralatan_tahap_3.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat.dart';
import 'package:my_sbum/model/peralatan.dart';

void main() {
  setUp(() {
    FlutterSecureStorage.setMockInitialValues({
      'mobile.session.http://127.0.0.1:8000': 'token-uji',
      'mobile.session.http://10.0.2.2:8000': 'token-uji',
    });
  });

  test(
    'pengajuan alat dikirim ke API dengan identitas dan jumlah stok',
    () async {
      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/equipment-requests');
        expect(request.headers['Authorization'], 'Bearer token-uji');
        expect(request.headers['Content-Type'], 'application/json');
        expect(jsonDecode(request.body), {
          'equipment_id': 8,
          'responsible_id_number': '20001',
          'activity': 'Dokumentasi kegiatan',
          'date': '2026-12-08',
          'start_time': '09:00',
          'end_time': '11:30',
          'quantity': 1,
          'notes': 'Kamera untuk acara kampus',
        });
        return http.Response(
          '{"message":"Pengajuan peralatan berhasil disimpan.","data":{"id":12,"status":"menunggu"}}',
          201,
        );
      });

      await http.runWithClient(
        () => const ApiEquipmentRequestDataSource().submit(
          equipmentId: 8,
          responsibleIdNumber: '20001',
          activity: 'Dokumentasi kegiatan',
          date: '2026-12-08',
          startTime: '09:00',
          endTime: '11:30',
          quantity: 1,
          notes: 'Kamera untuk acara kampus',
        ),
        () => client,
      );
    },
  );

  test('riwayat alat dipetakan dari respons server', () async {
    final client = MockClient((request) async {
      expect(request.method, 'GET');
      expect(request.url.path, '/api/equipment-requests');
      expect(request.headers['Authorization'], 'Bearer token-uji');
      return http.Response(
        '{"data":[{"id":12,"equipment_name":"Kamera","equipment_code":"ALT-008","image_url":"http://127.0.0.1:8000/api/alats/8/image","equipment_location":"Gudang Utama","equipment_stock":5,"equipment_description":"Kamera dokumentasi","equipment_pic_name":"PIC Alat","equipment_pic_phone":"081234567890","activity":"Dokumentasi kegiatan","date":"2026-12-08","start_time":"09:00:00","end_time":"11:30:00","status":"menunggu","quantity":1,"responsible_name":"Dosen Aktif","reason":null,"approval_stages":[{"stage":"Penanggung Jawab","status":"menunggu"},{"stage":"PIC","status":"menunggu"},{"stage":"Admin SBUM","status":"menunggu"}],"rejected_by":null}]}',
        200,
      );
    });

    final requests = await http.runWithClient(
      () => const ApiEquipmentRequestDataSource().getMyEquipmentRequests(),
      () => client,
    );

    expect(requests, hasLength(1));
    expect(requests.single.id, '#EQP-000012');
    expect(requests.single.title, 'Kamera (ALT-008)');
    expect(
      requests.single.pic,
      'Dokumentasi kegiatan • 1 unit • Penanggung jawab: Dosen Aktif',
    );
    expect(requests.single.quantity, 1);
    expect(
      requests.single.equipmentImageUrl,
      'http://127.0.0.1:8000/api/alats/8/image',
    );
    expect(requests.single.equipmentCode, 'ALT-008');
    expect(requests.single.equipmentLocation, 'Gudang Utama');
    expect(requests.single.equipmentStock, 5);
    expect(requests.single.equipmentPicName, 'PIC Alat');
    expect(requests.single.status, 'Menunggu');
    expect(requests.single.isRoom, isFalse);
    expect(requests.single.approvalStages.map((stage) => stage.status), [
      'menunggu',
      'menunggu',
      'menunggu',
    ]);
  });

  test('pengajuan alat dibatalkan melalui DELETE API', () async {
    final client = MockClient((request) async {
      expect(request.method, 'DELETE');
      expect(request.url.path, '/api/equipment-requests/12');
      expect(request.headers['Authorization'], 'Bearer token-uji');
      return http.Response(
        '{"message":"Pengajuan peralatan berhasil dibatalkan."}',
        200,
      );
    });

    await http.runWithClient(
      () => const ApiEquipmentRequestDataSource().cancel('#EQP-000012'),
      () => client,
    );
  });

  testWidgets('halaman riwayat menampilkan pengajuan peralatan dari server', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.url.path == '/api/room-requests') {
        return http.Response('{"data":[]}', 200);
      }
      if (request.url.path == '/api/equipment-requests') {
        return http.Response(
          '{"data":[{"id":12,"equipment_name":"Kamera","equipment_code":"ALT-008","activity":"Dokumentasi kegiatan","date":"2026-12-08","start_time":"09:00:00","end_time":"11:30:00","status":"menunggu","quantity":1,"responsible_name":"Dosen Aktif","reason":null}]}',
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: RiwayatScreen()));
      await tester.pumpAndSettle();

      expect(find.text('Kamera'), findsOneWidget);
      expect(
        find.text('Riwayat peminjaman ruangan dan peralatan'),
        findsOneWidget,
      );
      expect(tester.takeException(), isNull);
    }, () => client);
  });

  testWidgets('riwayat yang berhasil tetap tampil jika endpoint lain gagal', (
    tester,
  ) async {
    final client = MockClient((request) async {
      if (request.url.path == '/api/room-requests') {
        return http.Response(
          '{"data":[{"id":42,"room_name":"Ruang Seminar","room_code":"A-201","activity":"Seminar","date":"2026-12-08","start_time":"09:00:00","end_time":"11:30:00","status":"menunggu","responsible_name":"Dosen Aktif"}]}',
          200,
        );
      }
      if (request.url.path == '/api/equipment-requests') {
        return http.Response('{"message":"Endpoint belum tersedia"}', 404);
      }
      return http.Response('{}', 404);
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: RiwayatScreen()));
      await tester.pumpAndSettle();

      expect(find.text('Ruang Seminar'), findsOneWidget);
      expect(
        find.textContaining('Sebagian riwayat gagal dimuat'),
        findsOneWidget,
      );
      expect(find.textContaining('Peralatan:'), findsOneWidget);
      expect(find.textContaining('Riwayat gagal dimuat:'), findsNothing);
      expect(tester.takeException(), isNull);
    }, () => client);
  });

  testWidgets('konfirmasi form mengirim permintaan alat ke server', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final requestArguments = {
      'peralatan': const Peralatan(
        idAlat: 8,
        nama: 'Kamera',
        stok: 1,
        lokasi: 'Gudang',
      ),
      'kegiatan': 'Dokumentasi kegiatan',
      'penanggungJawab': 'Dosen Aktif',
      'penanggungJawabId': '20001',
      'tanggal': '08/12/2026',
      'jamMulai': '09:00',
      'jamSelesai': '11:30',
      'jumlahUnit': '1 unit',
      'keterangan': 'Kamera untuk acara kampus',
    };
    final client = MockClient((request) async {
      expect(request.url.path, '/api/equipment-requests');
      expect(request.method, 'POST');
      expect(request.headers['Authorization'], 'Bearer token-uji');
      expect(jsonDecode(request.body), {
        'equipment_id': 8,
        'responsible_id_number': '20001',
        'activity': 'Dokumentasi kegiatan',
        'date': '2026-12-08',
        'start_time': '09:00',
        'end_time': '11:30',
        'quantity': 1,
        'notes': 'Kamera untuk acara kampus',
      });
      return http.Response(
        '{"message":"Pengajuan peralatan berhasil disimpan.","data":{"id":12,"status":"menunggu"}}',
        201,
      );
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(
        MaterialApp(
          initialRoute: '/confirm',
          onGenerateRoute: (settings) {
            if (settings.name == '/confirm') {
              return MaterialPageRoute<void>(
                settings: RouteSettings(
                  name: settings.name,
                  arguments: requestArguments,
                ),
                builder: (_) => const KonfirmasiPengajuanPeralatanScreen(),
              );
            }
            if (settings.name == AppRoutes.pengajuanBerhasil) {
              return MaterialPageRoute<void>(
                builder: (_) =>
                    const Scaffold(body: Text('Pengajuan tersimpan')),
              );
            }
            return null;
          },
        ),
      );
      await tester.pumpAndSettle();
      await tester.ensureVisible(
        find.widgetWithText(ElevatedButton, 'Konfirmasi Pengajuan'),
      );
      await tester.tap(
        find.widgetWithText(ElevatedButton, 'Konfirmasi Pengajuan'),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byType(Checkbox));
      await tester.pump();
      await tester.tap(find.text('Ya, Ajukan'));
      await tester.pumpAndSettle();

      expect(find.text('Pengajuan tersimpan'), findsOneWidget);
      expect(tester.takeException(), isNull);
    }, () => client);
  });
}
