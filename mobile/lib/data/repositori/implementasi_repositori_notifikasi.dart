import 'package:flutter/foundation.dart';

import '../sumber_data/sumber_data_notifikasi_lokal.dart';
import '../model/catatan_notifikasi.dart';

final notificationUnreadCount = ValueNotifier<int>(0);

class NotificationRepositoryImpl {
  const NotificationRepositoryImpl({
    this.dataSource = const ApiNotificationDataSource(),
  });

  final ApiNotificationDataSource dataSource;

  Future<List<NotificationRecord>> getAll() async {
    final items = await dataSource.getAll();
    notificationUnreadCount.value = items.where((item) => item.isNew).length;
    return items;
  }

  Future<void> markAsRead(int id) async {
    await dataSource.markAsRead(id);
    await getAll();
  }
}
