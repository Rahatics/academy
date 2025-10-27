# Manage Subject Feature Implementation

## Overview
This document describes the implementation of the "Manage Subject" feature for the SAIUM Shilpigosthi application. This feature allows administrators to create, read, update, and delete subjects that can be associated with applications.

## Features Implemented

### 1. Database Migration
- Created a migration to add a `subjects` table with the following fields:
  - `id` (Primary Key)
  - `name` (String)
  - `code` (String, Unique)
  - `description` (Text, Nullable)
  - `is_active` (Boolean, Default: true)
  - `timestamps` (created_at, updated_at)

### 2. Model Implementation
- Created a `Subject` model with:
  - Fillable attributes: `name`, `code`, `description`, `is_active`
  - Relationship with `Application` model (hasMany)
- Updated the `Application` model to include a relationship with `Subject` (belongsTo)

### 3. Controller Implementation
- Created `SubjectController` in the Admin namespace with full CRUD operations:
  - `index()` - Display list of subjects
  - `create()` - Show form to create new subject
  - `store()` - Save new subject to database
  - `show()` - Display specific subject details
  - `edit()` - Show form to edit existing subject
  - `update()` - Update existing subject in database
  - `destroy()` - Delete subject from database
  - `updateStatus()` - Toggle subject active/inactive status

### 4. Routes
- Added RESTful routes for subject management under `/admin/subjects`
- Added route for updating subject status

### 5. Views
- Created views for subject management:
  - `index.blade.php` - List all subjects with pagination
  - `create.blade.php` - Form to create new subject
  - `edit.blade.php` - Form to edit existing subject

### 6. Navigation
- Added "Subjects" link to the admin sidebar navigation

### 7. Seeding
- Created `SubjectSeeder` to populate the database with sample subjects:
  - গান (MUS101)
  - নাটক (ACT101)
  - নৃত্য (DAN101)
  - চিত্রকর্ম (ART101)
  - সাহিত্য (LIT101)

## Technical Details

### Database Schema
```sql
CREATE TABLE subjects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Relationships
- `Subject` hasMany `Application`
- `Application` belongsTo `Subject`

### Validation Rules
- Name: Required, max 255 characters
- Code: Required, unique, max 50 characters
- Description: Optional
- Is Active: Boolean

## Testing
Unit tests were created to verify functionality:
- Admin can view subjects index
- Admin can create subject
- Admin can update subject
- Admin can delete subject
- Admin can update subject status

## UI Features
- Responsive design with Bengali language support
- AJAX-based status toggling
- Pagination for large datasets
- Search functionality
- Confirmation dialogs for delete operations
- Success/error notifications

## Access
The feature is accessible through the admin panel:
1. Login to admin panel
2. Click on "Subjects" in the sidebar
3. Manage subjects using the provided interface

## Future Enhancements
- Add subject categories
- Implement subject hierarchy (parent/child relationships)
- Add subject images or icons
- Implement bulk actions for subjects
- Add import/export functionality