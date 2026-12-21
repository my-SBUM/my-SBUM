import 'package:flutter/material.dart';

import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_ruangan_api.dart';
import 'package:my_sbum/inti/rute/pengarah_aplikasi.dart';
import 'package:my_sbum/fitur/pengajuan/layar_pengajuan_ruangan_tahap_2.dart';
import 'package:my_sbum/fitur/pengajuan/layar_pengajuan_ruangan_tahap_3.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat_ditolak.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat_menunggu.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_lokal.dart';
import 'package:my_sbum/model/catatan_pengajuan.dart';
import 'package:my_sbum/model/ruangan.dart';

void main() {
  setUp(() {
    FlutterSecureStorage.setMockInitialValues({
      'mobile.session.http://127.0.0.1:8000': 'token-uji',
      'mobile.session.http://10.0.2.2:8000': 'token-uji',
    });
  });

  test(
    'daftar penanggung jawab diambil dari endpoint terautentikasi',
    () async {
      final client = MockClient((request) async {
        expect(request.url.path, '/api/room-responsibles');
        expect(request.headers['Authorization'], 'Bearer token-uji');
        return http.Response(
          '{"data":[{"id_number":"20001","name":"Dosen Aktif"}]}',
          200,
        );
      });

      final people = await http.runWithClient(
        () => const ApiRoomRequestDataSource().getResponsiblePeople(),
        () => client,
      );

      expect(people, hasLength(1));
      expect(people.single.idNumber, '20001');
      expect(people.single.name, 'Dosen Aktif');
    },
  );

  test(
    'riwayat ruangan dan status dibaca dari endpoint terautentikasi',
    () async {
      final client = MockClient((request) async {
        expect(request.url.path, '/api/room-requests');
        expect(request.headers['Authorization'], 'Bearer token-uji');
        return http.Response(
          '{"data":[{"id":42,"room_name":"Ruang Seminar","room_code":"A-201","image_url":"http://127.0.0.1:8000/api/rooms/8/image","capacity":80,"location":"Gedung A Lt. 2","facilities":["Proyektor","AC"],"room_pic_name":"PIC Ruangan","room_pic_phone":"081234567892","activity":"Seminar","date":"2026-12-07","start_time":"09:00:00","end_time":"11:30:00","status":"disetujui","responsible_name":"Dosen Aktif","reason":null,"approval_stages":[{"stage":"Penanggung Jawab","status":"disetujui"},{"stage":"PIC","status":"disetujui"},{"stage":"Admin SBUM","status":"disetujui"}],"rejected_by":null}]}',
          200,
        );
      });

      final records = await http.runWithClient(
        () => const ApiRoomRequestDataSource().getMyRoomRequests(),
        () => client,
      );

      expect(records, hasLength(1));
      expect(records.single.id, '#REQ-000042');
      expect(records.single.title, 'Ruang Seminar (A-201)');
      expect(records.single.status, 'Diterima');
      expect(records.single.date, '07-12-2026 • 09:00 – 11:30 WIB');
      expect(records.single.pic, contains('Dosen Aktif'));
      expect(
        records.single.roomImageUrl,
        'http://127.0.0.1:8000/api/rooms/8/image',
      );
      expect(records.single.capacity, 80);
      expect(records.single.location, 'Gedung A Lt. 2');
      expect(records.single.facilities, ['Proyektor', 'AC']);
      expect(records.single.roomPicName, 'PIC Ruangan');
      expect(records.single.roomPicPhone, '081234567892');
      expect(records.single.approvalStages.map((stage) => stage.status), [
        'disetujui',
        'disetujui',
        'disetujui',
      ]);
    },
  );

  test(
    'alasan penolakan dan tahap penolak dimuat dari riwayat ruangan',
    () async {
      final client = MockClient((request) async {
        return http.Response(
          '{"data":[{"id":43,"room_name":"Ruang Seminar","activity":"Seminar","date":"2026-12-07","start_time":"09:00:00","end_time":"11:30:00","status":"ditolak","responsible_name":"Dosen Aktif","reason":"Jadwal ruangan berbenturan.","rejected_by":"PIC","approval_stages":[{"stage":"Penanggung Jawab","status":"disetujui"},{"stage":"PIC","status":"ditolak"},{"stage":"Admin SBUM","status":"menunggu"}]}]}',
          200,
        );

        test(
          'alasan pembatalan oleh Kepala SBUM dimuat dari riwayat ruangan',
          () async {
            final client = MockClient((request) async {
              return http.Response(
                '{"data":[{"id":44,"room_name":"Ruang Rapat","activity":"Rapat","date":"2026-12-07","start_time":"09:00:00","end_time":"11:30:00","status":"dibatalkan","responsible_name":"Dosen Aktif","reason":"Kegiatan dibatalkan kepala.","rejected_by":"Kepala SBUM","approval_stages":[{"stage":"Penanggung Jawab","status":"disetujui"},{"stage":"PIC","status":"disetujui"},{"stage":"Admin SBUM","status":"menunggu"}]}]}',
                200,
              );
            });

            final records = await http.runWithClient(
              () => const ApiRoomRequestDataSource().getMyRoomRequests(),
              () => client,
            );

            expect(records.single.status, 'Dibatalkan');
            expect(records.single.reason, 'Kegiatan dibatalkan kepala.');
            expect(records.single.rejectedBy, 'Kepala SBUM');
          },
        );
      });

      final records = await http.runWithClient(
        () => const ApiRoomRequestDataSource().getMyRoomRequests(),
        () => client,
      );

      expect(records.single.reason, 'Jadwal ruangan berbenturan.');
      expect(records.single.rejectedBy, 'PIC');
      expect(records.single.approvalStages[1].status, 'ditolak');
    },
  );

  test('pengajuan ruangan dibatalkan melalui DELETE API', () async {
    final client = MockClient((request) async {
      expect(request.method, 'DELETE');
      expect(request.url.path, '/api/room-requests/42');
      expect(request.headers['Authorization'], 'Bearer token-uji');
      return http.Response(
        '{"message":"Pengajuan ruangan berhasil dibatalkan."}',
        200,
      );
    });

    await http.runWithClient(
      () => const ApiRoomRequestDataSource().cancel('#REQ-000042'),
      () => client,
    );
  });

  testWidgets('detail menunggu menampilkan PIC ruangan dari record riwayat', (
    tester,
  ) async {
    const record = RequestRecord(
      id: '#REQ-000042',
      title: 'Ruang Seminar (A-201)',
      date: '07-12-2026 • 09:00 – 11:30 WIB',
      pic: 'Seminar • Penanggung jawab: Dosen Aktif',
      status: 'Menunggu',
      isRoom: true,
      roomPicName: 'PIC Ruangan',
      roomPicPhone: '081234567892',
    );

    await tester.pumpWidget(
      const MaterialApp(home: MenungguScreen(record: record)),
    );
    await tester.pump();

    expect(find.text('PIC Ruangan'), findsOneWidget);
    expect(find.text('081234567892'), findsOneWidget);
  });

  testWidgets('detail ditolak menampilkan tahapan dan alasan penolakan', (
    tester,
  ) async {
    const record = RequestRecord(
      id: '#REQ-000043',
      title: 'Ruang Seminar',
      date: '07-12-2026 • 09:00 – 11:30 WIB',
      pic: 'Seminar • Penanggung jawab: Dosen Aktif',
      status: 'Ditolak',
      isRoom: true,
      reason: 'Jadwal ruangan berbenturan.',
      rejectedBy: 'PIC',
      approvalStages: [
        ApprovalStage(stage: 'Penanggung Jawab', status: 'disetujui'),
        ApprovalStage(stage: 'PIC', status: 'ditolak'),
        ApprovalStage(stage: 'Admin SBUM', status: 'menunggu'),
      ],
    );

    await tester.pumpWidget(
      const MaterialApp(home: DitolakScreen(record: record)),
    );
    await tester.pump();

    expect(find.text('Tahap Persetujuan'), findsOneWidget);
    expect(
      find.textContaining('Alasan penolakan: Jadwal ruangan berbenturan.'),
      findsOneWidget,
    );
    expect(find.text('Ditolak oleh: PIC'), findsOneWidget);
    expect(find.text('Penanggung Jawab'), findsOneWidget);
    expect(find.text('Admin SBUM'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('detail pembatalan menampilkan alasan dan pembatal oleh Kepala', (
    tester,
  ) async {
    const record = RequestRecord(
      id: '#REQ-000044',
      title: 'Ruang Rapat',
      date: '07-12-2026 • 09:00 – 11:30 WIB',
      pic: 'Rapat • Penanggung jawab: Dosen Aktif',
      status: 'Dibatalkan',
      isRoom: true,
      reason: 'Kegiatan dibatalkan kepala.',
      rejectedBy: 'Kepala SBUM',
    );

    await tester.pumpWidget(
      const MaterialApp(home: DitolakScreen(record: record)),
    );
    await tester.pump();

    expect(find.text('Dibatalkan'), findsWidgets);
    expect(find.text('Pengajuan Dibatalkan'), findsOneWidget);
    expect(
      find.textContaining('Alasan pembatalan: Kegiatan dibatalkan kepala.'),
      findsOneWidget,
    );
    expect(find.text('Dibatalkan oleh: Kepala SBUM'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('halaman riwayat menampilkan status dari database API', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final client = MockClient((request) async {
      if (request.url.path == '/api/room-requests') {
        return http.Response(
          '{"data":[{"id":42,"room_name":"Ruang Seminar","room_code":"A-201","activity":"Seminar","date":"2026-12-07","start_time":"09:00:00","end_time":"11:30:00","status":"disetujui","responsible_name":"Dosen Aktif","reason":null}]}',
          200,
        );
      }
      if (request.url.path == '/api/equipment-requests') {
        return http.Response('{"data":[]}', 200);
      }
      return http.Response('{}', 404);
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: RiwayatScreen()));
      await tester.pumpAndSettle();

      expect(find.text('Ruang Seminar'), findsOneWidget);
      expect(find.text('Diterima'), findsWidgets);
      expect(find.textContaining('07-12-2026'), findsOneWidget);
      expect(find.textContaining('Dosen Aktif'), findsOneWidget);
      expect(tester.takeException(), isNull);
    }, () => client);
  });

  testWidgets('pembatalan ruangan dari riwayat menghapus data melalui API', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(460, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    var deleteCalled = false;
    final client = MockClient((request) async {
      if (request.method == 'GET' && request.url.path == '/api/room-requests') {
        return http.Response(
          '{"data":[{"id":42,"room_name":"Ruang Seminar","room_code":"A-201","activity":"Seminar","date":"2026-12-08","start_time":"09:00:00","end_time":"11:30:00","status":"menunggu","responsible_name":"Dosen Aktif","reason":null}]}',
          200,
        );
      }
      if (request.method == 'GET' &&
          request.url.path == '/api/equipment-requests') {
        return http.Response('{"data":[]}', 200);
      }
      if (request.method == 'DELETE' &&
          request.url.path == '/api/room-requests/42') {
        deleteCalled = true;
        return http.Response(
          '{"message":"Pengajuan ruangan berhasil dibatalkan."}',
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: RiwayatScreen()));
      await tester.pumpAndSettle();

      expect(find.text('Ruang Seminar'), findsOneWidget);
      await tester.tap(find.widgetWithText(ElevatedButton, 'Batalkan').last);
      await tester.pumpAndSettle();
      await tester.tap(find.widgetWithText(ElevatedButton, 'Batalkan').last);
      await tester.pumpAndSettle();

      expect(deleteCalled, isTrue);
      expect(find.text('Ruang Seminar'), findsNothing);
      expect(tester.takeException(), isNull);
    }, () => client);
  });

  testWidgets('detail riwayat dapat dibuka dan filter dibatalkan tersedia', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(460, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    const request = RequestRecord(
      id: '#REQ-000042',
      title: 'Ruang Seminar (A-201)',
      date: '08-12-2026 • 09:00 – 11:30 WIB',
      pic: 'Seminar • Penanggung jawab: Dosen Aktif',
      status: 'Menunggu',
      isRoom: true,
    );

    await tester.pumpWidget(
      MaterialApp(
        home: RiwayatScreen(historyLoader: () async => [request]),
        onGenerateRoute: AppRouter.generate,
      ),
    );
    await tester.pumpAndSettle();

    expect(
      const LocalRequestDataSource().getStatuses(),
      contains('Dibatalkan'),
    );
    await tester.tap(find.widgetWithText(ElevatedButton, 'Lihat Detail'));
    await tester.pumpAndSettle();

    expect(find.text('Detail Menunggu'), findsOneWidget);
    expect(find.text('Ruang Seminar'), findsWidgets);
  });

  test(
    'pengajuan ruangan dikirim dengan autentikasi tanpa lampiran PDF',
    () async {
      final client = MockClient((request) async {
        expect(request.method, 'POST');
        expect(request.url.path, '/api/room-requests');
        expect(request.headers['Authorization'], 'Bearer token-uji');
        expect(request.headers['content-type'], 'application/json');
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['room_id'], 8);
        expect(body['jenis_kegiatan'], 'akademik');
        expect(body, isNot(contains('attachment')));
        return http.Response(
          '{"message":"Pengajuan ruangan berhasil disimpan.","data":{"id":1,"status":"menunggu"}}',
          201,
        );
      });

      await http.runWithClient(
        () => const ApiRoomRequestDataSource().submit(
          roomId: 8,
          responsibleIdNumber: '20001',
          activity: 'Seminar',
          jenisKegiatan: 'akademik',
          date: '2026-12-07',
          startTime: '09:00',
          endTime: '11:00',
          notes: 'Kegiatan mahasiswa',
        ),
        () => client,
      );
    },
  );

  testWidgets('form tahap dua menampilkan nama dosen dari API', (tester) async {
    tester.view.physicalSize = const Size(320, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final client = MockClient((request) async {
      if (request.url.path == '/api/room-responsibles') {
        return http.Response(
          '{"data":[{"id_number":"20001","name":"Dosen Aktif"}]}',
          200,
        );
      }
      if (request.url.path == '/api/me') {
        return http.Response(
          '{"id_number":"10001","name":"Peminjam","role":"mahasiswa","email":"peminjam@example.test","phone_number":"081234567890","profile_picture":null}',
          200,
        );
      }
      return http.Response('{}', 404);
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(
        const MaterialApp(
          home: IsiFoRuanganScreen(
            initialDate: '07/12/2026',
            initialStartTime: '09:00',
            initialEndTime: '11:00',
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Lampiran PDF (opsional)'), findsNothing);
      final dropdowns = find.byType(DropdownButton<String>);
      expect(dropdowns, findsNWidgets(1));
      await tester.tap(dropdowns.first);
      await tester.pumpAndSettle();
      expect(find.text('Dosen Aktif'), findsOneWidget);
      await tester.tap(find.text('Dosen Aktif'));
      await tester.pumpAndSettle();

      expect(
        tester.widget<DropdownButton<String>>(dropdowns.last).value,
        '20001',
      );
      expect(tester.takeException(), isNull);
    }, () => client);
  });

  testWidgets('konfirmasi mengirim pengajuan ruangan ke API', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final requestArguments = {
      'ruangan': const Ruangan(
        idRuangan: 8,
        nama: 'Ruang Seminar',
        lokasi: 'Gedung A Lt. 2',
        kapasitas: 60,
        tersedia: true,
        kodeRuangan: 'A-201',
      ),
      'kegiatan': 'Seminar',
      'jenisKegiatan': 'akademik',
      'penanggungJawab': 'Dosen Aktif',
      'penanggungJawabId': '20001',
      'tanggal': '07/12/2026',
      'tanggalApi': '2026-12-07',
      'jamMulai': '09:00',
      'jamSelesai': '11:00',
      'keterangan': 'Kegiatan mahasiswa',
    };

    final client = MockClient((request) async {
      if (request.url.path == '/api/room-requests') {
        expect(request.method, 'POST');
        expect(request.headers['Authorization'], 'Bearer token-uji');
        expect(request.headers['content-type'], 'application/json');
        return http.Response(
          '{"message":"Pengajuan ruangan berhasil disimpan.","data":{"id":1,"status":"menunggu"}}',
          201,
        );
      }
      if (request.url.path == '/api/me') {
        return http.Response(
          '{"id_number":"10001","name":"Peminjam","role":"mahasiswa","email":"peminjam@example.test","phone_number":"081234567890","profile_picture":null}',
          200,
        );
      }
      return http.Response('{}', 404);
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
                builder: (_) => const KonfirmasiPengajuanScreen(),
              );
            }
            return MaterialPageRoute<void>(
              builder: (_) => const Scaffold(body: Text('Pengajuan tersimpan')),
            );
          },
        ),
      );
      await tester.pumpAndSettle();

      await tester.ensureVisible(
        find.widgetWithText(ElevatedButton, 'Konfirmasi'),
      );
      await tester.tap(find.widgetWithText(ElevatedButton, 'Konfirmasi'));
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.byType(Checkbox));
      await tester.tap(find.byType(Checkbox));
      await tester.pump();
      await tester.tap(find.text('Ya, Ajukan'));
      await tester.pumpAndSettle();

      expect(find.text('Pengajuan tersimpan'), findsOneWidget);
      expect(tester.takeException(), isNull);
    }, () => client);
  });
}
