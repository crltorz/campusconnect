import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../main.dart' show navigatorKey;

class ApiClient {
  ApiClient._() {
    dio = Dio(
      BaseOptions(
        baseUrl: const String.fromEnvironment(
          'API_BASE_URL',
          defaultValue: 'http://10.0.2.2:8000/api/v1',
        ),
        connectTimeout: const Duration(seconds: 10),
        receiveTimeout: const Duration(seconds: 10),
        headers: const {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ),
    )..interceptors.add(_AuthInterceptor());
  }

  static final ApiClient instance = ApiClient._();

  late final Dio dio;

  void authenticated() {
    _AuthInterceptor._redirectingToLogin = false;
  }
}

class _AuthInterceptor extends Interceptor {
  static bool _redirectingToLogin = false;

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    if (options.extra['skipAuth'] == true) {
      handler.next(options);
      return;
    }

    final preferences = await SharedPreferences.getInstance();
    final token = preferences.getString('auth_token');
    if (token != null && token.isNotEmpty) {
      options.headers['Authorization'] = 'Bearer $token';
    }

    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    final hasToken = err.requestOptions.headers['Authorization'] != null;
    final shouldRedirect =
        err.response?.statusCode == 401 &&
        hasToken &&
        err.requestOptions.extra['skipAuthRedirect'] != true;

    if (shouldRedirect) {
      final preferences = await SharedPreferences.getInstance();
      await preferences.remove('auth_token');
      await preferences.remove('user_data');

      final navigator = navigatorKey.currentState;
      if (navigator != null && !_redirectingToLogin) {
        _redirectingToLogin = true;
        navigator.pushNamedAndRemoveUntil('/login', (route) => false);
      }
    }

    handler.next(err);
  }
}
