import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/announcement.dart';
import '../models/app_notification.dart';
import '../models/campus_event.dart';
import '../models/schedule.dart';
import '../models/student.dart';
import 'api_client.dart';

class ApiService {
  ApiService._();

  static final ApiService instance = ApiService._();
  Dio get _dio => ApiClient.instance.dio;

  Future<List<Announcement>> getAnnouncements({
    String? category,
    bool? pinned,
  }) async {
    final response = await _dio.get(
      '/announcements',
      queryParameters: {'category': ?category, 'pinned': ?pinned},
    );
    return (response.data['data'] as List)
        .map(
          (item) =>
              Announcement.fromJson(Map<String, dynamic>.from(item as Map)),
        )
        .toList();
  }

  Future<List<CampusEvent>> getEvents({
    String? category,
    String? status,
  }) async {
    final response = await _dio.get(
      '/events',
      queryParameters: {'category': ?category, 'status': ?status},
    );
    return (response.data['data'] as List)
        .map(
          (item) =>
              CampusEvent.fromJson(Map<String, dynamic>.from(item as Map)),
        )
        .toList();
  }

  Future<Map<String, dynamic>> rsvpToEvent(int eventId) async {
    final response = await _dio.post('/events/$eventId/rsvp');
    return Map<String, dynamic>.from(response.data['data'] as Map);
  }

  Future<ScheduleData> getSchedule({String? day}) async {
    final response = await _dio.get(
      '/schedules',
      queryParameters: {'day': ?day},
    );
    return ScheduleData.fromJson(
      Map<String, dynamic>.from(response.data['data'] as Map),
    );
  }

  Future<NotificationList> getNotifications({
    bool unreadOnly = false,
    String? type,
  }) async {
    final response = await _dio.get(
      '/notifications',
      queryParameters: {if (unreadOnly) 'unread': true, 'type': ?type},
    );
    final data = Map<String, dynamic>.from(response.data['data'] as Map);
    return NotificationList(
      unreadCount: (data['unread_count'] as num).toInt(),
      notifications: (data['notifications'] as List)
          .map(
            (item) => AppNotification.fromJson(
              Map<String, dynamic>.from(item as Map),
            ),
          )
          .toList(),
    );
  }

  Future<void> markNotificationRead(int id) async {
    await _dio.patch('/notifications/$id/read');
  }

  Future<void> deleteNotification(int id) async {
    await _dio.delete('/notifications/$id');
  }

  Future<StudentPage> getStudents({int page = 1, String? search}) async {
    final preferences = await SharedPreferences.getInstance();
    final cacheKey = _studentCacheKey(preferences);
    final normalizedSearch = search?.trim() ?? '';

    try {
      final response = await _dio.get(
        '/admin/students',
        queryParameters: {
          'page': page,
          'per_page': 10,
          if (normalizedSearch.isNotEmpty) 'search': normalizedSearch,
        },
      );
      final result = StudentPage.fromJson(
        Map<String, dynamic>.from(response.data['data'] as Map),
      );
      if (page == 1 && normalizedSearch.isEmpty && cacheKey != null) {
        await preferences.setString(cacheKey, jsonEncode(result.toJson()));
      }
      return result;
    } on DioException catch (error) {
      if (page == 1 &&
          normalizedSearch.isEmpty &&
          cacheKey != null &&
          _isNetworkError(error)) {
        final cachedData = preferences.getString(cacheKey);
        if (cachedData != null) {
          final decoded = jsonDecode(cachedData);
          return StudentPage.fromJson(
            Map<String, dynamic>.from(decoded as Map),
          ).asOffline();
        }
      }
      rethrow;
    }
  }

  Future<Student> createStudent(Map<String, dynamic> data) async {
    final response = await _dio.post('/admin/students', data: data);
    await _clearStudentCache();
    return Student.fromJson(
      Map<String, dynamic>.from(response.data['data']['student'] as Map),
    );
  }

  Future<Student> updateStudent(int id, Map<String, dynamic> data) async {
    final response = await _dio.put('/admin/students/$id', data: data);
    await _clearStudentCache();
    return Student.fromJson(
      Map<String, dynamic>.from(response.data['data']['student'] as Map),
    );
  }

  Future<void> deleteStudent(int id) async {
    await _dio.delete('/admin/students/$id');
    await _clearStudentCache();
  }

  String? _studentCacheKey(SharedPreferences preferences) {
    final userData = preferences.getString('user_data');
    if (userData == null) return null;

    final user = Map<String, dynamic>.from(jsonDecode(userData) as Map);
    final userId = user['id'];
    if (userId == null) return null;

    return 'student_list_admin_$userId';
  }

  Future<void> _clearStudentCache() async {
    final preferences = await SharedPreferences.getInstance();
    final cacheKey = _studentCacheKey(preferences);
    if (cacheKey != null) await preferences.remove(cacheKey);
  }

  bool _isNetworkError(DioException error) => switch (error.type) {
    DioExceptionType.connectionError ||
    DioExceptionType.connectionTimeout ||
    DioExceptionType.receiveTimeout ||
    DioExceptionType.sendTimeout => true,
    _ => false,
  };
}

class NotificationList {
  const NotificationList({
    required this.unreadCount,
    required this.notifications,
  });

  final int unreadCount;
  final List<AppNotification> notifications;
}
