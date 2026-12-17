class CampusEvent {
  const CampusEvent({
    required this.id,
    required this.title,
    required this.description,
    required this.location,
    required this.date,
    required this.timeStart,
    required this.category,
    required this.rsvpCount,
    required this.isFull,
    required this.isFree,
    required this.isRsvped,
    this.capacity,
    this.seatsAvailable,
    this.organizer,
  });

  final int id;
  final String title;
  final String description;
  final String location;
  final String date;
  final String timeStart;
  final String category;
  final int? capacity;
  final int rsvpCount;
  final int? seatsAvailable;
  final bool isFull;
  final bool isFree;
  final bool isRsvped;
  final Map<String, dynamic>? organizer;

  factory CampusEvent.fromJson(Map<String, dynamic> json) {
    final startsAt = json['starts_at'] as String?;
    final date = json['date'] as String? ?? startsAt?.split(' ').first ?? '';
    final time =
        json['time_start'] as String? ??
        (startsAt != null && startsAt.contains(' ')
            ? startsAt.split(' ').last
            : '');

    return CampusEvent(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      description: json['description'] as String? ?? '',
      location: json['location'] as String? ?? '',
      date: date,
      timeStart: time,
      category: json['category'] as String? ?? 'Campus',
      capacity: (json['capacity'] as num?)?.toInt(),
      rsvpCount:
          (json['rsvp_count'] as num?)?.toInt() ??
          (json['attendees_count'] as num?)?.toInt() ??
          0,
      seatsAvailable: (json['seats_available'] as num?)?.toInt(),
      isFull: json['is_full'] as bool? ?? false,
      isFree: json['is_free'] as bool? ?? true,
      isRsvped: json['is_rsvped'] as bool? ?? false,
      organizer: json['organizer'] == null
          ? null
          : Map<String, dynamic>.from(json['organizer'] as Map),
    );
  }
}
