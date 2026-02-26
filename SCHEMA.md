# Rotation App - Database Schema Reference

This document outlines the data structure for the Rotation App.
Implementation is based on **Firestore (NoSQL)**, mapping these relational concepts to Collections and Documents.

## 1. User Management
**Collection: `users`**
- `id` (UUID/Auto): Primary Key
- `role` (String): "admin", "moderator", "user" (Mapped from `roles`)
- `name` (String)
- `email` (String)
- `photo` (String): URL to profile picture
- `bio` (Text)
- `interests` (Array/Text)
- `fcm_token` (String): For Push Notifications (Mapped from `device_tokens`)
- `created_at` (Timestamp)
- `updated_at` (Timestamp)

*Note: `credentials` are handled by Firebase Auth.*

## 2. Daily Hub (Productivity)
**Collection: `productivity_folders` (Mapped from `daily_records_parent`)**
- `id` (Auto)
- `user_id` (String)
- `title` (String)
- `category` (String): "task", "note", "finance"
- `is_favorite` (Boolean)
- `created_at` (Timestamp)

**Sub-Collection: `productivity_records` (Mapped from `daily_records_child`)**
- `id` (Auto)
- `content` (Text)
- `metadata` (Map): Stores `due_date`, `amount`, `status`, etc.
- `status` (String): "pending", "completed"
- `created_at` (Timestamp)

## 3. Mental Health
**Collection: `moods`**
- `id` (Auto)
- `user_id` (String)
- `emotion` (String): Mapped from `mood` enum ('happy','sad', etc.)
- `note` (Text)
- `tags` (Array)
- `intensity` (Integer): 1-5 (Added for depth)
- `created_at` (Timestamp)

**Collection: `curhats` (Mapped from `curhat_posts`)**
- `id` (Auto)
- `user_id` (String)
- `content` (Text)
- `is_anonymous` (Boolean)
- `allow_comments` (Boolean)
- `created_at` (Timestamp)

## 4. Community Feed
**Collection: `community_posts`**
- `id` (Auto)
- `user_id` (String)
- `user_name` (String): Denormalized for display
- `category_id` (String/Int)
- `title` (String)
- `content` (Text)
- `image_url` (String)
- `likes_count` (Integer)
- `comments_count` (Integer)
- `created_at` (Timestamp)

**Collection: `comments`**
- `id` (Auto)
- `user_id` (String)
- `target_id` (String): Post or Curhat ID
- `target_type` (String): "community_post" or "curhat"
- `content` (Text)
- `created_at` (Timestamp)

## 5. System & Engagement
**Collection: `interactions`**
- `user_id` (String)
- `target_id` (String)
- `type` (String): "like", "bookmark"
- `created_at` (Timestamp)

**Collection: `notifications`**
- `user_id` (String)
- `type` (String)
- `title` (String)
- `message` (String)
- `is_read` (Boolean)
- `created_at` (Timestamp)
