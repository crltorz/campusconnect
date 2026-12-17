import 'package:flutter/material.dart';

import '../models/announcement.dart';

class AnnouncementCard extends StatelessWidget {
  const AnnouncementCard({required this.announcement, super.key});

  final Announcement announcement;

  @override
  Widget build(BuildContext context) {
    final author = announcement.user?['name'] as String? ?? 'CampusConnect';

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    announcement.title,
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                ),
                if (announcement.isPinned)
                  const Icon(Icons.push_pin, size: 18, color: Colors.amber),
              ],
            ),
            const SizedBox(height: 8),
            Text(announcement.body),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 4,
              children: [
                Chip(label: Text(announcement.category)),
                Chip(label: Text(announcement.priority.toUpperCase())),
              ],
            ),
            Text(
              'Posted by $author',
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ],
        ),
      ),
    );
  }
}
