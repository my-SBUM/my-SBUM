import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:my_sbum/data/layanan/layanan_autentikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_profil.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  const auth = AuthService();

  setUp(() => FlutterSecureStorage.setMockInitialValues({}));

  test(
    'login menyimpan sesi, restore memeriksa token, logout menghapus sesi',
    () async {
      final client = MockClient((request) async {
        if (request.url.path == '/api/login') {
          expect(request.bodyFields, {'identifier': '123', 'password': 'uji'});
          return http.Response('{"token":"token-uji"}', 200);
        }
        expect(request.headers['Authorization'], 'Bearer token-uji');
        if (request.url.path == '/api/me') {
          return http.Response('{"name":"Uji"}', 200);
        }
        expect(request.url.path, '/api/logout');
        return http.Response('', 204);
      });
      await http.runWithClient(() async {
        await auth.login(identifier: '123', password: 'uji');
        expect(await auth.restore(), isTrue);
        await auth.logout();
        expect(await auth.restore(), isFalse);
      }, () => client);
    },
  );

  test('sandi salah meninggalkan pengguna tanpa sesi', () async {
    await http.runWithClient(() async {
      await expectLater(
        auth.login(identifier: '123', password: 'salah'),
        throwsA(isA<AuthException>()),
      );
      expect(await auth.restore(), isFalse);
    }, () => MockClient((_) async => http.Response('{}', 401)));
  });

  test('registrasi mengirim data lengkap ke API tanpa membuat sesi', () async {
    final client = MockClient((request) async {
      expect(request.url.path, '/api/register');
      expect(request.bodyFields, {
        'name': 'Uji Mahasiswa',
        'id_number': '123',
        'email': 'uji@example.test',
        'phone_number': '081234567890',
        'password': 'Sandi123',
        'password_confirmation': 'Sandi123',
      });
      return http.Response('{"message":"Pendaftaran berhasil"}', 201);
    });

    await http.runWithClient(
      () => auth.register(
        name: 'Uji Mahasiswa',
        identifier: '123',
        email: 'uji@example.test',
        phoneNumber: '081234567890',
        password: 'Sandi123',
        passwordConfirmation: 'Sandi123',
      ),
      () => client,
    );
    expect(await auth.restore(), isFalse);
  });

  test('registrasi menampilkan error saat email sudah terdaftar', () async {
    await http.runWithClient(
      () => expectLater(
        auth.register(
          name: 'Uji Mahasiswa',
          identifier: '123',
          email: 'uji@example.test',
          phoneNumber: '081234567890',
          password: 'Sandi123',
          passwordConfirmation: 'Sandi123',
        ),
        throwsA(
          isA<AuthException>().having(
            (error) => error.message,
            'message',
            'Email sudah terdaftar atau tidak valid.',
          ),
        ),
      ),
      () => MockClient(
        (_) async => http.Response(
          '{"message":"The email has already been taken.","errors":{"email":["The email has already been taken."]}}',
          422,
        ),
      ),
    );
  });

  test('profil membaca dan menyimpan perubahan dengan token sesi', () async {
    final client = MockClient((request) async {
      if (request.url.path == '/api/login') {
        return http.Response('{"token":"token-uji"}', 200);
      }
      expect(request.headers['Authorization'], 'Bearer token-uji');
      if (request.url.path == '/api/me') {
        expect(request.method, 'GET');
        return http.Response(
          '{"name":"Uji","role":"mahasiswa","email":"uji@example.test","phone_number":"081234567890","profile_picture":null}',
          200,
        );
      }
      expect(request.url.path, '/api/profile');
      expect(request.method, 'PATCH');
      expect(request.bodyFields, {
        'name': 'Nama Baru',
        'email': 'baru@example.test',
        'phone_number': '081234567891',
      });
      return http.Response(
        '{"name":"Nama Baru","role":"mahasiswa","email":"baru@example.test","phone_number":"081234567891","profile_picture":null}',
        200,
      );
    });

    await http.runWithClient(() async {
      await auth.login(identifier: '123', password: 'uji');
      final repository = const ProfileRepositoryImpl();
      expect((await repository.getCurrentProfile()).name, 'Uji');
      expect(
        (await repository.updateProfile(
          name: 'Nama Baru',
          email: 'baru@example.test',
          phoneNumber: '081234567891',
        )).phone,
        '081234567891',
      );
      expect(ProfileRepositoryImpl.currentProfile.value?.name, 'Nama Baru');
    }, () => client);
  });

  test('perubahan password mengirim password lama dan konfirmasi', () async {
    final client = MockClient((request) async {
      if (request.url.path == '/api/login') {
        return http.Response('{"token":"token-uji"}', 200);
      }
      expect(request.url.path, '/api/profile/password');
      expect(request.headers['Authorization'], 'Bearer token-uji');
      expect(request.bodyFields, {
        'current_password': 'SandiLama123',
        'password': 'SandiBaru123',
        'password_confirmation': 'SandiBaru123',
      });
      return http.Response('{"message":"Kata sandi berhasil diubah."}', 200);
    });

    await http.runWithClient(() async {
      await auth.login(identifier: '123', password: 'uji');
      await auth.changePassword(
        currentPassword: 'SandiLama123',
        newPassword: 'SandiBaru123',
      );
    }, () => client);
  });

  test(
    'unggah foto profil memakai request multipart yang terautentikasi',
    () async {
      final client = MockClient((request) async {
        if (request.url.path == '/api/login') {
          return http.Response('{"token":"token-uji"}', 200);
        }
        expect(request, isA<http.Request>());
        expect(request.url.path, '/api/profile/picture');
        expect(request.headers['Authorization'], 'Bearer token-uji');
        expect(
          request.headers['content-type'],
          startsWith('multipart/form-data; boundary='),
        );
        expect(request.body, contains('name="profile_picture"'));
        expect(request.body, contains('filename="profil.png"'));
        return http.Response(
          '{"name":"Uji","role":"mahasiswa","email":"uji@example.test","phone_number":"081234567890","profile_picture":"https://server.test/storage/foto.png"}',
          200,
        );
      });

      await http.runWithClient(() async {
        await auth.login(identifier: '123', password: 'uji');
        await auth.updateProfilePicture(
          bytes: [1, 2, 3],
          fileName: 'profil.png',
        );
      }, () => client);
    },
  );
}
