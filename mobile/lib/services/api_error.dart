import 'package:dio/dio.dart';

String apiErrorMessage(
  DioException error, {
  String fallback = 'Something went wrong. Please try again.',
}) {
  final responseData = error.response?.data;
  if (responseData is Map && responseData['message'] is String) {
    return responseData['message'] as String;
  }

  return switch (error.type) {
    DioExceptionType.connectionError =>
      'Cannot connect to CampusConnect. Check that the API is running.',
    DioExceptionType.connectionTimeout ||
    DioExceptionType.receiveTimeout ||
    DioExceptionType.sendTimeout => 'The request timed out. Please try again.',
    _ => fallback,
  };
}

Map<String, String> apiValidationErrors(DioException error) {
  final responseData = error.response?.data;
  final rawErrors = responseData is Map ? responseData['errors'] : null;
  if (rawErrors is! Map) return const {};

  return rawErrors.map((key, value) {
    final firstMessage = value is List && value.isNotEmpty
        ? value.first.toString()
        : value.toString();
    return MapEntry(key.toString(), firstMessage);
  });
}
