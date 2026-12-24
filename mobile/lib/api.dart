import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';

typedef Json = Map<String, dynamic>;

List<Json> rows(Object? value) => (value as List).cast<Json>();

Uri apiBase() {
  const configured = String.fromEnvironment('SOCIALBOOST_API_URL');
  if (configured.isNotEmpty) return Uri.parse(configured);
  if (kReleaseMode) return Uri.https('social.quantixerp.com', '/api/v1');

  final host = Platform.isAndroid ? '10.0.2.2' : 'localhost';
  return Uri.http('$host:8000', '/api/v1');
}

class ApiFailure implements Exception {
  const ApiFailure(
    this.message, {
    this.status,
    this.code,
    this.fields = const {},
  });

  final String message;
  final int? status;
  final String? code;
  final Json fields;

  @override
  String toString() => message;
}

class Api {
  Api(this.base, {http.Client? client}) : _client = client ?? http.Client() {
    if (!base.hasAuthority ||
        !['http', 'https'].contains(base.scheme) ||
        (kReleaseMode && base.scheme != 'https') ||
        base.userInfo.isNotEmpty ||
        base.hasQuery ||
        base.hasFragment) {
      throw ArgumentError(
        'Set SOCIALBOOST_API_URL to the CloudFolio HTTPS API URL.',
      );
    }
  }

  final Uri base;
  final http.Client _client;
  final _snapshots = <String, ({Future<String?> payload, DateTime expires})>{};
  String? _token;
  VoidCallback? onUnauthorized;

  String? get token => _token;

  set token(String? value) {
    if (value == _token) return;
    _token = value;
    _snapshots.clear();
  }

  Uri endpoint(String path) =>
      Uri.parse('${base.toString().replaceFirst(RegExp(r'/+$'), '')}$path');

  Future<Object?> request(
    String path, {
    String method = 'GET',
    Json? body,
  }) async {
    final payload = await _requestPayload(path, method: method, body: body);
    return payload == null ? null : jsonDecode(payload);
  }

  Future<String?> _requestPayload(
    String path, {
    String method = 'GET',
    Json? body,
  }) async {
    final request = http.Request(method, endpoint(path));
    if (body != null) {
      request.headers['Content-Type'] = 'application/json';
      request.body = jsonEncode(body);
    }
    final response = await _send(request);
    if (method != 'GET') _snapshots.clear();
    if (response.bodyBytes.isEmpty) return null;
    return utf8.decode(response.bodyBytes);
  }

  Future<Json> object(String path, {String method = 'GET', Json? body}) async =>
      (await request(path, method: method, body: body)) as Json;

  // Short-lived snapshots share requests across tabs. Decode each use so
  // screen-local edits do not mutate a cached response.
  Future<Json> snapshot(String path, {bool refresh = false}) async {
    final now = DateTime.now();
    var entry = _snapshots[path];
    if (refresh || entry == null || !entry.expires.isAfter(now)) {
      entry = (
        payload: _requestPayload(path),
        expires: now.add(const Duration(seconds: 20)),
      );
      _snapshots[path] = entry;
    }

    try {
      return jsonDecode((await entry.payload)!) as Json;
    } catch (_) {
      if (identical(_snapshots[path]?.payload, entry.payload)) {
        _snapshots.remove(path);
      }
      rethrow;
    }
  }

  Future<Json> upload(
    String path,
    String field,
    XFile file, {
    Map<String, String> fields = const {},
  }) async {
    final request = http.MultipartRequest('POST', endpoint(path))
      ..fields.addAll(fields)
      ..files.add(
        await http.MultipartFile.fromPath(
          field,
          file.path,
          filename: file.name,
        ),
      );
    final response = await _send(request);
    _snapshots.clear();
    return jsonDecode(utf8.decode(response.bodyBytes)) as Json;
  }

  Future<Uint8List> media(String path) async {
    final response = await _send(
      http.Request('GET', endpoint(path)),
      accept: '*/*',
    );
    return response.bodyBytes;
  }

  void close() => _client.close();

  Future<http.Response> _send(
    http.BaseRequest request, {
    String accept = 'application/json',
  }) async {
    final sentToken = token;
    request.followRedirects = false;
    request.headers['Accept'] = accept;
    if (sentToken != null) {
      request.headers['Authorization'] = 'Bearer $sentToken';
    }

    final http.Response response;
    try {
      response = await _client
          .send(request)
          .then(http.Response.fromStream)
          .timeout(const Duration(seconds: 45));
    } on TimeoutException {
      throw const ApiFailure('The request timed out. Try again.');
    } on http.ClientException {
      throw const ApiFailure(
        'Could not reach CloudFolio. Check your connection.',
      );
    } on SocketException {
      throw const ApiFailure(
        'Could not reach CloudFolio. Check your connection.',
      );
    }
    if (response.statusCode >= 200 && response.statusCode < 300) {
      return response;
    }

    if (response.statusCode == 401 && sentToken != null && sentToken == token) {
      onUnauthorized?.call();
    }
    Json error = {};
    try {
      final decoded = jsonDecode(utf8.decode(response.bodyBytes));
      if (decoded is Json) error = decoded;
    } on FormatException {
      // The server or reverse proxy can return an HTML error.
    }
    final fields = error['errors'] as Json? ?? {};
    final first = fields.values.firstOrNull;
    throw ApiFailure(
      response.statusCode >= 500
          ? 'CloudFolio is temporarily unavailable (${response.statusCode}).'
          : (first is List
                    ? first.firstOrNull?.toString()
                    : error['message'] as String?) ??
                'The request failed (${response.statusCode}).',
      status: response.statusCode,
      code: error['code'] as String?,
      fields: fields,
    );
  }
}
