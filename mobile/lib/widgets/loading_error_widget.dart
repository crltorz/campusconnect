import 'package:flutter/material.dart';

class LoadingErrorWidget extends StatelessWidget {
  const LoadingErrorWidget({
    required this.isLoading,
    required this.error,
    required this.hasData,
    required this.onRetry,
    required this.child,
    this.emptyMessage = 'Nothing to show yet.',
    super.key,
  });

  final bool isLoading;
  final String? error;
  final bool hasData;
  final VoidCallback onRetry;
  final Widget child;
  final String emptyMessage;

  @override
  Widget build(BuildContext context) {
    if (isLoading && !hasData) {
      return const Center(child: CircularProgressIndicator());
    }

    if (error != null && !hasData) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off_outlined, size: 44),
              const SizedBox(height: 12),
              Text(error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              FilledButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh),
                label: const Text('Retry'),
              ),
            ],
          ),
        ),
      );
    }

    if (!isLoading && error == null && !hasData) {
      return Center(child: Text(emptyMessage));
    }

    return Column(
      children: [
        if (isLoading) const LinearProgressIndicator(minHeight: 2),
        if (error != null)
          MaterialBanner(
            content: Text(error!),
            actions: [
              TextButton(onPressed: onRetry, child: const Text('Retry')),
            ],
          ),
        Expanded(child: child),
      ],
    );
  }
}
