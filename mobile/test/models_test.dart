import 'package:flutter_test/flutter_test.dart';

import 'package:campusconnect_mobile/models/announcement.dart';
import 'package:campusconnect_mobile/models/app_notification.dart';
import 'package:campusconnect_mobile/models/campus_event.dart';
import 'package:campusconnect_mobile/models/schedule.dart';
import 'package:campusconnect_mobile/models/student.dart';

void main() {
  group('Announcement.fromJson', () {
    test('reads optional properties with useful defaults', () {
      final announcement = Announcement.fromJson({
        'id': 4,
        'title': 'Enrollment',
        'body': 'Enrollment is open.',
        'category': 'Academic',
        'created_at': '2026-10-29 09:00:00',
        'user': {'id': 2, 'name': 'Staff', 'role': 'faculty'},
      });

      expect(announcement.id, 4);
      expect(announcement.priority, 'medium');
      expect(announcement.isPinned, isFalse);
      expect(announcement.user?['name'], 'Staff');
    });
  });

  group('CampusEvent.fromJson', () {
    test('supports legacy event dates and RSVP counts', () {
      final event = CampusEvent.fromJson({
        'id': 8,
        'title': 'Open House',
        'description': 'Campus tour.',
        'location': 'Main Hall',
        'starts_at': '2026-11-02 09:30:00',
        'ends_at': '2026-11-02 11:30:00',
        'attendees_count': 3,
        'is_rsvped': true,
      });

      expect(event.date, '2026-11-02');
      expect(event.timeStart, '09:30:00');
      expect(event.rsvpCount, 3);
      expect(event.isFree, isTrue);
      expect(event.isRsvped, isTrue);
    });
  });

  test('ScheduleData parses weekly day buckets and summary', () {
    final schedule = ScheduleData.fromJson({
      'student': {'id': 3, 'name': 'Student'},
      'weekly_schedule': [
        {
          'day': 'Monday',
          'classes': [
            {'subject_code': 'IT101', 'time_start': '08:00'},
          ],
        },
      ],
      'summary': {'total_subjects': 1, 'total_units': 3},
    });

    expect(schedule.weeklySchedule.single.day, 'Monday');
    expect(
      schedule.weeklySchedule.single.classes.single['subject_code'],
      'IT101',
    );
    expect(schedule.summary['total_units'], 3);
  });

  test('AppNotification can be marked read without losing its fields', () {
    final notification = AppNotification.fromJson({
      'id': 6,
      'title': 'Welcome',
      'message': 'Your account is ready.',
      'type': 'success',
      'is_read': false,
      'created_at': '2026-10-29 09:00:00',
    }).markRead('2026-10-29T10:00:00');

    expect(notification.isRead, isTrue);
    expect(notification.readAt, '2026-10-29T10:00:00');
    expect(notification.title, 'Welcome');
  });

  test('StudentPage parses pagination and student profile fields', () {
    final page = StudentPage.fromJson({
      'students': [
        {
          'id': 5,
          'name': 'Maria Student',
          'email': 'maria@university.edu',
          'student_number': 'CC-1005',
          'course': 'BSCS',
          'year_level': 2,
          'created_at': '2026-11-12T08:30:00+08:00',
        },
      ],
      'current_page': 1,
      'last_page': 3,
      'total': 21,
    });

    expect(page.students.single.studentNumber, 'CC-1005');
    expect(page.students.single.yearLevel, 2);
    expect(page.hasMore, isTrue);
    expect(StudentPage.fromJson(page.toJson()).total, 21);
  });
}
