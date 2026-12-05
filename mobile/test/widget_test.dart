import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/komponen/latar_aplikasi.dart';
import 'package:my_sbum/inti/rute/pengarah_aplikasi.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_notifikasi_lokal.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_pengajuan.dart';
import 'package:my_sbum/fitur/autentikasi/layar_masuk.dart';
import 'package:my_sbum/fitur/splash/layar_splash.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_peralatan.dart';
import 'package:my_sbum/fitur/peralatan/layar_peralatan.dart';
import 'package:my_sbum/model/ruangan.dart';
import 'package:my_sbum/fitur/ruangan/layar_detail_ruangan.dart';
import 'package:my_sbum/fitur/ruangan/layar_ruangan_lainnya.dart';
import 'package:my_sbum/fitur/ruangan/layar_ruangan.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat_diterima.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat_ditolak.dart';
import 'package:my_sbum/fitur/riwayat/layar_riwayat_menunggu.dart';
import 'package:my_sbum/fitur/profil/layar_ubah_profil.dart';
import 'package:my_sbum/main.dart';

void main() {
  test('equipment repository reads the catalog from the API', () async {
    final catalog = [
      for (var index = 0; index < 5; index++)
        {
          'id_alat': index + 1,
          'kode_alat': 'ALT-${index + 1}',
          'name_alat': 'Peralatan ${index + 1}',
          'status_alat': index == 4 ? 'tidak tersedia' : 'tersedia',
        },
    ];

    await http.runWithClient(
      () async {
        final repository = const PeralatanRepositoryImpl();
        final equipment = await repository.getAll();
        final additional = await repository.getAdditional();

        expect(equipment, hasLength(5));
        expect(equipment.where((item) => item.tersedia), hasLength(4));
        expect(additional, hasLength(1));
        expect(additional.single.nama, 'Peralatan 5');
      },
      () => MockClient(
        (_) async => http.Response(jsonEncode({'data': catalog}), 200),
      ),
    );
  });

  testWidgets('equipment page displays records returned by the API', (
    WidgetTester tester,
  ) async {
    final catalog = [
      {
        'id_alat': 1,
        'kode_alat': 'ALT-ADMIN-1',
        'name_alat': 'Kamera Admin',
        'status_alat': 'tersedia',
      },
    ];

    await http.runWithClient(
      () async {
        await tester.pumpWidget(const MaterialApp(home: PeralatanScreen()));
        await tester.pumpAndSettle();

        expect(find.text('Kamera Admin'), findsOneWidget);
        expect(find.text('Stok: 1 Unit'), findsNothing);
        expect(find.text('Status: TERSEDIA'), findsOneWidget);
      },
      () => MockClient(
        (_) async => http.Response(jsonEncode({'data': catalog}), 200),
      ),
    );
  });

  test('history and notification fixtures are provided by data sources', () {
    expect(const RequestRepositoryImpl().getAll(), hasLength(3));
    expect(
      const LocalNotificationDataSource().getAll().where(
        (notification) => notification.isNew,
      ),
      hasLength(2),
    );
  });

  testWidgets('app background loads platform-specific SVG assets', (
    WidgetTester tester,
  ) async {
    try {
      for (final platform in [TargetPlatform.android, TargetPlatform.iOS]) {
        debugDefaultTargetPlatformOverride = platform;
        await tester.pumpWidget(
          const MaterialApp(home: AppBackground(child: SizedBox.expand())),
        );
        await tester.pumpAndSettle();

        expect(find.byType(SvgPicture), findsOneWidget);
        expect(tester.takeException(), isNull);
      }
    } finally {
      debugDefaultTargetPlatformOverride = null;
    }
  });

  testWidgets('app opens on splash then continues to login', (
    WidgetTester tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    await tester.pumpWidget(const MyApp());

    expect(find.byType(SplashScreen), findsOneWidget);
    await tester.pump(const Duration(seconds: 3));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('named room route opens the room screen', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        initialRoute: AppRoutes.ruangan,
        onGenerateRoute: AppRouter.generate,
      ),
    );

    expect(find.byType(RuanganScreen), findsOneWidget);
  });

  testWidgets('edit profile tile opens the profile form', (
    WidgetTester tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({
      'mobile.session.http://127.0.0.1:8000': 'token-uji',
      'mobile.session.http://10.0.2.2:8000': 'token-uji',
    });
    final client = MockClient((request) async {
      expect(request.url.path, '/api/me');
      return http.Response(
        '{"id_number":"123","name":"Uji","role":"mahasiswa","email":"uji@example.test","phone_number":"081234567890","profile_picture":null}',
        200,
      );
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(
        MaterialApp(
          initialRoute: AppRoutes.profilSaya,
          onGenerateRoute: AppRouter.generate,
        ),
      );
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Edit Profil'));
      await tester.tap(find.text('Edit Profil'));
      await tester.pumpAndSettle();

      expect(find.byType(UbahProfilScreen), findsOneWidget);
      expect(find.text('Ubah Profil'), findsOneWidget);
      expect(find.text('Uji'), findsOneWidget);
    }, () => client);
  });

  testWidgets('rejected history route shows rejected requests', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        initialRoute: AppRoutes.riwayatDitolak,
        onGenerateRoute: AppRouter.generate,
      ),
    );
    await tester.pump();

    expect(find.text('Riwayat Ditolak'), findsOneWidget);
    expect(find.text('Ruang Lab Komputer'), findsOneWidget);
    expect(find.textContaining('Alasan penolakan:'), findsOneWidget);
    expect(find.text('Ubah Password'), findsNothing);
  });

  testWidgets('history status filters stay on the list and filter records', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(MaterialApp(home: const RiwayatScreen()));
    await tester.pump();

    await tester.tap(find.text('Diterima').first);
    await tester.pumpAndSettle();

    expect(find.text('Proyektor Epson LCI'), findsOneWidget);
    expect(find.text('Ruang Kelas A101'), findsNothing);
    expect(find.text('1 data'), findsOneWidget);
    expect(find.byType(RiwayatScreen), findsOneWidget);
  });

  testWidgets(
    'pending history detail opens the pending screen with its record',
    (WidgetTester tester) async {
      final record = const RequestRepositoryImpl().getAll().first;

      await tester.pumpWidget(
        MaterialApp(
          initialRoute: AppRoutes.riwayat,
          onGenerateRoute: AppRouter.generate,
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text(record.title));
      await tester.pumpAndSettle();

      expect(find.byType(MenungguScreen), findsOneWidget);
      expect(find.text('Detail Menunggu'), findsOneWidget);
      expect(find.text(record.title), findsOneWidget);
      expect(find.text(record.id), findsOneWidget);
      expect(find.text(record.pic), findsOneWidget);
    },
  );

  testWidgets(
    'history detail buttons navigate by status without changing filter',
    (WidgetTester tester) async {
      const details = {
        'Menunggu': (route: AppRoutes.riwayatMenunggu, button: 'Lihat Detail'),
        'Diterima': (
          route: AppRoutes.riwayatDiterima,
          button: 'Lihat Detail Peminjaman',
        ),
        'Ditolak': (
          route: AppRoutes.riwayatDitolak,
          button: 'Lihat Detail Alasan',
        ),
      };

      for (final record in const RequestRepositoryImpl().getAll()) {
        final detail = details[record.status]!;
        final observer = _RecordingNavigatorObserver();

        await tester.pumpWidget(
          MaterialApp(
            initialRoute: AppRoutes.riwayat,
            onGenerateRoute: AppRouter.generate,
            navigatorObservers: [observer],
          ),
        );
        await tester.pumpAndSettle();
        await tester.tap(find.text(record.status).first);
        await tester.pumpAndSettle();
        await tester.ensureVisible(find.text(detail.button));
        await tester.tap(find.text(detail.button));
        await tester.pumpAndSettle();

        expect(observer.pushedRouteName, detail.route);
        expect(observer.pushedArguments, same(record));
        expect(find.text('Detail ${record.status}'), findsOneWidget);
        expect(find.text(record.title), findsOneWidget);

        Navigator.of(tester.element(find.text('Detail ${record.status}')))
            .pop();
        await tester.pumpAndSettle();

        expect(find.text('1 data'), findsOneWidget);
        expect(find.text(record.title), findsOneWidget);
        for (final otherRecord in const RequestRepositoryImpl().getAll()) {
          if (otherRecord.status != record.status) {
            expect(find.text(otherRecord.title), findsNothing);
          }
        }
      }
    },
  );

  testWidgets('history cards open their matching status detail screens', (
    WidgetTester tester,
  ) async {
    final records = const RequestRepositoryImpl().getAll();
    for (final record in records) {
      await tester.pumpWidget(
        MaterialApp(
          initialRoute: AppRoutes.riwayat,
          onGenerateRoute: AppRouter.generate,
        ),
      );
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text(record.title));
      await tester.tap(find.text(record.title));
      await tester.pumpAndSettle();

      expect(find.text(record.title), findsOneWidget);
      expect(find.text('Detail ${record.status}'), findsOneWidget);
      switch (record.status) {
        case 'Menunggu':
          expect(find.byType(MenungguScreen), findsOneWidget);
        case 'Diterima':
          expect(find.byType(DiterimaScreen), findsOneWidget);
        case 'Ditolak':
          expect(find.byType(DitolakScreen), findsOneWidget);
      }
    }
  });

  testWidgets('room catalog filters, searches, sorts, and changes layout', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final catalog = [
      for (var index = 0; index < 4; index++)
        _roomJson(
          index + 1,
          'Preview ${index + 1}',
          'Gedung A',
          20,
          'tersedia',
        ),
      _roomJson(5, 'Ruang Kelas A102', 'Gedung A', 40, 'tersedia'),
      _roomJson(6, 'Ruang Kelas A103', 'Gedung A', 36, 'tersedia'),
      _roomJson(7, 'Lab Komputer', 'Gedung C', 35, 'tidak_tersedia'),
      _roomJson(8, 'Ruang Seminar B201', 'Gedung B', 90, 'tidak_tersedia'),
      _roomJson(9, 'Ruang Diskusi A301', 'Gedung A', 15, 'tersedia'),
      _roomJson(10, 'Auditorium E101', 'Gedung E', 250, 'maintenance'),
      _roomJson(11, 'Studio Musik E102', 'Gedung E', 0, 'tersedia'),
      _roomJson(12, 'Ruang Rapat B301', 'Gedung B', 25, 'tersedia'),
    ];

    await http.runWithClient(
      () async {
        await tester.pumpWidget(
          const MaterialApp(home: RuanganLainnyaScreen()),
        );
        await tester.pumpAndSettle();

        expect(find.text('Ruang Kelas A102'), findsOneWidget);
        expect(_roomCount(8), findsOneWidget);

        final buildingFilters = find.byWidgetPredicate(
          (widget) =>
              widget is ListView && widget.scrollDirection == Axis.horizontal,
        );
        await tester.drag(buildingFilters, const Offset(-300, 0));
        await tester.pumpAndSettle();
        await tester.tap(find.text('Gedung B'));
        await tester.pump();
        expect(find.text('Ruang Seminar B201'), findsOneWidget);
        expect(find.text('Ruang Rapat B301'), findsOneWidget);
        expect(find.text('Ruang Kelas A102'), findsNothing);
        expect(_roomCount(2), findsOneWidget);

        await tester.drag(buildingFilters, const Offset(300, 0));
        await tester.pumpAndSettle();
        await tester.tap(find.text('Semua Gedung'));
        await tester.pump();
        await tester.enterText(find.byType(TextField), 'Auditorium');
        await tester.pump();
        expect(find.text('Auditorium E101'), findsOneWidget);
        expect(_roomCount(1), findsOneWidget);

        await tester.enterText(find.byType(TextField), '');
        await tester.pump();

        await tester.tap(find.byType(DropdownButton<String>));
        await tester.pumpAndSettle();
        await tester.tap(find.text('Kapasitas').last);
        await tester.pumpAndSettle();
        expect(
          tester
              .widget<DropdownButton<String>>(
                find.byType(DropdownButton<String>),
              )
              .value,
          'Kapasitas',
        );
        expect(
          tester.getTopLeft(find.text('Auditorium E101')).dy,
          lessThan(tester.getTopLeft(find.text('Ruang Kelas A102')).dy),
        );

        await tester.tap(find.byType(DropdownButton<String>));
        await tester.pumpAndSettle();
        await tester.tap(find.text('Nama').last);
        await tester.pumpAndSettle();
        expect(
          tester
              .widget<DropdownButton<String>>(
                find.byType(DropdownButton<String>),
              )
              .value,
          'Nama',
        );
        expect(
          tester.getTopLeft(find.text('Ruang Kelas A102')).dy,
          lessThan(tester.getTopLeft(find.text('Ruang Seminar B201')).dy),
        );

        await tester.tap(find.byIcon(Icons.grid_view_rounded));
        await tester.pump();
        expect(find.byType(GridView), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
      () {
        return MockClient(
          (_) async => http.Response(jsonEncode({'data': catalog}), 200),
        );
      },
    );
  });

  testWidgets('room detail lets users continue without selecting a session', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(320, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: RuanganDetailScreen(
          ruangan: const Ruangan(
            nama: 'Ruang Kelas untuk Kegiatan dan Pertemuan Kampus',
            lokasi: 'Gedung A',
            kapasitas: 30,
            tersedia: true,
          ),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('Sesi Jadwal Hari Ini'), findsNothing);

    final requestButton = tester.widget<ElevatedButton>(
      find.widgetWithText(ElevatedButton, 'Ajukan Peminjaman'),
    );
    expect(requestButton.onPressed, isNotNull);
    expect(tester.takeException(), isNull);
  });
}

Map<String, Object?> _roomJson(
  int id,
  String name,
  String building,
  int capacity,
  String status,
) => {
  'id': id,
  'name': name,
  'building': building,
  'floor': 1,
  'location': '$building Lt. 1',
  'capacity': capacity,
  'status': status,
  'facilities': <String>[],
  'image_url': null,
};

class _RecordingNavigatorObserver extends NavigatorObserver {
  String? pushedRouteName;
  Object? pushedArguments;

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    pushedRouteName = route.settings.name;
    pushedArguments = route.settings.arguments;
  }
}

Finder _roomCount(int count) => find.byWidgetPredicate(
  (widget) =>
      widget is RichText &&
      widget.text.toPlainText() == '$count ruangan ditemukan',
);
