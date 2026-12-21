// Penjelasan edukatif: Model data aplikasi; class di sini membawa nilai yang dipakai layar dan repository.

class ApprovalStage {
  const ApprovalStage({required this.stage, required this.status});

  final String stage;
  final String status;

  factory ApprovalStage.fromJson(Map value) {
    final stage = value['stage'];
    final status = value['status'];
    const validStages = {'Penanggung Jawab', 'PIC', 'Admin SBUM'};
    const validStatuses = {
      'menunggu',
      'disetujui',
      'ditolak',
      'belum_diketahui',
    };

    if (stage is! String ||
        !validStages.contains(stage) ||
        status is! String ||
        !validStatuses.contains(status)) {
      throw const FormatException('Tahap persetujuan riwayat tidak valid.');
    }

    return ApprovalStage(stage: stage, status: status);
  }
}

List<ApprovalStage> parseApprovalStages(Object? value) {
  if (value == null) return const [];
  if (value is! List) {
    throw const FormatException('Tahap persetujuan riwayat tidak valid.');
  }

  return value
      .map((item) {
        if (item is! Map) {
          throw const FormatException('Tahap persetujuan riwayat tidak valid.');
        }
        return ApprovalStage.fromJson(item);
      })
      .toList(growable: false);
}

/// Keterangan kelas: RequestRecord adalah model sederhana untuk membawa data antar lapisan aplikasi.
class RequestRecord {
  const RequestRecord({
    required this.id,
    required this.title,
    required this.date,
    required this.pic,
    required this.status,
    required this.isRoom,
    this.reason,
    this.quantity,
    this.roomImageUrl,
    this.equipmentImageUrl,
    this.equipmentCode,
    this.equipmentLocation,
    this.equipmentStock,
    this.equipmentDescription,
    this.equipmentPicName,
    this.equipmentPicPhone,
    this.capacity,
    this.location,
    this.facilities,
    this.roomPicName,
    this.roomPicPhone,
    this.approvalStages = const [],
    this.rejectedBy,
  });

  final String id;
  final String title;
  final String date;
  final String pic;
  final String status;
  final bool isRoom;
  final String? reason;
  final int? quantity;
  final String? roomImageUrl;
  final String? equipmentImageUrl;
  final String? equipmentCode;
  final String? equipmentLocation;
  final int? equipmentStock;
  final String? equipmentDescription;
  final String? equipmentPicName;
  final String? equipmentPicPhone;
  final int? capacity;
  final String? location;
  final List<String>? facilities;
  final String? roomPicName;
  final String? roomPicPhone;
  final List<ApprovalStage> approvalStages;
  final String? rejectedBy;

  RequestRecord copyWith({
    String? id,
    String? title,
    String? date,
    String? pic,
    String? status,
    bool? isRoom,
    String? reason,
    int? quantity,
    String? roomImageUrl,
    String? equipmentImageUrl,
    String? equipmentCode,
    String? equipmentLocation,
    int? equipmentStock,
    String? equipmentDescription,
    String? equipmentPicName,
    String? equipmentPicPhone,
    int? capacity,
    String? location,
    List<String>? facilities,
    String? roomPicName,
    String? roomPicPhone,
    List<ApprovalStage>? approvalStages,
    String? rejectedBy,
  }) {
    return RequestRecord(
      id: id ?? this.id,
      title: title ?? this.title,
      date: date ?? this.date,
      pic: pic ?? this.pic,
      status: status ?? this.status,
      isRoom: isRoom ?? this.isRoom,
      reason: reason ?? this.reason,
      quantity: quantity ?? this.quantity,
      roomImageUrl: roomImageUrl ?? this.roomImageUrl,
      equipmentImageUrl: equipmentImageUrl ?? this.equipmentImageUrl,
      equipmentCode: equipmentCode ?? this.equipmentCode,
      equipmentLocation: equipmentLocation ?? this.equipmentLocation,
      equipmentStock: equipmentStock ?? this.equipmentStock,
      equipmentDescription: equipmentDescription ?? this.equipmentDescription,
      equipmentPicName: equipmentPicName ?? this.equipmentPicName,
      equipmentPicPhone: equipmentPicPhone ?? this.equipmentPicPhone,
      capacity: capacity ?? this.capacity,
      location: location ?? this.location,
      facilities: facilities ?? this.facilities,
      roomPicName: roomPicName ?? this.roomPicName,
      roomPicPhone: roomPicPhone ?? this.roomPicPhone,
      approvalStages: approvalStages ?? this.approvalStages,
      rejectedBy: rejectedBy ?? this.rejectedBy,
    );
  }
}
