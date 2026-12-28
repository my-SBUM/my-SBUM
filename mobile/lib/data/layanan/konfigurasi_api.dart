import 'package:flutter/foundation.dart';

class ApiConfigurationException implements Exception {
  const ApiConfigurationException();

  @override
  String toString() => 'Atur API_BASE_URL ke server HTTPS.';
}

class ApiConfiguration {
  static String get _defaultBaseUrl {
    if (!kDebugMode) {
      return 'https://mysbum.site/api';
    }
    if (kIsWeb) {
      return 'http://127.0.0.1:8000/api';
    }
    // Gunakan 10.0.2.2 untuk emulator Android (ganti ke IP laptop jika tes di HP fisik)
    return 'http://10.0.2.2:8000/api';
  }

  static Uri endpoint(String path, {Map<String, dynamic>? queryParameters}) {
    const configured = String.fromEnvironment('API_BASE_URL');
    final base = configured.isNotEmpty ? configured : _defaultBaseUrl;
    final uri = Uri.parse('${base.replaceFirst(RegExp(r'/$'), '')}/$path')
        .replace(
          queryParameters: queryParameters?.map(
            (key, value) => MapEntry(key, value.toString()),
          ),
        );
    if (!kDebugMode && uri.scheme != 'https') {
      throw const ApiConfigurationException();
    }
    return uri;
  }
}
