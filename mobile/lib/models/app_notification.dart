class AppNotification {
  const AppNotification({
    required this.id,
    required this.title,
    required this.message,
    required this.type,
    required this.isRead,
    required this.createdAt,
    this.readAt,
  });

  final int id;
  final String title;
  final String message;
  final String type;
  final bool isRead;
  final String? readAt;
  final String createdAt;

  AppNotification markRead([String? at]) {
    return AppNotification(
      id: id,
      title: title,
      message: message,
      type: type,
      isRead: true,
      readAt: at ?? DateTime.now().toIso8601String(),
      createdAt: createdAt,
    );
  }

  factory AppNotification.fromJson(Map<String, dynamic> json) {
    return AppNotification(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      message: json['message'] as String? ?? '',
      type: json['type'] as String? ?? 'info',
      isRead: json['is_read'] as bool? ?? false,
      readAt: json['read_at'] as String?,
      createdAt: json['created_at'] as String? ?? '',
    );
  }
}
