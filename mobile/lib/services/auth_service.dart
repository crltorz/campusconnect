import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api_client.dart';

class AuthService {
  AuthService._();

  static final AuthService instance = AuthService._();
  Dio get _dio => ApiClient.instance.dio;

  Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await _dio.post(
      '/auth/login',
      data: {'email': email, 'password': password},
      options: Options(extra: const {'skipAuth': true}),
    );
    return _saveAuthData(response.data['data'] as Map<String, dynamic>);
  }

  Future<Map<String, dynamic>> register({
    required String name,
    required String email,
    required String password,
    String? studentId,
  }) async {
    final response = await _dio.post(
      '/auth/register',
      data: {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': password,
        if (studentId != null && studentId.isNotEmpty) 'student_id': studentId,
      },
      options: Options(extra: const {'skipAuth': true}),
    );
    return _saveAuthData(response.data['data'] as Map<String, dynamic>);
  }

  Future<Map<String, dynamic>> getMe({bool skipAuthRedirect = false}) async {
    final response = await _dio.get(
      '/auth/me',
      options: Options(extra: {'skipAuthRedirect': skipAuthRedirect}),
    );
    final user = Map<String, dynamic>.from(response.data['data'] as Map);
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString('user_data', jsonEncode(user));
    return user;
  }

  Future<Map<String, dynamic>> updateProfile({
    String? name,
    String? studentId,
  }) async {
    final response = await _dio.put(
      '/auth/profile',
      data: {'name': ?name, 'student_id': ?studentId},
    );
    final user = Map<String, dynamic>.from(response.data['data'] as Map);
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString('user_data', jsonEncode(user));
    return user;
  }

  Future<void> logout() async {
    try {
      await _dio.post('/auth/logout');
    } finally {
      await clearAuthData();
    }
  }

  Future<String?> getToken() async {
    final preferences = await SharedPreferences.getInstance();
    return preferences.getString('auth_token');
  }

  Future<Map<String, dynamic>?> getCachedUser() async {
    final preferences = await SharedPreferences.getInstance();
    final json = preferences.getString('user_data');
    if (json == null) return null;

    final decoded = jsonDecode(json);
    return Map<String, dynamic>.from(decoded as Map);
  }

  Future<void> clearAuthData() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove('auth_token');
    await preferences.remove('user_data');
  }

  Future<Map<String, dynamic>> _saveAuthData(Map<String, dynamic> data) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString('auth_token', data['token'] as String);
    final user = Map<String, dynamic>.from(data['user'] as Map);
    await preferences.setString('user_data', jsonEncode(user));
    ApiClient.instance.authenticated();
    return user;
  }
}
