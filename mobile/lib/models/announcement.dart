class Announcement {
  const Announcement({
    required this.id,
    required this.title,
    required this.body,
    required this.category,
    required this.priority,
    required this.isPinned,
    required this.createdAt,
    this.expiresAt,
    this.user,
  });

  final int id;
  final String title;
  final String body;
  final String category;
  final String priority;
  final bool isPinned;
  final String? expiresAt;
  final Map<String, dynamic>? user;
  final String createdAt;

  factory Announcement.fromJson(Map<String, dynamic> json) {
    return Announcement(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      body: json['body'] as String? ?? '',
      category: json['category'] as String? ?? '',
      priority: json['priority'] as String? ?? 'medium',
      isPinned: json['is_pinned'] as bool? ?? false,
      expiresAt: json['expires_at'] as String?,
      user: json['user'] == null
          ? null
          : Map<String, dynamic>.from(json['user'] as Map),
      createdAt: json['created_at'] as String? ?? '',
    );
  }
}
