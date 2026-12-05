import 'package:flutter/foundation.dart';

class ApiConfigurationException implements Exception {
  const ApiConfigurationException();

  @override
  String toString() => 'Atur API_BASE_URL ke server HTTPS.';
}

class ApiConfiguration {
  static Uri endpoint(String path) {
    const configured = String.fromEnvironment('API_BASE_URL');
    final android = !kIsWeb && defaultTargetPlatform == TargetPlatform.android;
    final base = configured.isNotEmpty
        ? configured
        : 'http://${android ? '10.0.2.2' : '127.0.0.1'}:8000/api';
    final uri = Uri.parse('${base.replaceFirst(RegExp(r'/$'), '')}/$path');
    if (!kDebugMode && uri.scheme != 'https') {
      throw const ApiConfigurationException();
    }
    return uri;
  }
}
