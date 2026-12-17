import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/fitur/pengajuan/layar_pengajuan_peralatan_tahap_2.dart';
import 'package:my_sbum/model/peralatan.dart';

Future<void> _pumpForm(
  WidgetTester tester, {
  required Peralatan equipment,
  required http.Client client,
}) async {
  await http.runWithClient(() async {
    await tester.pumpWidget(
      MaterialApp(
        onGenerateRoute: (settings) => MaterialPageRoute<void>(
          settings: RouteSettings(arguments: {'peralatan': equipment}),
          builder: (_) => const IsiFoPeralatanScreen(),
        ),
      ),
    );
    await tester.pumpAndSettle();
  }, () => client);
}

void main() {
  setUp(() {
    FlutterSecureStorage.setMockInitialValues({
      'mobile.session.https://mysbum.site': 'token-uji',
      'mobile.session.http://127.0.0.1:8000': 'token-uji',
      'mobile.session.http://10.0.2.2:8000': 'token-uji',
    });
  });

  testWidgets('pilihan pinjaman dibatasi stok yang masih tersedia', (
    tester,
  ) async {
    final client = MockClient((request) async {
      expect(request.url.path, '/api/room-responsibles');
      expect(request.headers['Authorization'], 'Bearer token-uji');
      return http.Response(
        '{"data":[{"id_number":"20001","name":"Penanggung Jawab Database"}]}',
        200,
      );
    });

    await _pumpForm(
      tester,
      client: client,
      equipment: const Peralatan(
        nama: 'Kamera',
        stok: 1,
        jumlahUnit: 5,
        lokasi: 'Gudang',
      ),
    );

    final dropdowns = find.byType(DropdownButton<String>);
    await tester.tap(dropdowns.first);
    await tester.pumpAndSettle();
    expect(find.text('Penanggung Jawab Database'), findsOneWidget);
    await tester.tap(find.text('Penanggung Jawab Database'));
    await tester.pumpAndSettle();
    expect(
      tester.widget<DropdownButton<String>>(dropdowns.first).value,
      '20001',
    );

    await tester.ensureVisible(find.text('Stok tersedia: 1 unit'));
    await tester.tap(find.byType(DropdownButton<String>).last);
    await tester.pumpAndSettle();

    expect(find.text('1 unit'), findsOneWidget);
    expect(find.text('2 unit'), findsNothing);
  });

  testWidgets('stok habis tidak menampilkan pilihan jumlah pinjaman', (
    tester,
  ) async {
    final client = MockClient((_) async {
      return http.Response('{"data":[]}', 200);
    });

    await _pumpForm(
      tester,
      client: client,
      equipment: const Peralatan(
        nama: 'Kamera',
        stok: 0,
        jumlahUnit: 5,
        lokasi: 'Gudang',
      ),
    );

    expect(find.text('Stok tersedia: 0 unit'), findsOneWidget);
    expect(find.text('Stok sedang habis'), findsOneWidget);
    expect(find.byType(DropdownButton<String>), findsOneWidget);
  });
}
