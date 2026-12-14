// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/data/model/catatan_notifikasi.dart';
import 'package:my_sbum/data/repositori/implementasi_repositori_notifikasi.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_notifikasi_lokal.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';

/// Keterangan kelas: NotifikasiScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class NotifikasiScreen extends StatefulWidget {
  const NotifikasiScreen({super.key});

  @override
  State<NotifikasiScreen> createState() => _NotifikasiScreenState();
}

class _NotifikasiScreenState extends State<NotifikasiScreen> {
  final _repository = const NotificationRepositoryImpl();
  late Future<List<NotificationRecord>> _notifications;
  NotificationFilter _filter = NotificationFilter.all;

  @override
  void initState() {
    super.initState();
    _notifications = _repository.getAll();
  }

  void _reload() {
    setState(() {
      _notifications = _repository.getAll();
    });
  }

  Future<void> _markAsRead(NotificationRecord item) async {
    if (!item.isNew) return;

    try {
      await _repository.markAsRead(item.id);
      if (!mounted) return;
      _reload();
    } on NotificationException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(error.message)));
    }
  }

  @override
  Widget build(BuildContext context) {
    return AppScaffold(
      showBackground: true,
      body: Stack(
        children: [
          const AppPageBackgroundLayer(),
          SafeArea(
            top: false,
            bottom: false,
            child: Column(
              children: [
                const AppPageHeader(title: 'Notifikasi'),
                Expanded(
                  child: FutureBuilder<List<NotificationRecord>>(
                    future: _notifications,
                    builder: (context, snapshot) {
                      if (snapshot.connectionState != ConnectionState.done) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      if (snapshot.hasError) {
                        return _NotificationError(
                          message: snapshot.error is NotificationException
                              ? (snapshot.error as NotificationException)
                                    .message
                              : 'Notifikasi gagal dimuat.',
                          onRetry: _reload,
                        );
                      }

                      final items = snapshot.data ?? const [];
                      return _NotificationList(
                        items: items,
                        filter: _filter,
                        onFilterChanged: (filter) {
                          setState(() => _filter = filter);
                        },
                        onTap: _markAsRead,
                        onRetry: _reload,
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _NotificationList extends StatelessWidget {
  const _NotificationList({
    required this.items,
    required this.filter,
    required this.onFilterChanged,
    required this.onTap,
    required this.onRetry,
  });

  final List<NotificationRecord> items;
  final NotificationFilter filter;
  final ValueChanged<NotificationFilter> onFilterChanged;
  final ValueChanged<NotificationRecord> onTap;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final newCount = items.where((item) => item.isNew).length;
    final readCount = items.length - newCount;
    final filteredItems = items
        .where((item) {
          return switch (filter) {
            NotificationFilter.all => true,
            NotificationFilter.unread => item.isNew,
            NotificationFilter.read => !item.isNew,
          };
        })
        .toList(growable: false);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const SizedBox(height: 18),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'AKTIVITAS NOTIFIKASI',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 0.8,
                  color: Color(0xFF64748B),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFDBF7E5),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  '$newCount belum dibaca',
                  style: const TextStyle(
                    color: Color(0xFF0A6332),
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _NotificationFilterChip(
                  label: 'Semua',
                  count: items.length,
                  selected: filter == NotificationFilter.all,
                  onTap: () => onFilterChanged(NotificationFilter.all),
                ),
                const SizedBox(width: 8),
                _NotificationFilterChip(
                  label: 'Belum Dibaca',
                  count: newCount,
                  selected: filter == NotificationFilter.unread,
                  onTap: () => onFilterChanged(NotificationFilter.unread),
                ),
                const SizedBox(width: 8),
                _NotificationFilterChip(
                  label: 'Sudah Dibaca',
                  count: readCount,
                  selected: filter == NotificationFilter.read,
                  onTap: () => onFilterChanged(NotificationFilter.read),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (filteredItems.isEmpty)
            Expanded(
              child: _NotificationError(
                message: switch (filter) {
                  NotificationFilter.all =>
                    'Belum ada notifikasi perubahan status pengajuan.',
                  NotificationFilter.unread =>
                    'Tidak ada notifikasi yang belum dibaca.',
                  NotificationFilter.read =>
                    'Belum ada notifikasi yang sudah dibaca.',
                },
                onRetry: null,
              ),
            )
          else
            Expanded(
              child: ListView.separated(
                itemCount: filteredItems.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (context, index) {
                  final item = filteredItems[index];
                  return InkWell(
                    onTap: () => onTap(item),
                    borderRadius: BorderRadius.circular(20),
                    child: NotificationTile(item: item),
                  );
                },
              ),
            ),
        ],
      ),
    );
  }
}

enum NotificationFilter { all, unread, read }

class _NotificationFilterChip extends StatelessWidget {
  const _NotificationFilterChip({
    required this.label,
    required this.count,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final int count;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = selected ? const Color(0xFF0A6332) : const Color(0xFF64748B);

    return Material(
      color: selected ? const Color(0xFFDCFCE7) : Colors.white,
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(
              color: selected
                  ? const Color(0xFF9DE2B2)
                  : const Color(0xFFE2E8F0),
            ),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: TextStyle(
                  color: color,
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                  color: selected
                      ? const Color(0xFF0A6332)
                      : const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  '$count',
                  style: TextStyle(
                    color: selected ? Colors.white : const Color(0xFF64748B),
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NotificationError extends StatelessWidget {
  const _NotificationError({required this.message, required this.onRetry});

  final String message;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(message, textAlign: TextAlign.center),
            if (onRetry != null) ...[
              const SizedBox(height: 12),
              TextButton(onPressed: onRetry, child: const Text('Coba lagi')),
            ],
          ],
        ),
      ),
    );
  }
}

/// Keterangan kelas: NotificationTile adalah class/widget utama yang menyediakan tanggung jawab sesuai file ini.
class NotificationTile extends StatelessWidget {
  final NotificationRecord item;

  const NotificationTile({super.key, required this.item});

  @override
  Widget build(BuildContext context) {
    final icon = switch (item.kind) {
      NotificationKind.success => Icons.check_circle_rounded,
      NotificationKind.reminder => Icons.notifications_active_rounded,
      NotificationKind.rejected => Icons.close_rounded,
      NotificationKind.cancelled => Icons.cancel_rounded,
    };
    final iconColor = switch (item.kind) {
      NotificationKind.success => const Color(0xFF2E9451),
      NotificationKind.reminder => const Color(0xFF3B82F6),
      NotificationKind.rejected => const Color(0xFFE53935),
      NotificationKind.cancelled => const Color(0xFF64748B),
    };
    final iconBackground = switch (item.kind) {
      NotificationKind.success => const Color(0xFFDCFCE7),
      NotificationKind.reminder => const Color(0xFFE0F2FE),
      NotificationKind.rejected => const Color(0xFFFFE2E2),
      NotificationKind.cancelled => const Color(0xFFF1F5F9),
    };
    final borderColor = item.isNew
        ? switch (item.kind) {
            NotificationKind.success => const Color(0xFF9DE2B2),
            NotificationKind.reminder => const Color(0xFF9CCBFF),
            NotificationKind.rejected => const Color(0xFFE2E8F0),
            NotificationKind.cancelled => const Color(0xFFCBD5E1),
          }
        : const Color(0xFFE2E8F0);
    final cardColor = item.isNew ? const Color(0xFFF7FCF9) : Colors.white;
    final actionLabel = item.action.replaceAll('_', ' ').toUpperCase();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(14, 14, 14, 15),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: item.isNew ? borderColor : const Color(0xFFE2E8F0),
        ),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0D0F2D44),
            blurRadius: 12,
            offset: Offset(0, 5),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: iconBackground,
              shape: BoxShape.circle,
              border: Border.all(color: iconColor.withValues(alpha: 0.3)),
            ),
            child: Icon(icon, color: iconColor, size: 23),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Text(
                        item.object,
                        style: const TextStyle(
                          color: Color(0xFF0F2D44),
                          fontWeight: FontWeight.w800,
                          fontSize: 16,
                          height: 1.25,
                        ),
                      ),
                    ),
                    if (item.isNew)
                      Container(
                        width: 8,
                        height: 8,
                        margin: const EdgeInsets.only(left: 8, top: 5),
                        decoration: BoxDecoration(
                          color: iconColor,
                          shape: BoxShape.circle,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    _NotificationBadge(
                      icon: Icons.bolt_rounded,
                      label: actionLabel,
                      color: iconColor,
                      background: iconBackground,
                    ),
                    _NotificationBadge(
                      icon: Icons.badge_outlined,
                      label: item.actor,
                      color: const Color(0xFF64748B),
                      background: const Color(0xFFF1F5F9),
                    ),
                  ],
                ),
                const SizedBox(height: 9),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: item.isNew
                        ? const Color(0xFFFFF7D6)
                        : const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        item.isNew
                            ? Icons.mark_email_unread_rounded
                            : Icons.mark_email_read_rounded,
                        size: 13,
                        color: item.isNew
                            ? const Color(0xFFB7791F)
                            : const Color(0xFF64748B),
                      ),
                      const SizedBox(width: 4),
                      Text(
                        item.isNew ? 'BELUM DIBACA' : 'SUDAH DIBACA',
                        style: TextStyle(
                          color: item.isNew
                              ? const Color(0xFFB7791F)
                              : const Color(0xFF64748B),
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0.2,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 9),
                Text(
                  item.message,
                  style: const TextStyle(
                    color: Color(0xFF475569),
                    fontSize: 13,
                    height: 1.45,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    const Icon(
                      Icons.schedule_rounded,
                      size: 14,
                      color: Color(0xFF94A3B8),
                    ),
                    const SizedBox(width: 5),
                    Text(
                      item.timestamp,
                      style: const TextStyle(
                        color: Color(0xFF94A3B8),
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _NotificationBadge extends StatelessWidget {
  const _NotificationBadge({
    required this.icon,
    required this.label,
    required this.color,
    required this.background,
  });

  final IconData icon;
  final String label;
  final Color color;
  final Color background;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: color),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(
              color: color,
              fontSize: 10,
              fontWeight: FontWeight.w800,
              letterSpacing: 0.2,
            ),
          ),
        ],
      ),
    );
  }
}
