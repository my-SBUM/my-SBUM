// Katalog ruangan dibaca dari API; data lokal hanya menyediakan fallback detail dan sesi.

import '../../model/ruangan.dart';
import '../../model/ruang.dart';
import '../sumber_data/sumber_data_ruangan_api.dart';
import '../sumber_data/sumber_data_ruangan_lokal.dart';

/// Repository menggabungkan katalog API dan data detail lokal yang masih disimulasikan.
class RuanganRepositoryImpl {
  const RuanganRepositoryImpl({
    this.dataSource = const LocalRuanganDataSource(),
    this.apiDataSource = const ApiRuanganDataSource(),
  });

  final LocalRuanganDataSource dataSource;
  final ApiRuanganDataSource apiDataSource;

  Future<List<Ruangan>> getAll() => apiDataSource.getAll();

  Future<List<Ruangan>> getAdditional() async =>
      (await apiDataSource.getAll()).skip(4).toList(growable: false);

  List<String> getBuildings(List<Ruangan> rooms) {
    final buildings =
        rooms
            .map((room) => room.gedung)
            .whereType<String>()
            .where((building) => building.isNotEmpty)
            .toSet()
            .toList()
          ..sort();
    return ['Semua Gedung', ...buildings];
  }

  Room getDefaultDetailRoom() => dataSource.getDefaultDetailRoom();

  List<SessionSlot> getSessions() => dataSource.getSessions();
}
